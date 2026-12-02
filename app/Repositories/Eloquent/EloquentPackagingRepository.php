<?php

namespace App\Repositories\Eloquent;

use App\Models\Packaging;
use App\Repositories\Contracts\PackagingRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentPackagingRepository implements PackagingRepositoryInterface
{
    public function all(): Collection
    {
        return Packaging::query()->orderBy('unit_quantity')->orderBy('name')->get();
    }

    public function findOrFail(int $id): Packaging
    {
        return Packaging::query()->findOrFail($id);
    }

    public function create(array $attributes): Packaging
    {
        return Packaging::query()->create($attributes);
    }

    public function update(Packaging $packaging, array $attributes): Packaging
    {
        $packaging->update($attributes);

        return $packaging;
    }

    public function delete(Packaging $packaging): void
    {
        $packaging->delete();
    }

    public function isInUse(Packaging $packaging): bool
    {
        // Produits, archivés compris : leur stock passé dépend de unit_quantity.
        return $packaging->products()->withTrashed()->exists();
    }
}
