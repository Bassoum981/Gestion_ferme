<?php

namespace App\Services;

use App\Enums\CostTargetType;
use App\Enums\InventoryMovementType;
use App\Exceptions\Domain\InventoryRuleException;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Repositories\Contracts\ExpenseRepositoryInterface;
use App\Repositories\Contracts\InventoryItemRepositoryInterface;
use App\Repositories\Contracts\InventoryMovementRepositoryInterface;
use App\Repositories\Contracts\SupplierRepositoryInterface;
use App\Support\Quantity;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Stock des intrants (CLAUDE.md, sections 4.8 et 5).
 *
 * Valorisation au coût moyen pondéré, en FCFA entiers : chaque mouvement porte sa valeur
 * signée. Un achat entre au montant payé ; une sortie (consommation, perte, ajustement −)
 * sort à quantité × (valeur du stock / quantité en stock), arrondi au franc, et la dernière
 * unité emporte le reliquat : un stock vide vaut toujours 0. La valeur est figée sur le
 * mouvement, ce qui servira la marge par lot / cheptel (sprint 10).
 *
 * Quantités en millièmes d'unité (App\Support\Quantity). Toute écriture verrouille la ligne
 * de l'intrant : les calculs de stock et de coût moyen sont sérialisés.
 */
class InventoryService
{
    public function __construct(
        private readonly InventoryItemRepositoryInterface $items,
        private readonly InventoryMovementRepositoryInterface $movements,
        private readonly ExpenseRepositoryInterface $expenses,
        private readonly SupplierRepositoryInterface $suppliers,
        private readonly CostTargetResolver $targets,
    ) {}

    /**
     * Achat (admin) : entrée en stock au montant payé + dépense de la catégorie de l'intrant,
     * dans une seule transaction.
     *
     * @param  array{date: CarbonImmutable, quantity: int, amount: int, supplier_id: ?int, notes: ?string, attachment_path: ?string}  $data  quantité en millièmes
     *
     * @throws InventoryRuleException
     */
    public function purchase(int $itemId, array $data): InventoryMovement
    {
        $this->assertQuantityAndDate($data['quantity'], $data['date']);
        if ($data['amount'] <= 0) {
            throw InventoryRuleException::zeroAmount();
        }

        return DB::transaction(function () use ($itemId, $data): InventoryMovement {
            $item = $this->lockActive($itemId);
            $supplier = $data['supplier_id'] !== null ? $this->suppliers->findOrFail($data['supplier_id']) : null;
            $notes = $this->clean($data['notes']);

            $expense = $this->expenses->create([
                'expense_category_id' => $item->expense_category_id,
                'supplier_id' => $supplier?->id,
                'date' => $data['date'],
                'amount' => $data['amount'],
                'description' => mb_substr('Achat : '.Quantity::format($data['quantity'])." {$item->unit} de {$item->name}".($notes ? " — {$notes}" : ''), 0, 255),
                'attachment_path' => $data['attachment_path'],
            ]);

            return $this->movements->record([
                'inventory_item_id' => $item->id,
                'date' => $data['date'],
                'type' => InventoryMovementType::Purchase,
                'quantity' => Quantity::toDecimal($data['quantity']),
                'value' => $data['amount'],
                'reason' => $notes,
                'expense_id' => $expense->id,
            ]);
        });
    }

    /**
     * Consommation (ouvrier), imputable à un lot actif, un cheptel ou un animal présent.
     *
     * @throws InventoryRuleException
     */
    public function consume(int $itemId, CarbonImmutable $date, int $quantity, ?CostTargetType $targetType, ?int $targetId, ?string $notes): InventoryMovement
    {
        $this->assertQuantityAndDate($quantity, $date);

        return DB::transaction(function () use ($itemId, $date, $quantity, $targetType, $targetId, $notes): InventoryMovement {
            $item = $this->lockActive($itemId);
            $target = $this->targets->resolve($targetType, $targetId, mustBeActive: true);

            return $this->movements->record($this->outgoing($item, InventoryMovementType::Consumption, $date, $quantity, $this->clean($notes)), $target);
        });
    }

    /**
     * Perte (aliment avarié, vaccin périmé…), saisie par l'ouvrier.
     *
     * @throws InventoryRuleException
     */
    public function recordLoss(int $itemId, CarbonImmutable $date, int $quantity, ?string $reason): InventoryMovement
    {
        $this->assertQuantityAndDate($quantity, $date);

        return DB::transaction(function () use ($itemId, $date, $quantity, $reason): InventoryMovement {
            $item = $this->items->lockForUpdate($itemId);

            return $this->movements->record($this->outgoing($item, InventoryMovementType::Loss, $date, $quantity, $this->clean($reason)));
        });
    }

