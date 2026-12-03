<?php

namespace App\Services;

use App\Enums\AnimalStatus;
use App\Enums\PaymentMethod;
use App\Enums\ProductMovementType;
use App\Enums\SaleStatus;
use App\Exceptions\Domain\SaleRuleException;
use App\Models\Animal;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Repositories\Contracts\AnimalRepositoryInterface;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\ProductStockRepositoryInterface;
use App\Repositories\Contracts\SaleRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Ventes (CLAUDE.md, sections 4.7 et 5).
 *
 * - Brouillon : lignes produit (prix du catalogue) ou animal (prix saisi par l'admin), remise
 *   globale avec motif ; aucun effet sur les stocks.
 * - Confirmation : prix des produits recalculés depuis le catalogue (règle 5.5), sorties de
 *   stock produits et animaux « vendus », numéro VTE-AAAA-NNNNN, le tout en une transaction.
 * - Paiements partiels sur une vente confirmée, jamais au-delà du reste à payer.
 * - Annulation (admin) : seulement sans paiement ; mouvements inverses, animaux réactivés.
 *
 * Verrous, toujours dans le même ordre : vente → produits (par id) → animaux (par id).
 */
class SaleService
{
    public function __construct(
        private readonly SaleRepositoryInterface $sales,
        private readonly CustomerRepositoryInterface $customers,
        private readonly ProductRepositoryInterface $products,
        private readonly ProductStockRepositoryInterface $stock,
        private readonly AnimalRepositoryInterface $animals,
    ) {}

    /**
     * @throws SaleRuleException
     */
    public function createDraft(?int $customerId, CarbonImmutable $date, ?string $notes): Sale
    {
        $this->assertDate($date);
        if ($customerId !== null) {
            $this->customers->findOrFail($customerId);
        }

        return $this->sales->create([
            'customer_id' => $customerId,
            'date' => $date,
            'status' => SaleStatus::Draft,
            'notes' => $this->clean($notes),
        ]);
    }

    /**
     * @throws SaleRuleException
     */
    public function updateDraft(Sale $sale, ?int $customerId, CarbonImmutable $date, ?string $notes): void
    {
        $this->assertDate($date);

        DB::transaction(function () use ($sale, $customerId, $date, $notes): void {
            $sale = $this->lockDraft($sale);
            if ($customerId !== null && $customerId !== $sale->customer_id) {
                $this->customers->findOrFail($customerId);
            }

            $this->sales->apply($sale, ['customer_id' => $customerId, 'date' => $date, 'notes' => $this->clean($notes)]);
        });
    }

    /**
     * Brouillon abandonné : suppression douce (journalisée), jamais pour une vente confirmée.
     *
     * @throws SaleRuleException
     */
    public function deleteDraft(Sale $sale): void
    {
        DB::transaction(function () use ($sale): void {
            $this->sales->delete($this->lockDraft($sale));
        });
    }

    /**
     * Ligne produit au prix du catalogue ; un produit déjà présent voit sa quantité augmenter.
     *
     * @throws SaleRuleException
     */
    public function addProduct(Sale $sale, int $productId, int $quantity): void
    {
        if ($quantity <= 0) {
            throw SaleRuleException::zeroQuantity();
        }

        DB::transaction(function () use ($sale, $productId, $quantity): void {
            $sale = $this->lockDraft($sale);
            $product = $this->products->findOrFail($productId);
            $this->assertSellable($product);

            $existing = $sale->items->first(fn (SaleItem $item): bool => $item->sellable_type === $product->getMorphClass() && $item->sellable_id === $product->id);

            if ($existing !== null) {
                $total = $existing->quantity + $quantity;
                $this->sales->updateItem($existing, ['quantity' => $total, 'unit_price' => $product->default_price, 'line_total' => $total * $product->default_price]);
            } else {
                $this->sales->addItem($sale, $product, [
                    'label' => $product->label(),
                    'quantity' => $quantity,
                    'unit_price' => $product->default_price,
                    'line_total' => $quantity * $product->default_price,
                ]);
            }

            $this->recalculate($sale);
        });
    }

    /**
     * Ligne animal (admin) : prix négocié, quantité 1, animal présent à la ferme.
     *
     * @throws SaleRuleException
     */
    public function addAnimal(Sale $sale, int $animalId, int $price): void
    {
        if ($price <= 0) {
            throw SaleRuleException::priceRequired();
        }

        DB::transaction(function () use ($sale, $animalId, $price): void {
            $sale = $this->lockDraft($sale);
            $animal = $this->animals->findOrFail($animalId);

            if (! $animal->isActive()) {
                throw SaleRuleException::animalNotAvailable($animal->label());
            }

            if ($sale->items->contains(fn (SaleItem $item): bool => $item->sellable_type === $animal->getMorphClass() && $item->sellable_id === $animal->id)) {
                throw SaleRuleException::animalAlreadyInSale($animal->label());
            }

            $this->sales->addItem($sale, $animal, [
                'label' => trim("{$animal->species->name} — boucle {$animal->label()}"),
                'quantity' => 1,
                'unit_price' => $price,
                'line_total' => $price,
            ]);

            $this->recalculate($sale);
        });
    }

    /**
     * Quantité d'une ligne produit, ou prix d'une ligne animal (seul élément modifiable).
     *
     * @throws SaleRuleException
     */
    public function updateItem(SaleItem $item, int $value): void
    {
        DB::transaction(function () use ($item, $value): void {
            $sale = $this->lockDraft($item->sale);
            $item = $sale->items->firstOrFail('id', $item->id);

            if ($item->isAnimal()) {
                if ($value <= 0) {
                    throw SaleRuleException::priceRequired();
                }
                $this->sales->updateItem($item, ['unit_price' => $value, 'line_total' => $value]);
            } else {
                if ($value <= 0) {
                    throw SaleRuleException::zeroQuantity();
                }
                $this->sales->updateItem($item, ['quantity' => $value, 'line_total' => $value * $item->unit_price]);
            }

            $this->recalculate($sale);
        });
    }

    /**
     * @throws SaleRuleException
     */
    public function removeItem(SaleItem $item): void
    {
        DB::transaction(function () use ($item): void {
            $sale = $this->lockDraft($item->sale);
            $this->sales->deleteItem($sale->items->firstOrFail('id', $item->id));
            $sale->unsetRelation('items');
            $sale->load('items');

            $this->recalculate($sale);
        });
    }

    /**
     * Remise globale en FCFA, motif obligatoire si elle n'est pas nulle.
     *
     * @throws SaleRuleException
     */
    public function setDiscount(Sale $sale, int $amount, ?string $reason): void
    {
        $reason = $this->clean($reason);
        if ($amount > 0 && $reason === null) {
            throw SaleRuleException::discountReasonRequired();
        }

        DB::transaction(function () use ($sale, $amount, $reason): void {
            $sale = $this->lockDraft($sale);
            $subtotal = (int) $sale->items->sum('line_total');

            if ($amount < 0 || $amount > $subtotal) {
                throw SaleRuleException::discountTooHigh($subtotal);
            }

            $this->sales->apply($sale, ['discount_amount' => $amount, 'discount_reason' => $amount > 0 ? $reason : null]);
            $this->recalculate($sale);
        });
    }

    /**
     * Confirmation : prix recalculés, stocks sortis, animaux vendus, numéro attribué.
     *
     * @throws SaleRuleException
     */
    public function confirm(Sale $sale): Sale
    {
        return DB::transaction(function () use ($sale): Sale {
            $sale = $this->lockDraft($sale);
            $this->assertDate($sale->date);

            if ($sale->items->isEmpty()) {
                throw SaleRuleException::empty();
            }

            $productItems = $sale->items->reject(fn (SaleItem $item): bool => $item->isAnimal())->sortBy('sellable_id');
            $animalItems = $sale->items->filter(fn (SaleItem $item): bool => $item->isAnimal())->sortBy('sellable_id');

            foreach ($productItems as $item) {
                $product = $this->stock->lockProduct($item->sellable_id);
                $this->assertSellable($product);
                if ($product->default_price <= 0) {
                    throw SaleRuleException::priceMissing($product->label());
                }

                $available = $this->stock->stock($product->id);
                if ($item->quantity > $available) {
                    throw SaleRuleException::insufficientStock($product->label(), $available, $item->quantity);
                }

                // Règle 5.5 : le prix est celui du catalogue au moment de la confirmation.
                $this->sales->updateItem($item, [
                    'label' => $product->label(),
                    'unit_price' => $product->default_price,
                    'line_total' => $item->quantity * $product->default_price,
                ]);

                $this->stock->record([
                    'product_id' => $product->id,
                    'date' => $sale->date,
                    'type' => ProductMovementType::Sale,
                    'quantity' => -$item->quantity,
                    'reason' => null,
                    'source_type' => $sale->getMorphClass(),
                    'source_id' => $sale->id,
                ]);
            }

            foreach ($animalItems as $item) {
                $animal = $this->animals->lockForUpdate($item->sellable_id);
                if (! $animal->isActive()) {
                    throw SaleRuleException::animalNotAvailable($animal->label());
                }

                $lastEvent = $this->animals->lastEventDate($animal);
                if ($sale->date->lt($animal->arrivalDate() ?? $sale->date) || ($lastEvent !== null && $sale->date->lt($lastEvent))) {
                    throw SaleRuleException::animalDateBeforeEvent($animal->label());
                }

                $this->animals->apply($animal, ['status' => AnimalStatus::Sold, 'exit_date' => $sale->date]);
            }

            $this->recalculate($sale);
            if ($sale->discount_amount > $sale->subtotal_amount) {
                throw SaleRuleException::discountTooHigh($sale->subtotal_amount);
            }

            $year = $sale->date->year;
            $this->sales->apply($sale, [
                'status' => SaleStatus::Confirmed,
                'number' => sprintf('VTE-%d-%05d', $year, $this->sales->nextSequence($year)),
                'confirmed_at' => CarbonImmutable::now(),
                'confirmed_by' => Auth::id(),
            ]);

            return $sale;
        });
    }

    /**
     * Paiement (partiel ou total) d'une vente confirmée.
     *
     * @throws SaleRuleException
     */
    public function recordPayment(Sale $sale, CarbonImmutable $date, int $amount, PaymentMethod $method, ?string $reference): Payment
    {
        if ($amount <= 0) {
            throw SaleRuleException::zeroAmount();
        }
        $this->assertDate($date);

        return DB::transaction(function () use ($sale, $date, $amount, $method, $reference): Payment {
            $sale = $this->sales->lockForUpdate($sale->id);
            if (! $sale->isConfirmed()) {
                throw SaleRuleException::notConfirmed();
            }

            if ($date->lt($sale->date)) {
                throw SaleRuleException::paymentBeforeSale();
            }

            $remaining = $sale->total_amount - $this->sales->paidAmount($sale);
            if ($amount > $remaining) {
                throw SaleRuleException::overpayment(max(0, $remaining));
            }

            $payment = $this->sales->addPayment($sale, [
                'date' => $date,
                'amount' => $amount,
                'method' => $method,
                'reference' => $this->clean($reference),
            ]);

            $this->sales->apply($sale, ['paid_amount' => $this->sales->paidAmount($sale)]);

            return $payment;
        });
    }

    /**
     * Suppression (douce, journalisée) d'un paiement erroné, par l'admin.
     */
    public function deletePayment(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $sale = $this->sales->lockForUpdate($payment->sale_id);
            $this->sales->deletePayment($payment);
            $this->sales->apply($sale, ['paid_amount' => $this->sales->paidAmount($sale)]);
        });
    }

    /**
     * Annulation d'une vente confirmée (admin), sans paiement restant : produits remis en stock
     * (mouvements inverses), animaux de nouveau présents. La vente et son numéro restent.
     *
     * @throws SaleRuleException
     */
    public function cancel(Sale $sale, string $reason): void
    {
        $reason = $this->clean($reason);
        if ($reason === null) {
            throw SaleRuleException::reasonRequired();
        }

        DB::transaction(function () use ($sale, $reason): void {
            $sale = $this->sales->lockForUpdate($sale->id);
            if (! $sale->isConfirmed()) {
                throw SaleRuleException::notConfirmed();
            }

            if ($this->sales->paidAmount($sale) > 0) {
                throw SaleRuleException::cancelWithPayments();
            }

            $today = CarbonImmutable::today();

            foreach ($sale->items->reject(fn (SaleItem $item): bool => $item->isAnimal())->sortBy('sellable_id') as $item) {
                $this->stock->lockProduct($item->sellable_id);
                $this->stock->record([
                    'product_id' => $item->sellable_id,
                    'date' => $today,
                    'type' => ProductMovementType::Sale,
                    'quantity' => $item->quantity,
                    'reason' => "Annulation {$sale->number} : {$reason}",
                    'source_type' => $sale->getMorphClass(),
                    'source_id' => $sale->id,
                ]);
            }

            foreach ($sale->items->filter(fn (SaleItem $item): bool => $item->isAnimal())->sortBy('sellable_id') as $item) {
                $animal = $this->animals->lockForUpdate($item->sellable_id);
                if ($animal->status === AnimalStatus::Sold) {
                    $this->animals->apply($animal, ['status' => AnimalStatus::Active, 'exit_date' => null]);
                }
            }

            $this->sales->apply($sale, [
                'status' => SaleStatus::Cancelled,
                'cancelled_at' => CarbonImmutable::now(),
                'cancelled_by' => Auth::id(),
                'cancel_reason' => $reason,
            ]);
        });
    }

    /**
     * Sous-total = Σ lignes ; remise plafonnée au sous-total (une ligne retirée la réduit) ;
     * total = sous-total − remise.
     */
    private function recalculate(Sale $sale): void
    {
        $sale->unsetRelation('items');
        $subtotal = (int) $sale->items()->sum('line_total');
        $discount = min($sale->discount_amount, $subtotal);

        $this->sales->apply($sale, [
            'subtotal_amount' => $subtotal,
            'discount_amount' => $discount,
            'discount_reason' => $discount > 0 ? $sale->discount_reason : null,
            'total_amount' => $subtotal - $discount,
        ]);
    }

    /**
     * @throws SaleRuleException
     */
    private function lockDraft(Sale $sale): Sale
    {
        $sale = $this->sales->lockForUpdate($sale->id);

        if (! $sale->isDraft()) {
            throw SaleRuleException::notDraft();
        }

        return $sale;
    }

    /**
     * @throws SaleRuleException
     */
    private function assertSellable(Product $product): void
    {
        if (! $product->is_active || $product->trashed()) {
            throw SaleRuleException::inactiveProduct($product->label());
        }
    }

    /**
     * @throws SaleRuleException
     */
    private function assertDate(CarbonImmutable $date): void
    {
        if ($date->isAfter(CarbonImmutable::today())) {
            throw SaleRuleException::dateInFuture();
        }
    }

    private function clean(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }
}
