<?php

namespace App\Repositories\Contracts;

use App\Enums\BatchStatus;
use App\Models\BatchMortality;
use App\Models\BatchOutput;
use App\Models\PoultryBatch;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Accès aux lots de volailles, à leurs mortalités et à leurs sorties.
 */
interface PoultryBatchRepositoryInterface
{
    /**
     * Lots (espèce, bâtiment et sommes des mortalités / sorties chargées), les plus récents d'abord.
     *
     * @return Collection<int, PoultryBatch>
     */
    public function list(?BatchStatus $status = null): Collection;

    /**
     * Lots actifs de ponte ou de reproduction (collecte d'œufs), avec sommes chargées.
     *
     * @return Collection<int, PoultryBatch>
     */
    public function activeLaying(): Collection;

    public function findOrFail(int $id): PoultryBatch;

    /**
     * Relit le lot en verrouillant sa ligne jusqu'à la fin de la transaction (saisies concurrentes).
     */
    public function lockForUpdate(int $id): PoultryBatch;

    /**
     * Prochain numéro de séquence pour un préfixe et une année (lots archivés compris).
     * À appeler dans une transaction : verrouille les codes existants du préfixe.
     */
    public function nextSequence(string $prefix, int $year): int;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, string $code): PoultryBatch;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(PoultryBatch $batch, array $attributes): PoultryBatch;

    public function setStatus(PoultryBatch $batch, BatchStatus $status): void;

    /**
     * Oiseaux retirés (mortalités + sorties non supprimées).
     */
    public function removedCount(PoultryBatch $batch): int;

    /**
     * Effectif courant = initial − mortalités − sorties.
     */
    public function currentCount(PoultryBatch $batch): int;

    public function totalMortality(PoultryBatch $batch): int;

    public function firstEntryDate(PoultryBatch $batch): ?CarbonImmutable;

    /**
     * @return Collection<int, BatchMortality>
     */
    public function mortalities(PoultryBatch $batch): Collection;

    /**
     * @return Collection<int, BatchOutput>
     */
    public function outputs(PoultryBatch $batch): Collection;

    public function findMortalityOrFail(int $id): BatchMortality;

    public function findOutputOrFail(int $id): BatchOutput;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createMortality(PoultryBatch $batch, array $attributes): BatchMortality;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createOutput(PoultryBatch $batch, array $attributes): BatchOutput;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateEntry(BatchMortality|BatchOutput $entry, array $attributes): void;

    public function deleteEntry(BatchMortality|BatchOutput $entry): void;
}
