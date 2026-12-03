<?php

namespace App\Repositories\Eloquent;

use App\Enums\ProductType;
use App\Models\Product;
use App\Models\ProductionRun;
use App\Models\ProductStockMovement;
use App\Models\SaleItem;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentProductRepository implements ProductRepositoryInterface
{
    public function all(): Collection
    {
        return Product::query()
            ->with(['species', 'packaging'])
            ->join('species', 'species.id', '=', 'products.species_id')
            ->join('packagings', 'packagings.id', '=', 'products.packaging_id')
            ->orderBy('species.name')
            ->orderBy('products.type')
            ->orderBy('packagings.unit_quantity')
            ->select('products.*')
            ->get();
    }

    public function active(?ProductType $type = null): Collection
    {
        return $this->all()
            ->filter(fn (Product $product): bool => $product->is_active && ($type === null || $product->type === $type))
            ->values();
    }

    public function findOrFail(int $id): Product
    {
        return Product::query()->with(['species', 'packaging'])->findOrFail($id);
    }

    public function combinationExists(int $speciesId, ProductType $type, int $packagingId, ?int $ignoreId = null): bool
    {
        return Product::withTrashed()
            ->where('species_id', $speciesId)
            ->where('type', $type)
            ->where('packaging_id', $packagingId)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public function create(array $attributes): Product
    {
        return Product::query()->create($attributes);
    }

    public function update(Product $product, array $attributes): Product
    {
        $product->update($attributes);

        return $product;
    }

    public function delete(Product $product): void
    {
        $product->delete();
    }

    public function isInUse(Product $product): bool
    {
        // Stock, opérations de production et lignes de vente (brouillons compris).
        return ProductStockMovement::query()->where('product_id', $product->id)->exists()
            || ProductionRun::query()->where('product_id', $product->id)->exists()
            || SaleItem::query()->where('sellable_type', $product->getMorphClass())->where('sellable_id', $product->id)->exists();
    }
}
