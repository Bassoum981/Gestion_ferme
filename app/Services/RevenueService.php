<?php

namespace App\Services;

use App\Enums\AnimalStatus;
use App\Enums\CostTargetType;
use App\Enums\EggMovementType;
use App\Enums\PaymentMethod;
use App\Enums\ProductType;
use App\Enums\RevenueKind;
use App\Exceptions\Domain\RevenueRuleException;
use App\Models\Animal;
use App\Models\Herd;
use App\Models\PoultryBatch;
use App\Models\Product;
use App\Models\Revenue;
use App\Models\RevenuePayment;
use App\Repositories\Contracts\AnimalRepositoryInterface;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use App\Repositories\Contracts\EggStockRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\RevenueRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Journal des recettes (décision du 2026-12-03 : la ferme vend à la commande, sans stock de
 * produits finis ; on suit l'argent attendu et l'argent reçu, pas un circuit de vente complet).
 *
 * - Une recette porte sur un seul objet : produit du catalogue (quantité), animal vendu sur pied
 *   (admin) ou libellé libre. Le montant dû est saisi : le prix du catalogue n'est qu'indicatif.
 * - Produit « œufs » : quantité × contenance du conditionnement sort du stock vrac de l'espèce
 *   (jamais négatif). Viande et volailles vivantes : aucun effet (l'abattage, la vente sur pied
 *   se saisissent dans le lot).
 * - Animal : passe « vendu » à la date de la recette, qui lui est imputée.
 * - Encaissements partiels, jamais au-delà du reste dû. Créance = dû − encaissé.
 * - Annulation (admin, motif) : seulement sans encaissement ; œufs remis en vrac, animal réactivé.
 *
 * Verrous, toujours dans le même ordre : séquence des numéros / recette → espèce → animal.
 */
class RevenueService
{
    /** Tentatives d'une transaction qui attribue un numéro séquentiel (deadlock possible). */
    private const SEQUENCE_ATTEMPTS = 3;

    public function __construct(
        private readonly RevenueRepositoryInterface $revenues,
        private readonly CustomerRepositoryInterface $customers,
        private readonly ProductRepositoryInterface $products,
        private readonly EggStockRepositoryInterface $eggs,
        private readonly AnimalRepositoryInterface $animals,
        private readonly CostTargetResolver $targets,
    ) {}

    /**
     * Saisie d'une recette, avec en option l'encaissement reçu sur le moment (cas le plus
     * courant : paiement à la livraison), dans la même transaction et à la même date.
     *
     * @param  array{date: CarbonImmutable, customer_id: ?int, kind: RevenueKind, product_id: ?int, quantity: ?int, animal_id: ?int, label: ?string, amount: int, description: ?string, target_type: ?CostTargetType, target_id: ?int}  $data
     * @param  array{amount: int, method: PaymentMethod, reference: ?string}|null  $payment
     *
     * @throws RevenueRuleException
     */
    public function create(array $data, ?array $payment = null): Revenue
    {
        $this->assertDate($data['date']);
        $this->assertAmount($data['amount']);
        if ($data['customer_id'] !== null) {
            $this->customers->findOrFail($data['customer_id']);
        }

        if ($payment !== null) {
            $this->assertAmount($payment['amount']);
            if ($payment['amount'] > $data['amount']) {
                throw RevenueRuleException::overpayment($data['amount']);
            }
        }

        // Numéro séquentiel : la première saisie de l'année ne trouve aucune ligne à verrouiller
        // (verrous d'intervalle InnoDB, compatibles entre eux) ; deux saisies simultanées peuvent
        // alors se bloquer mutuellement. MySQL annule l'une (deadlock) : elle est rejouée.
        return DB::transaction(function () use ($data, $payment): Revenue {
            $year = $data['date']->year;
            $attributes = [
                'number' => sprintf('REC-%d-%05d', $year, $this->revenues->nextSequence($year)),
                'date' => $data['date'],
                'customer_id' => $data['customer_id'],
                'kind' => $data['kind'],
                'amount' => $data['amount'],
                'paid_amount' => 0,
                'description' => $this->clean($data['description']),
            ];

            $revenue = match ($data['kind']) {
                RevenueKind::Product => $this->createForProduct($attributes, $data),
                RevenueKind::Animal => $this->createForAnimal($attributes, (int) $data['animal_id']),
                RevenueKind::Other => $this->createOther($attributes, $data),
            };

            if ($payment !== null) {
                $this->revenues->addPayment($revenue, [
                    'date' => $revenue->date,
                    'amount' => $payment['amount'],
                    'method' => $payment['method'],
                    'reference' => $this->clean($payment['reference']),
                ]);
                $this->revenues->apply($revenue, ['paid_amount' => $payment['amount']]);
            }

            return $revenue;
        }, attempts: self::SEQUENCE_ATTEMPTS);
    }