    /**
     * Ajustement d'inventaire (admin), motif obligatoire. Une entrée est valorisée au coût
     * moyen courant (0 si le stock est vide : faites plutôt un achat).
     *
     * @param  int  $quantity  Millièmes, signés
     *
     * @throws InventoryRuleException
     */
    public function adjust(int $itemId, CarbonImmutable $date, int $quantity, string $reason): InventoryMovement
    {
        $reason = $this->clean($reason);
        if ($reason === null) {
            throw InventoryRuleException::reasonRequired();
        }

        $this->assertQuantityAndDate(abs($quantity), $date);

        return DB::transaction(function () use ($itemId, $date, $quantity, $reason): InventoryMovement {
            $item = $this->items->lockForUpdate($itemId);

            if ($quantity < 0) {
                return $this->movements->record($this->outgoing($item, InventoryMovementType::Adjustment, $date, -$quantity, $reason));
            }

            $stock = $this->movements->stock($item->id);

            return $this->movements->record([
                'inventory_item_id' => $item->id,
                'date' => $date,
                'type' => InventoryMovementType::Adjustment,
                'quantity' => Quantity::toDecimal($quantity),
                'value' => $stock['quantity'] > 0 ? (int) round($stock['value'] * $quantity / $stock['quantity']) : 0,
                'reason' => $reason,
            ]);
        });
    }

    /**
     * Annulation d'un achat erroné (admin) : mouvement inverse et suppression (douce, journalisée)
     * de la dépense liée. Refusée si la quantité achetée n'est plus en stock.
     *
     * Valeur retirée : le montant de l'achat, plafonné à la valeur du stock ; si le stock
     * redevient vide, toute sa valeur résiduelle sort (un stock vide vaut 0).
     *
     * @throws InventoryRuleException
     */
    public function cancelPurchase(int $movementId, string $reason): InventoryMovement
    {
        $reason = $this->clean($reason);
        if ($reason === null) {
            throw InventoryRuleException::reasonRequired();
        }

        $itemId = $this->movements->findOrFail($movementId)->inventory_item_id;

        return DB::transaction(function () use ($itemId, $movementId, $reason): InventoryMovement {
            // Verrou de l'intrant d'abord : l'existence d'une annulation est vérifiée sous ce verrou.
            $item = $this->items->lockForUpdate($itemId);
            $purchase = $this->movements->findOrFail($movementId);

            if ($purchase->type !== InventoryMovementType::Purchase || $purchase->reverses_id !== null) {
                throw InventoryRuleException::notAPurchase();
            }

            if ($this->movements->hasReversal($purchase->id)) {
                throw InventoryRuleException::alreadyCancelled();
            }

            $quantity = $purchase->quantityMilli();
            $stock = $this->movements->stock($item->id);
            if ($stock['quantity'] < $quantity) {
                throw InventoryRuleException::cannotCancelConsumed($item->name, Quantity::format($stock['quantity']), Quantity::format($quantity), $item->unit);
            }

            $value = $stock['quantity'] === $quantity ? $stock['value'] : min($purchase->value, max($stock['value'], 0));

            $reversal = $this->movements->record([
                'inventory_item_id' => $item->id,
                'date' => CarbonImmutable::today(),
                'type' => InventoryMovementType::Purchase,
                'quantity' => Quantity::toDecimal(-$quantity),
                'value' => -$value,
                'reason' => 'Annulation : '.$reason,
                'reverses_id' => $purchase->id,
            ]);

            if ($purchase->expense !== null && ! $purchase->expense->trashed()) {
                $this->expenses->delete($purchase->expense);
            }

            return $reversal;
        });
    }

    /**
     * @return array{quantity: int, value: int}
     */
    public function stock(int $itemId): array
    {
        return $this->movements->stock($itemId);
    }

    /**
     * Mouvement de sortie valorisé au coût moyen ; stock jamais négatif (règle 5.1).
     *
     * @return array<string, mixed>
     *
     * @throws InventoryRuleException
     */
    private function outgoing(InventoryItem $item, InventoryMovementType $type, CarbonImmutable $date, int $quantity, ?string $reason): array
    {
        $stock = $this->movements->stock($item->id);

        if ($quantity > $stock['quantity']) {
            throw InventoryRuleException::insufficientStock($item->name, Quantity::format($stock['quantity']), Quantity::format($quantity), $item->unit);
        }

        // Dernière unité : le reliquat d'arrondi part avec elle.
        $value = $quantity === $stock['quantity']
            ? $stock['value']
            : (int) round($stock['value'] * $quantity / $stock['quantity']);

        return [
            'inventory_item_id' => $item->id,
            'date' => $date,
            'type' => $type,
            'quantity' => Quantity::toDecimal(-$quantity),
            'value' => -$value,
            'reason' => $reason,
        ];
    }

    /**
     * @throws InventoryRuleException
     */
    private function lockActive(int $itemId): InventoryItem
    {
        $item = $this->items->lockForUpdate($itemId);

        if (! $item->is_active || $item->trashed()) {
            throw InventoryRuleException::inactiveItem($item->name);
        }

        return $item;
    }

    /**
     * @throws InventoryRuleException
     */
    private function assertQuantityAndDate(int $quantity, CarbonImmutable $date): void
    {
        if ($quantity <= 0) {
            throw InventoryRuleException::zeroQuantity();
        }

        if ($date->isAfter(CarbonImmutable::today())) {
            throw InventoryRuleException::dateInFuture();
        }
    }

    private function clean(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }
}
