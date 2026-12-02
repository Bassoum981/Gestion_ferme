<?php

namespace App\Repositories\Eloquent;

use App\Enums\AnimalStatus;
use App\Enums\Sex;
use App\Models\AnimalEvent;
use App\Models\Herd;
use App\Repositories\Contracts\HerdRepositoryInterface;
use App\Support\CostImputation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class EloquentHerdRepository implements HerdRepositoryInterface
{
    public function all(): Collection
    {
        return $this->query()->get();
    }

    public function forSpecies(int $speciesId): Collection
    {
        return $this->query()->where('species_id', $speciesId)->get();
    }

    public function findOrFail(int $id): Herd
    {
        return Herd::query()->with(['species', 'building'])->findOrFail($id);
    }

    public function create(array $attributes): Herd
    {
        return Herd::query()->create($attributes);
    }

    public function update(Herd $herd, array $attributes): Herd
    {
        $herd->update($attributes);

        return $herd;
    }

    public function delete(Herd $herd): void
    {
        $herd->delete();
    }

    public function isInUse(Herd $herd): bool
    {
        return $herd->animals()->withTrashed()->exists()
            || AnimalEvent::withTrashed()
                ->where(fn ($query) => $query->where('from_herd_id', $herd->id)->orWhere('to_herd_id', $herd->id))
                ->exists()
            || CostImputation::exists($herd);
    }

    /**
     * @return Builder<Herd>
     */
    private function query(): Builder
    {
        return Herd::query()
            ->with(['species', 'building'])
            ->withCount([
                'animals as active_males_count' => fn ($query) => $query->where('status', AnimalStatus::Active)->where('sex', Sex::Male),
                'animals as active_females_count' => fn ($query) => $query->where('status', AnimalStatus::Active)->where('sex', Sex::Female),
            ])
            ->orderBy('name');
    }
}