    /**
     * Client, montant, libellé (recette « autre »), description et imputation. L'objet (produit,
     * quantité, animal) et la date sont figés : pour les changer, annuler et ressaisir.
     *
     * @param  array{customer_id: ?int, amount: int, label: ?string, description: ?string, target_type: ?CostTargetType, target_id: ?int}  $data
     *
     * @throws RevenueRuleException
     */
    public function update(Revenue $revenue, array $data): void
    {
        $this->assertAmount($data['amount']);

        DB::transaction(function () use ($revenue, $data): void {
            $revenue = $this->lockOpen($revenue);

            if ($data['customer_id'] !== null && $data['customer_id'] !== $revenue->customer_id) {
                $this->customers->findOrFail($data['customer_id']);
            }

            $paid = $this->revenues->paidAmount($revenue);
            if ($data['amount'] < $paid) {
                throw RevenueRuleException::amountBelowPaid($paid);
            }

            $attributes = [
                'customer_id' => $data['customer_id'],
                'amount' => $data['amount'],
                'description' => $this->clean($data['description']),
            ];

            if ($revenue->kind === RevenueKind::Other) {
                $attributes['label'] = $this->requireLabel($data['label']);
            }

            // L'imputation d'un animal vendu reste l'animal lui-même.
            if ($revenue->kind !== RevenueKind::Animal) {
                $target = $this->resolveTarget($data['target_type'], $data['target_id']);
                $attributes['target_type'] = $target?->getMorphClass();
                $attributes['target_id'] = $target?->getKey();
            }

            $this->revenues->apply($revenue, $attributes);
        });
    }

    /**
     * Encaissement (partiel ou total) d'une recette non annulée.
     *
     * @throws RevenueRuleException
     */
    public function recordPayment(Revenue $revenue, CarbonImmutable $date, int $amount, PaymentMethod $method, ?string $reference): RevenuePayment
    {
        $this->assertAmount($amount);
        $this->assertDate($date);

        return DB::transaction(function () use ($revenue, $date, $amount, $method, $reference): RevenuePayment {
            $revenue = $this->lockOpen($revenue);

            if ($date->lt($revenue->date)) {
                throw RevenueRuleException::paymentBeforeRevenue();
            }

            $remaining = $revenue->amount - $this->revenues->paidAmount($revenue);
            if ($amount > $remaining) {
                throw RevenueRuleException::overpayment(max(0, $remaining));
            }

            $payment = $this->revenues->addPayment($revenue, [
                'date' => $date,
                'amount' => $amount,
                'method' => $method,
                'reference' => $this->clean($reference),
            ]);

            $this->revenues->apply($revenue, ['paid_amount' => $this->revenues->paidAmount($revenue)]);

            return $payment;
        });
    }

