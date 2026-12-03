<?php

namespace App\Repositories\Eloquent;

use App\Enums\AnimalOrigin;
use App\Enums\AnimalStatus;
use App\Enums\BatchPurpose;
use App\Enums\CostTargetType;
use App\Enums\IncubationStatus;
use App\Enums\InventoryMovementType;
use App\Repositories\Contracts\KpiRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Requêtes d'agrégation (Query Builder, liaisons uniquement). Les tables à suppression douce
 * sont filtrées explicitement (`deleted_at IS NULL`) puisque le Query Builder ne le fait pas.
 */
class EloquentKpiRepository implements KpiRepositoryInterface
{
    public function dailyCollections(array $batchIds, CarbonImmutable $from, CarbonImmutable $to): array
    {
        if ($batchIds === []) {
            return [];
        }

        $result = [];
        DB::table('egg_collections')
            ->whereIn('poultry_batch_id', $batchIds)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->get(['poultry_batch_id', 'date', 'collected'])
            ->each(function (object $row) use (&$result): void {
                $result[(int) $row->poultry_batch_id][substr((string) $row->date, 0, 10)] = (int) $row->collected;
            });

        return $result;
    }

    public function dailyRemovals(array $batchIds, CarbonImmutable $to): array
    {
        if ($batchIds === []) {
            return [];
        }

        $result = [];
        foreach (['batch_mortalities', 'batch_outputs'] as $table) {
            DB::table($table)
                ->whereIn('poultry_batch_id', $batchIds)
                ->whereNull('deleted_at')
                ->where('date', '<=', $to->toDateString())
                ->groupBy('poultry_batch_id', 'date')
                ->selectRaw('poultry_batch_id, date, SUM(quantity) as total')
                ->get()
                ->each(function (object $row) use (&$result): void {
                    $day = substr((string) $row->date, 0, 10);
                    $batch = (int) $row->poultry_batch_id;
                    $result[$batch][$day] = ($result[$batch][$day] ?? 0) + (int) $row->total;
                });
        }

        return $result;
    }

    public function mortalityBetween(array $batchIds, CarbonImmutable $from, CarbonImmutable $to): array
    {
        if ($batchIds === []) {
            return [];
        }

        return DB::table('batch_mortalities')
            ->whereIn('poultry_batch_id', $batchIds)
            ->whereNull('deleted_at')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->groupBy('poultry_batch_id')
            ->selectRaw('poultry_batch_id, SUM(quantity) as total')
            ->pluck('total', 'poultry_batch_id')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }

