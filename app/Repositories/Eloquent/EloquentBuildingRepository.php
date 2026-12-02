<?php

namespace App\Repositories\Eloquent;

use App\Models\Building;
use App\Repositories\Contracts\BuildingRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentBuildingRepository implements BuildingRepositoryInterface
{
    public function all(): Collection
    {
        return Building::query()->orderBy('name')->get();
    }

    public function findOrFail(int $id): Building
    {
        return Building::query()->findOrFail($id);
    }

    public function create(array $attributes): Building
    {
        return Building::query()->create($attributes);
    }

    public function update(Building $building, array $attributes): Building
    {
        $building->update($attributes);

        return $building;
    }

    public function delete(Building $building): void
    {
        $building->delete();
    }

    public function isInUse(Building $building): bool
    {
        // Lots et cheptels (archivés compris).
        return $building->poultryBatches()->withTrashed()->exists()
            || $building->herds()->withTrashed()->exists();
    }
}
