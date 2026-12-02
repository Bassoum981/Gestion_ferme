<?php

namespace App\Repositories\Eloquent;

use App\Models\Product;
use App\Models\ProductionRun;
use App\Models\ProductStockMovement;
use App\Repositories\Contracts\ProductStockRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentProductStockRepository implements ProductStockRepositoryInterface
{
    public function stock(int $productId): int
    {
        return (int) ProductStockMovement::query()->where('product_id', $productId)->sum('quantity');
    }

    public function stockByProduct(): array
    {
        return ProductStockMovement::query()
            ->selectRaw('product_id, SUM(quantity) as total')
            ->groupBy('product_id')
            ->pluck('total', 'product_id')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }

    public function lockProduct(int $productId): Product
    {
        return Product::withTrashed()->with(['species', 'packaging'])->lockForUpdate()->findOrFail($productId);
    }

    public function record(array $attributes): ProductStockMovement
    {
        return ProductStockMovement::query()->create($attributes);
    }

    public function recent(?int $productId = null, int $limit = 100): Collection
    {
        return ProductStockMovement::query()
            ->with(['product.species', 'product.packaging', 'creator'])
            ->when($productId, fn ($query) => $query->where('product_id', $productId))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function createRun(array $attributes): ProductionRun
    {
        $run = new ProductionRun;
        $run->forceFill($attributes)->save();

        return $run;
    }

    public function findRunOrFail(int $id): ProductionRun
    {
        return ProductionRun::query()->with(['product.species', 'product.packaging', 'batch', 'creator', 'canceller'])->findOrFail($id);
    }

    public function lockRun(int $id): ProductionRun
    {
        return ProductionRun::query()->with(['product.species', 'product.packaging'])->lockForUpdate()->findOrFail($id);
    }

    public function applyToRun(ProductionRun $run, array $attributes): void
    {
        $run->forceFill($attributes)->save();
    }

    public function recentRuns(int $limit = 50): Collection
    {
        return ProductionRun::query()
            ->with(['product.species', 'product.packaging', 'batch', 'creator', 'canceller'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