    public function incubationResults(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $row = DB::table('incubations')
            ->whereNull('deleted_at')
            ->whereIn('status', [IncubationStatus::Hatched->value, IncubationStatus::Failed->value])
            ->whereRaw('COALESCE(hatch_date, DATE(failed_at)) BETWEEN ? AND ?', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('COUNT(*) as count')
            ->selectRaw('SUM(CASE WHEN fertile_count IS NOT NULL THEN eggs_set ELSE 0 END) as candled_set')
            ->selectRaw('SUM(COALESCE(fertile_count, 0)) as fertile')
            ->selectRaw('SUM(COALESCE(fertile_count, eggs_set)) as hatch_base')
            ->selectRaw('SUM(COALESCE(hatched_count, 0)) as hatched')
            ->first();

        return [
            'count' => (int) ($row->count ?? 0),
            'candled_set' => (int) ($row->candled_set ?? 0),
            'fertile' => (int) ($row->fertile ?? 0),
            'hatch_base' => (int) ($row->hatch_base ?? 0),
            'hatched' => (int) ($row->hatched ?? 0),
        ];
    }

    public function headcount(): array
    {
        return DB::table('animals')
            ->join('herds', 'herds.id', '=', 'animals.herd_id')
            ->join('species', 'species.id', '=', 'animals.species_id')
            ->whereNull('animals.deleted_at')
            ->where('animals.status', AnimalStatus::Active->value)
            ->groupBy('animals.herd_id', 'herds.name', 'species.name', 'animals.sex')
            ->orderBy('herds.name')
            ->selectRaw('animals.herd_id, herds.name as herd, species.name as species, animals.sex, COUNT(*) as total')
            ->get()
            ->map(fn (object $row): array => [
                'herd_id' => (int) $row->herd_id,
                'herd' => (string) $row->herd,
                'species' => (string) $row->species,
                'sex' => (string) $row->sex,
                'count' => (int) $row->total,
            ])
            ->values()
            ->all();
    }

    public function livestockMovements(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $period = [$from->toDateString(), $to->toDateString()];

        $births = DB::table('animals')
            ->whereNull('deleted_at')
            ->where('origin', AnimalOrigin::BornOnFarm->value)
            ->whereBetween('birth_date', $period)
            ->count();

        $exits = DB::table('animals')
            ->whereNull('deleted_at')
            ->where('status', '!=', AnimalStatus::Active->value)
            ->whereBetween('exit_date', $period)
            ->groupBy('status')
            ->selectRaw('status, COUNT(*) as total')
            ->pluck('total', 'status')
            ->map(fn ($total): int => (int) $total)
            ->all();

        return ['births' => $births, 'exits' => $exits];
    }

    public function revenueDue(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return (int) DB::table('revenues')
            ->whereNull('cancelled_at')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->sum('amount');
    }

    public function revenueCollected(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return (int) $this->collectedQuery()
            ->whereBetween('revenue_payments.date', [$from->toDateString(), $to->toDateString()])
            ->sum('revenue_payments.amount');
    }

    public function expenses(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return (int) DB::table('expenses')
            ->whereNull('deleted_at')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->sum('amount');
    }

    public function monthlyFinance(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $months = [];
        for ($month = $from->startOfMonth(); $month->lte($to); $month = $month->addMonth()) {
            $months[$month->format('Y-m')] = ['due' => 0, 'collected' => 0, 'expenses' => 0];
        }

        $period = [$from->toDateString(), $to->toDateString()];
        $month = "DATE_FORMAT(date, '%Y-%m')";

        $series = [
            'due' => DB::table('revenues')->whereNull('cancelled_at')->whereBetween('date', $period)
                ->groupByRaw($month)->selectRaw("{$month} as month, SUM(amount) as total"),
            'collected' => $this->collectedQuery()->whereBetween('revenue_payments.date', $period)
                ->groupByRaw("DATE_FORMAT(revenue_payments.date, '%Y-%m')")
                ->selectRaw("DATE_FORMAT(revenue_payments.date, '%Y-%m') as month, SUM(revenue_payments.amount) as total"),
            'expenses' => DB::table('expenses')->whereNull('deleted_at')->whereBetween('date', $period)
                ->groupByRaw($month)->selectRaw("{$month} as month, SUM(amount) as total"),
        ];

        foreach ($series as $key => $query) {
            $query->get()->each(function (object $row) use (&$months, $key): void {
                if (isset($months[$row->month])) {
                    $months[$row->month][$key] = (int) $row->total;
                }
            });
        }

        return $months;
    }

    public function imputedAmounts(): array
    {
        $byTarget = fn (Builder $query, string $sum): array => $query
            ->whereNotNull('target_type')
            ->groupBy('target_type', 'target_id')
            ->selectRaw("target_type, target_id, {$sum} as total")
            ->get()
            ->mapWithKeys(fn (object $row): array => ["{$row->target_type}:{$row->target_id}" => (int) $row->total])
            ->all();

        return [
            'revenues' => $byTarget(DB::table('revenues')->whereNull('cancelled_at'), 'SUM(amount)'),
            'expenses' => $byTarget(DB::table('expenses')->whereNull('deleted_at'), 'SUM(amount)'),
            // Valeur des consommations : négative en base (sortie de stock), rendue positive.
            'consumptions' => $byTarget(DB::table('inventory_movements')->where('type', InventoryMovementType::Consumption->value), '-SUM(value)'),
        ];
    }

    public function breedingAmountsByYear(): array
    {
        // Jointure sur les lots reproducteurs (archivés compris : leurs coûts restent réels).
        $byBreedingBatch = fn (Builder $query, string $table, string $sum): Builder => $query
            ->join('poultry_batches as b', function ($join) use ($table): void {
                $join->on('b.id', '=', "{$table}.target_id")
                    ->where("{$table}.target_type", '=', CostTargetType::PoultryBatch->value);
            })
            ->where('b.purpose', BatchPurpose::Breeding->value)
            ->groupBy('b.species_id')
            ->groupByRaw("YEAR({$table}.date)")
            ->selectRaw("b.species_id, YEAR({$table}.date) as year, {$sum} as total");

        $result = [];
        $add = function (Builder $query, string $key) use (&$result): void {
            $query->get()->each(function (object $row) use (&$result, $key): void {
                $species = (int) $row->species_id;
                $year = (int) $row->year;
                $result[$species][$year] ??= ['costs' => 0, 'revenues' => 0];
                $result[$species][$year][$key] += (int) $row->total;
            });
        };

        $add($byBreedingBatch(DB::table('expenses')->whereNull('expenses.deleted_at'), 'expenses', 'SUM(expenses.amount)'), 'costs');
        $add($byBreedingBatch(DB::table('inventory_movements')->where('inventory_movements.type', InventoryMovementType::Consumption->value), 'inventory_movements', '-SUM(inventory_movements.value)'), 'costs');
        $add($byBreedingBatch(DB::table('revenues')->whereNull('revenues.cancelled_at'), 'revenues', 'SUM(revenues.amount)'), 'revenues');

        return $result;
    }

    public function hatchedByYear(): array
    {
        $result = [];
        DB::table('incubations')
            ->whereNull('deleted_at')
            ->where('status', IncubationStatus::Hatched->value)
            ->whereNotNull('hatch_date')
            ->groupBy('species_id')
            ->groupByRaw('YEAR(hatch_date)')
            ->selectRaw('species_id, YEAR(hatch_date) as year, SUM(hatched_count) as total')
            ->get()
            ->each(function (object $row) use (&$result): void {
                $result[(int) $row->species_id][(int) $row->year] = (int) $row->total;
            });

        return $result;
    }

    public function purchasePricesByHerd(): array
    {
        return DB::table('animals')
            ->whereNull('deleted_at')
            ->whereNotNull('purchase_price')
            ->groupBy('herd_id')
            ->selectRaw('herd_id, SUM(purchase_price) as total')
            ->pluck('total', 'herd_id')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }

    public function animalHerds(): array
    {
        return DB::table('animals')
            ->pluck('herd_id', 'id')
            ->map(fn ($herd): int => (int) $herd)
            ->all();
    }

    public function topCustomers(CarbonImmutable $from, CarbonImmutable $to, int $limit = 5): array
    {
        return DB::table('revenues')
            ->join('customers', 'customers.id', '=', 'revenues.customer_id')
            ->whereNull('revenues.cancelled_at')
            ->whereBetween('revenues.date', [$from->toDateString(), $to->toDateString()])
            ->groupBy('customers.id', 'customers.name')
            ->orderByDesc('total')
            ->limit($limit)
            ->selectRaw('customers.name as customer, SUM(revenues.amount) as total, COUNT(*) as count')
            ->get()
            ->map(fn (object $row): array => ['customer' => (string) $row->customer, 'amount' => (int) $row->total, 'count' => (int) $row->count])
            ->values()
            ->all();
    }

    /**
     * Encaissements non supprimés, de recettes non annulées.
     */
    private function collectedQuery(): Builder
    {
        return DB::table('revenue_payments')
            ->join('revenues', 'revenues.id', '=', 'revenue_payments.revenue_id')
            ->whereNull('revenue_payments.deleted_at')
            ->whereNull('revenues.cancelled_at');
    }
}
