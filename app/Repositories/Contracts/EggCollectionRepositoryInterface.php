<?php

namespace App\Repositories\Contracts;

use App\Models\EggCollection;
use App\Models\PoultryBatch;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Accès aux collectes d'œufs.
 */
interface EggCollectionRepositoryInterface
{
    /**
     * Collectes d'une journée, avec lot et auteur.
     *
     * @return Collection<int, EggCollection>
     */
    public function forDate(CarbonImmutable $date): Collection;

    public function findOrFail(int $id): EggCollection;

    public function lockForUpdate(int $id): EggCollection;

    public function existsFor(int $batchId, CarbonImmutable $date): bool;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(PoultryBatch $batch, array $attributes): EggCollection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(EggCollection $collection, array $attributes): void;
}
