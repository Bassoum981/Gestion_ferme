<?php

namespace App\Repositories\Eloquent;

use App\Enums\IncubationStatus;
use App\Models\Incubation;
use App\Models\Incubator;
use App\Repositories\Contracts\IncubationRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

class EloquentIncubationRepository implements IncubationRepositoryInterface
{
    public function list(?bool $running = null): Collection
    {
        return Incubation::query()
            ->with(['species', 'incubator', 'batch'])
            ->when($running === true, fn ($query) => $query->whereIn('status', IncubationStatus::running())->orderBy('expected_hatch_date'))
            ->when($running === false, fn ($query) => $query->whereNotIn('status', IncubationStatus::running())->orderByDesc('set_date'))
            ->when($running === null, fn ($query) => $query->orderByDesc('set_date'))
            ->orderByDesc('id')
            ->get();
    }

    public function findOrFail(int $id): Incubation
    {
        return Incubation::query()->with(['species', 'incubator', 'batch', 'creator', 'candler', 'hatcher'])->findOrFail($id);
    }

    public function lockForUpdate(int $id): Incubation
    {
        return Incubation::query()->with('species')->lockForUpdate()->findOrFail($id);
    }

    public function lockIncubator(int $incubatorId): Incubator
    {
        return Incubator::query()->lockForUpdate()->findOrFail($incubatorId);
    }

    public function occupiedSlots(int $incubatorId): int
    {
        return (int) Incubation::query()
            ->where('incubator_id', $incubatorId)
            ->whereIn('status', IncubationStatus::running())
            ->selectRaw('COALESCE(SUM(COALESCE(fertile_count, eggs_set)), 0) as total')
            ->value('total');
    }

    public function occupiedSlotsByIncubator(): array
    {
        return Incubation::query()
            ->selectRaw('incubator_id, SUM(COALESCE(fertile_count, eggs_set)) as total')
            ->whereIn('status', IncubationStatus::running())
            ->groupBy('incubator_id')
            ->pluck('total', 'incubator_id')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }

    public function create(array $attributes, CarbonImmutable $expectedHatchDate): Incubation
    {
        $incubation = new Incubation($attributes);
        $incubation->expected_hatch_date = $expectedHatchDate;
        $incubation->status = IncubationStatus::Incubating;
        $incubation->save();

        return $incubation;
    }

    public function apply(Incubation $incubation, array $attributes): void
    {
        $incubation->forceFill($attributes)->save();
    }
}