    /**
     * Suppression (douce, journalisée) d'un encaissement erroné, par l'admin.
     *
     * @throws RevenueRuleException
     */
    public function deletePayment(RevenuePayment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $revenue = $this->lockOpen($payment->revenue);
            $this->revenues->deletePayment($payment);
            $this->revenues->apply($revenue, ['paid_amount' => $this->revenues->paidAmount($revenue)]);
        });
    }

    /**
     * Annulation, sans encaissement restant : œufs remis en vrac (ajustement lié à la recette),
     * animal de nouveau présent. La recette et son numéro restent dans le journal.
     *
     * @throws RevenueRuleException
     */
    public function cancel(Revenue $revenue, string $reason): void
    {
        $reason = $this->clean($reason);
        if ($reason === null) {
            throw RevenueRuleException::reasonRequired();
        }

        DB::transaction(function () use ($revenue, $reason): void {
            $revenue = $this->lockOpen($revenue);

            if ($this->revenues->paidAmount($revenue) > 0) {
                throw RevenueRuleException::cancelWithPayments();
            }

            $eggsOut = -$this->eggs->totalForSource($revenue);
            if ($eggsOut > 0 && $revenue->product_id !== null) {
                $product = $this->products->findOrFail($revenue->product_id);
                $this->eggs->lockSpecies($product->species_id);
                $this->eggs->record([
                    'species_id' => $product->species_id,
                    'date' => CarbonImmutable::today(),
                    // Remise en stock = correction (CLAUDE.md, règle 5.4) : ajustement motivé, lié à
                    // la recette, jamais une « vente » positive dans l'historique du vrac.
                    'type' => EggMovementType::Adjustment,
                    'quantity' => $eggsOut,
                    'reason' => "Annulation {$revenue->number} : {$reason}",
                    'source_type' => $revenue->getMorphClass(),
                    'source_id' => $revenue->id,
                ]);
            }

            if ($revenue->animal_id !== null) {
                $animal = $this->animals->lockForUpdate($revenue->animal_id);
                if ($animal->status === AnimalStatus::Sold) {
                    $this->animals->apply($animal, ['status' => AnimalStatus::Active, 'exit_date' => null]);
                }
            }

            $this->revenues->apply($revenue, [
                'cancelled_at' => CarbonImmutable::now(),
                'cancelled_by' => Auth::id(),
                'cancel_reason' => $reason,
            ]);
        });
    }

    /**
     * Nombre d'œufs que retire une recette de $quantity unités d'un produit (0 hors œufs).
     */
    public static function eggsFor(Product $product, int $quantity): int
    {
        return $product->type === ProductType::Eggs ? $quantity * $product->packaging->unit_quantity : 0;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array{quantity: ?int, product_id: ?int, target_type: ?CostTargetType, target_id: ?int}  $data
     *
     * @throws RevenueRuleException
     */
    private function createForProduct(array $attributes, array $data): Revenue
    {
        $quantity = (int) $data['quantity'];
        if ($quantity <= 0) {
            throw RevenueRuleException::zeroQuantity();
        }

        $product = $this->products->findOrFail((int) $data['product_id']);
        if (! $product->is_active || $product->trashed()) {
            throw RevenueRuleException::inactiveProduct($product->label());
        }

        $target = $this->resolveTarget($data['target_type'], $data['target_id']);

        $revenue = $this->revenues->create($attributes + [
            'product_id' => $product->id,
            'quantity' => $quantity,
            'label' => $product->label(),
            'target_type' => $target?->getMorphClass(),
            'target_id' => $target?->getKey(),
        ]);

        $eggs = self::eggsFor($product, $quantity);
        if ($eggs > 0) {
            // Verrou sur l'espèce : le stock vrac est une somme, la ligne d'espèce en est le verrou.
            $this->eggs->lockSpecies($product->species_id);
            $available = $this->eggs->stock($product->species_id);
            if ($eggs > $available) {
                throw RevenueRuleException::insufficientEggs($product->species->name, $available, $eggs);
            }

            $this->eggs->record([
                'species_id' => $product->species_id,
                'date' => $revenue->date,
                'type' => EggMovementType::Sale,
                'quantity' => -$eggs,
                'reason' => null,
                'source_type' => $revenue->getMorphClass(),
                'source_id' => $revenue->id,
            ]);
        }

        return $revenue;
    }

    /**
     * @param  array<string, mixed>  $attributes
     *
     * @throws RevenueRuleException
     */
    private function createForAnimal(array $attributes, int $animalId): Revenue
    {
        $animal = $this->animals->lockForUpdate($animalId);
        if (! $animal->isActive()) {
            throw RevenueRuleException::animalNotAvailable($animal->label());
        }

        /** @var CarbonImmutable $date */
        $date = $attributes['date'];
        $lastEvent = $this->animals->lastEventDate($animal);
        if ($date->lt($animal->arrivalDate() ?? $date) || ($lastEvent !== null && $date->lt($lastEvent))) {
            throw RevenueRuleException::animalDateBeforeEvent($animal->label());
        }

        $this->animals->apply($animal, ['status' => AnimalStatus::Sold, 'exit_date' => $date]);

        return $this->revenues->create($attributes + [
            'animal_id' => $animal->id,
            'quantity' => 1,
            'label' => "{$animal->species->name} — boucle {$animal->label()}",
            'target_type' => $animal->getMorphClass(),
            'target_id' => $animal->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array{label: ?string, target_type: ?CostTargetType, target_id: ?int}  $data
     *
     * @throws RevenueRuleException
     */
    private function createOther(array $attributes, array $data): Revenue
    {
        $target = $this->resolveTarget($data['target_type'], $data['target_id']);

        return $this->revenues->create($attributes + [
            'label' => $this->requireLabel($data['label']),
            'target_type' => $target?->getMorphClass(),
            'target_id' => $target?->getKey(),
        ]);
    }

    /**
     * Imputation facultative à un lot ou à un cheptel (un animal ne s'impute que par sa vente).
     *
     * @throws RevenueRuleException
     */
    private function resolveTarget(?CostTargetType $type, ?int $id): PoultryBatch|Herd|null
    {
        if ($type === CostTargetType::Animal) {
            throw RevenueRuleException::invalidTarget();
        }

        $target = $this->targets->resolve($type, $id, mustBeActive: false);

        return $target instanceof Animal ? throw RevenueRuleException::invalidTarget() : $target;
    }

    /**
     * @throws RevenueRuleException
     */
    private function lockOpen(Revenue $revenue): Revenue
    {
        $revenue = $this->revenues->lockForUpdate($revenue->id);

        if ($revenue->isCancelled()) {
            throw RevenueRuleException::cancelled();
        }

        return $revenue;
    }

    /**
     * @throws RevenueRuleException
     */
    private function requireLabel(?string $label): string
    {
        return $this->clean($label) ?? throw RevenueRuleException::labelRequired();
    }

    /**
     * @throws RevenueRuleException
     */
    private function assertAmount(int $amount): void
    {
        if ($amount <= 0) {
            throw RevenueRuleException::zeroAmount();
        }
    }

    /**
     * @throws RevenueRuleException
     */
    private function assertDate(CarbonImmutable $date): void
    {
        if ($date->isAfter(CarbonImmutable::today())) {
            throw RevenueRuleException::dateInFuture();
        }
    }

    private function clean(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }
}
