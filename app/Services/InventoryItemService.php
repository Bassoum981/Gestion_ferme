<?php

namespace App\Services;

use App\Exceptions\Domain\EntityInUseException;
use App\Exceptions\Domain\InventoryRuleException;
use App\Models\InventoryItem;
use App\Repositories\Contracts\InventoryItemRepositoryInterface;
use App\Support\Quantity;
use Illuminate\Support\Facades\DB;

/**
 * Règles métier du catalogue des intrants (nom, unité, seuil d'alerte, catégorie de dépense).
 */
class InventoryItemService
{
    public function __construct(
        private readonly InventoryItemRepositoryInterface $items,
    ) {}

    /**
     * @param  array{name: string, unit: string, alert_threshold: ?int, expense_category_id: int, is_active: bool}  $data  seuil en millièmes
     */
    public function create(array $data): InventoryItem
    {
        return $this->items->create($this->normalize($data));
    }

    /**
     * L'unité est figée dès le premier mouvement : la changer réinterpréterait tout l'historique.
     *
     * @param  array{name: string, unit: string, alert_threshold: ?int, expense_category_id: int, is_active: bool}  $data
     *
     * @throws InventoryRuleException
     */
    public function update(InventoryItem $item, array $data): InventoryItem
    {
        return DB::transaction(function () use ($item, $data): InventoryItem {
            $data = $this->normalize($data);

            if ($data['unit'] !== $item->unit && $this->items->isInUse($item)) {
                throw InventoryRuleException::unitLocked($item->name);
            }

            return $this->items->update($item, $data);
        });
    }

    /**
     * @throws EntityInUseException
     */
    public function archive(InventoryItem $item): void
    {
        DB::transaction(function () use ($item): void {
            if ($this->items->isInUse($item)) {
                throw EntityInUseException::for($item->name);
            }

            $this->items->delete($item);
        });
    }

    /**
     * @param  array{name: string, unit: string, alert_threshold: ?int, expense_category_id: int, is_active: bool}  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        return [
            'name' => trim($data['name']),
            'unit' => trim($data['unit']),
            'alert_threshold' => $data['alert_threshold'] === null ? null : Quantity::toDecimal($data['alert_threshold']),
            'expense_category_id' => $data['expense_category_id'],
            'is_active' => $data['is_active'],
        ];
    }
}
