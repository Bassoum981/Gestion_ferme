<?php

namespace App\Repositories\Eloquent;

use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Repositories\Contracts\InventoryItemRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentInventoryItemRepository implements InventoryItemRepositoryInterface
{
    public function all(): Collection
    {
        return InventoryItem::query()->with('category')->orderBy('name')->get();
    }

    public function findOrFail(int $id): InventoryItem
    {
        return InventoryItem::query()->with('category')->findOrFail($id);
    }

    public function lockForUpdate(int $id): InventoryItem
    {
        return InventoryItem::withTrashed()->lockForUpdate()->findOrFail($id);
    }

    public function create(array $attributes): InventoryItem
    {
        return InventoryItem::query()->create($attributes);
    }

    public function update(InventoryItem $item, array $attributes): InventoryItem
    {
        $item->update($attributes);

        return $item;
    }

    public function delete(InventoryItem $item): void
    {
        $item->delete();
    }

    public function isInUse(InventoryItem $item): bool
    {
        return InventoryMovement::query()->where('inventory_item_id', $item->id)->exists();
    }
}
