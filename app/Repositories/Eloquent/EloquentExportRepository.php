<?php

namespace App\Repositories\Eloquent;

use App\Enums\AnimalEventType;
use App\Models\Animal;
use App\Models\AnimalEvent;
use App\Models\EggCollection;
use App\Models\Expense;
use App\Models\InventoryMovement;
use App\Models\PoultryBatch;
use App\Models\Revenue;
use App\Repositories\Contracts\ExportRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

class EloquentExportRepository implements ExportRepositoryInterface
{
    private const CHUNK = 500;

    public function revenues(CarbonImmutable $from, CarbonImmutable $to): LazyCollection
    {
        return Revenue::query()
            ->with(['customer', 'target'])
            ->whereBetween('date', $this->period($from, $to))
            ->orderBy('date')->orderBy('id')
            ->lazy(self::CHUNK);
    }

    public function expenses(CarbonImmutable $from, CarbonImmutable $to): LazyCollection
    {
        return Expense::query()
            ->with(['category', 'supplier', 'target', 'purchase'])
            ->whereBetween('date', $this->period($from, $to))
            ->orderBy('date')->orderBy('id')
            ->lazy(self::CHUNK);
    }

    public function inventoryMovements(CarbonImmutable $from, CarbonImmutable $to): LazyCollection
    {
        return InventoryMovement::query()
            ->with(['item', 'target'])
            ->whereBetween('date', $this->period($from, $to))
            ->orderBy('date')->orderBy('id')
            ->lazy(self::CHUNK);
    }

    public function eggCollections(CarbonImmutable $from, CarbonImmutable $to): LazyCollection
    {
        return EggCollection::query()
            ->with('batch.species')
            ->whereBetween('date', $this->period($from, $to))
            ->orderBy('date')->orderBy('poultry_batch_id')
            ->lazy(self::CHUNK);
    }

    public function batches(CarbonImmutable $from, CarbonImmutable $to): LazyCollection
    {
        $period = $this->period($from, $to);
        $inPeriod = fn (Builder $query) => $query->whereBetween('date', $period);
        $untilEnd = fn (Builder $query) => $query->where('date', '<=', $to->toDateString());

        return PoultryBatch::query()
            ->with(['species', 'building'])
            ->where('start_date', '<=', $to->toDateString())
            ->withSum(['mortalities as period_mortality' => $inPeriod], 'quantity')
            ->withSum(['outputs as period_outputs' => $inPeriod], 'quantity')
            ->withSum(['mortalities as mortality_until_end' => $untilEnd], 'quantity')
            ->withSum(['outputs as outputs_until_end' => $untilEnd], 'quantity')
            ->withSum(['eggCollections as period_collected' => $inPeriod], 'collected')
            ->orderBy('code')
            ->lazy(self::CHUNK);
    }

    public function animals(): LazyCollection
    {
        return Animal::query()
            ->with(['species', 'herd'])
            ->orderBy('tag_number')
            ->lazy(self::CHUNK);
    }

    public function lastWeighings(): array
    {
        // Dernière pesée par animal : sous-requête sur la date maximale (liaisons uniquement).
        $latest = DB::table('animal_events')
            ->whereNull('deleted_at')
            ->where('type', AnimalEventType::Weighing->value)
            ->groupBy('animal_id')
            ->selectRaw('animal_id, MAX(date) as last_date');

        return DB::table('animal_events as e')
            ->joinSub($latest, 'l', fn ($join) => $join->on('l.animal_id', '=', 'e.animal_id')->on('l.last_date', '=', 'e.date'))
            ->whereNull('e.deleted_at')
            ->where('e.type', AnimalEventType::Weighing->value)
            ->orderBy('e.id')
            ->get(['e.animal_id', 'e.date', 'e.value'])
            ->mapWithKeys(fn (object $row): array => [(int) $row->animal_id => ['date' => substr((string) $row->date, 0, 10), 'value' => (string) $row->value]])
            ->all();
    }

    public function animalEvents(CarbonImmutable $from, CarbonImmutable $to): LazyCollection
    {
        return AnimalEvent::query()
            ->with('animal.species')
            ->whereBetween('date', $this->period($from, $to))
            ->orderBy('date')->orderBy('id')
            ->lazy(self::CHUNK);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function period(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return [$from->toDateString(), $to->toDateString()];
    }
}
