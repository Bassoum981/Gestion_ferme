<?php

namespace App\Repositories\Eloquent;

use App\Models\InventoryMovement;
use App\Repositories\Contracts\InventoryMovementRepositoryInterface;
use App\Support\Quantity;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class EloquentInventoryMovementRepository implements InventoryMovementRepositoryInterface
{
    public function stock(int $itemId): array
    {
        $row = InventoryMovement::query()
            ->where('inventory_item_id', $itemId)
            ->selectRaw('COALESCE(SUM(quantity), 0) as total_quantity, COALESCE(SUM(value), 0) as total_value')
            ->toBase()
            ->first();

        return [
            'quantity' => Quantity::toMilli((string) ($row->total_quantity ?? '0')),
            'value' => (int) ($row->total_value ?? 0),
        ];
    }

    public function stockByItem(): array
    {
        return InventoryMovement::query()
            ->selectRaw('inventory_item_id, SUM(quantity) as total_quantity, SUM(value) as total_value')
            ->groupBy('inventory_item_id')
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $row): array => [(int) $row->inventory_item_id => [
                'quantity' => Quantity::toMilli((string) $row->total_quantity),
                'value' => (int) $row->total_value,
            ]])
            ->all();
    }

    public function record(array $attributes, ?Model $target = null): InventoryMovement
    {
        $movement = new InventoryMovement;
        $movement->forceFill($attributes);

        if ($target !== null) {
            $movement->target()->associate($target);
        }

        $movement->save();

        return $movement;
    }

    public function findOrFail(int $id): InventoryMovement
    {
        return InventoryMovement::query()->with(['item', 'expense', 'reversal'])->findOrFail($id);
    }

    public function hasReversal(int $movementId): bool
    {
        return InventoryMovement::query()->where('reverses_id', $movementId)->exists();
    }

    public function recent(?int $itemId = null, int $limit = 100, bool $withValues = false): Collection
    {
        $columns = ['id', 'inventory_item_id', 'date', 'type', 'quantity', 'reason', 'target_type', 'target_id', 'expense_id', 'reverses_id', 'created_by', 'created_at'];

        return InventoryMovement::query()
            ->select($withValues ? ['*'] : $columns)
            ->with(['item', 'creator', 'target', 'reversal:id,reverses_id'])
            ->when($itemId, fn ($query) => $query->where('inventory_item_id', $itemId))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
