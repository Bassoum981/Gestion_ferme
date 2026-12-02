<?php

namespace App\Repositories\Eloquent;

use App\Models\EggCollection;
use App\Models\PoultryBatch;
use App\Repositories\Contracts\EggCollectionRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

class EloquentEggCollectionRepository implements EggCollectionRepositoryInterface
{
    public function forDate(CarbonImmutable $date): Collection
    {
        return EggCollection::query()
            ->with(['batch', 'creator'])
            ->whereDate('date', $date)
            ->get();
    }

    public function findOrFail(int $id): EggCollection
    {
        return EggCollection::query()->with('batch.species')->findOrFail($id);
    }

    public function lockForUpdate(int $id): EggCollection
    {
        return EggCollection::query()->lockForUpdate()->findOrFail($id);
    }

    public function existsFor(int $batchId, CarbonImmutable $date): bool
    {
        return EggCollection::query()
            ->where('poultry_batch_id', $batchId)
            ->whereDate('date', $date)
            ->exists();
    }

    public function create(PoultryBatch $batch, array $attributes): EggCollection
    {
        return $batch->eggCollections()->create($attributes);
    }

    public function update(EggCollection $collection, array $attributes): void
    {
        $collection->update($attributes);
    }
}
