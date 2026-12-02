<?php

namespace App\Repositories\Eloquent;

use App\Enums\SpeciesCategory;
use App\Models\Species;
use App\Repositories\Contracts\SpeciesRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentSpeciesRepository implements SpeciesRepositoryInterface
{
    public function all(): Collection
    {
        return Species::query()
            ->orderByRaw('category = ? desc', [SpeciesCategory::Poultry->value])
            ->orderBy('name')
            ->get();
    }

    public function active(?SpeciesCategory $category = null): Collection
    {
        return Species::query()
            ->where('is_active', true)
            ->when($category, fn ($query) => $query->where('category', $category))
            ->orderBy('name')
            ->get();
    }

    public function findOrFail(int $id): Species
    {
        return Species::query()->findOrFail($id);
    }

    public function create(array $attributes): Species
    {
        return Species::query()->create($attributes);
    }

    public function update(Species $species, array $attributes): Species
    {
        $species->update($attributes);

        return $species;
    }

    public function delete(Species $species): void
    {
        $species->delete();
    }

    public function isInUse(Species $species): bool
    {
        // Produits, lots et stock d'œufs (archivés compris : l'historique y fait référence).
        // Volailles : produits, lots, œufs, incubations ; ruminants : cheptels et animaux.
        return $species->products()->withTrashed()->exists()
            || $species->poultryBatches()->withTrashed()->exists()
            || $species->eggStockMovements()->exists()
            || $species->incubations()->withTrashed()->exists()
            || $species->herds()->withTrashed()->exists()
            || $species->animals()->withTrashed()->exists();
    }
}
