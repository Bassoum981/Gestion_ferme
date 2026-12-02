<?php

namespace App\Repositories\Eloquent;

use App\Enums\BatchPurpose;
use App\Enums\BatchStatus;
use App\Models\BatchMortality;
use App\Models\BatchOutput;
use App\Models\PoultryBatch;
use App\Repositories\Contracts\PoultryBatchRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class EloquentPoultryBatchRepository implements PoultryBatchRepositoryInterface
{
    public function list(?BatchStatus $status = null): Collection
    {
        return PoultryBatch::query()
            ->with(['species', 'building'])
            ->withSum('mortalities', 'quantity')
            ->withSum('outputs', 'quantity')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();
    }

    public function activeLaying(): Collection
    {
        return PoultryBatch::query()
            ->with(['species', 'building'])
            ->withSum('mortalities', 'quantity')
            ->withSum('outputs', 'quantity')
            ->where('status', BatchStatus::Active)
            ->whereIn('purpose', [BatchPurpose::Laying, BatchPurpose::Breeding])
            ->orderBy('code')
            ->get();
    }

    public function findOrFail(int $id): PoultryBatch
    {
        return PoultryBatch::query()->with(['species', 'building'])->findOrFail($id);
    }

    public function lockForUpdate(int $id): PoultryBatch
    {
        return PoultryBatch::query()->lockForUpdate()->findOrFail($id);
    }

    public function nextSequence(string $prefix, int $year): int
    {
        // Requête brute sur la table (archivés compris) ; le CAST évite l'ordre alphabétique
        // (« 1000 » < « 999 »). Le verrou empêche deux créations simultanées d'obtenir le même numéro.
        $max = DB::table('poultry_batches')
            ->where('code', 'like', "{$prefix}-{$year}-%")
            ->lockForUpdate()
            ->selectRaw("MAX(CAST(SUBSTRING_INDEX(code, '-', -1) AS UNSIGNED)) as max_sequence")
            ->value('max_sequence');

        return ((int) $max) + 1;
    }

    public function create(array $attributes, string $code): PoultryBatch
    {
        $batch = new PoultryBatch($attributes);
        $batch->code = $code;
        $batch->status = BatchStatus::Active;
        $batch->save();

        return $batch;
    }

    public function update(PoultryBatch $batch, array $attributes): PoultryBatch
    {
        $batch->update($attributes);

        return $batch;
    }

    public function setStatus(PoultryBatch $batch, BatchStatus $status): void
    {
        $batch->status = $status;
        $batch->save();
    }

    public function removedCount(PoultryBatch $batch): int
    {
        return $this->totalMortality($batch) + (int) $batch->outputs()->sum('quantity');
    }

    public function currentCount(PoultryBatch $batch): int
    {
        return $batch->initial_count - $this->removedCount($batch);
    }

    public function totalMortality(PoultryBatch $batch): int
    {
        return (int) $batch->mortalities()->sum('quantity');
    }

    public function firstEntryDate(PoultryBatch $batch): ?CarbonImmutable
    {
        $dates = array_filter([
            $batch->mortalities()->min('date'),
            $batch->outputs()->min('date'),
        ]);

        return $dates === [] ? null : CarbonImmutable::parse(min($dates));
    }

    public function mortalities(PoultryBatch $batch): Collection
    {
        return $batch->mortalities()->with('creator')->orderByDesc('date')->orderByDesc('id')->get();
    }

    public function outputs(PoultryBatch $batch): Collection
    {
        return $batch->outputs()->with('creator')->orderByDesc('date')->orderByDesc('id')->get();
    }

    public function findMortalityOrFail(int $id): BatchMortality
    {
        return BatchMortality::query()->findOrFail($id);
    }

    public function findOutputOrFail(int $id): BatchOutput
    {
        return BatchOutput::query()->findOrFail($id);
    }

    public function createMortality(PoultryBatch $batch, array $attributes): BatchMortality
    {
        return $batch->mortalities()->create($attributes);
    }

    public function createOutput(PoultryBatch $batch, array $attributes): BatchOutput
    {
        return $batch->outputs()->create($attributes);
    }

    public function updateEntry(BatchMortality|BatchOutput $entry, array $attributes): void
    {
        $entry->update($attributes);
    }

    public function deleteEntry(BatchMortality|BatchOutput $entry): void
    {
        $entry->delete();
    }
}
