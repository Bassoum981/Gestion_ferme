<?php

namespace App\Repositories\Eloquent;

use App\Models\Incubation;
use App\Models\Incubator;
use App\Repositories\Contracts\IncubatorRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentIncubatorRepository implements IncubatorRepositoryInterface
{
    public function all(): Collection
    {
        return Incubator::query()->orderBy('name')->get();
    }

    public function findOrFail(int $id): Incubator
    {
        return Incubator::query()->findOrFail($id);
    }

    public function create(array $attributes): Incubator
    {
        return Incubator::query()->create($attributes);
    }

    public function update(Incubator $incubator, array $attributes): Incubator
    {
        $incubator->update($attributes);

        return $incubator;
    }

    public function delete(Incubator $incubator): void
    {
        $incubator->delete();
    }

    public function isInUse(Incubator $incubator): bool
    {
        // Incubations, terminées et archivées comprises : l'historique y fait référence.
        return Incubation::withTrashed()->where('incubator_id', $incubator->id)->exists();
    }
}
