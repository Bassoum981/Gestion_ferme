<?php

namespace App\Services;

use App\Enums\AnimalStatus;
use App\Enums\BatchOrigin;
use App\Enums\BatchPurpose;
use App\Enums\CostTargetType;
use App\Enums\SpeciesCategory;
use App\Models\Incubation;
use App\Models\InventoryItem;
use App\Models\PoultryBatch;
use App\Repositories\Contracts\EggStockRepositoryInterface;
use App\Repositories\Contracts\HerdRepositoryInterface;
use App\Repositories\Contracts\IncubationRepositoryInterface;
use App\Repositories\Contracts\InventoryItemRepositoryInterface;
use App\Repositories\Contracts\InventoryMovementRepositoryInterface;
use App\Repositories\Contracts\KpiRepositoryInterface;
use App\Repositories\Contracts\PoultryBatchRepositoryInterface;
use App\Repositories\Contracts\RevenueRepositoryInterface;
use App\Repositories\Contracts\SpeciesRepositoryInterface;
use App\Support\Quantity;
use Carbon\CarbonImmutable;

/**
 * Indicateurs du tableau de bord (CLAUDE.md, section 6). Lecture seule.
 *
 * Définitions retenues :
 * - Effectif d'un lot un jour J = effectif initial − oiseaux sortis (mortalités + sorties) AVANT J :
 *   un oiseau mort dans la journée a pu pondre ce jour-là.
 * - Taux de ponte d'un jour = œufs collectés / effectif du jour. Sur une période (7 j, 30 j) :
 *   Σ collectés / Σ effectifs des seuls jours collectés, pour qu'un oubli de saisie ne fasse
 *   pas chuter le taux.
 * - Chute de ponte : taux du dernier jour collecté (aujourd'hui ou hier) inférieur de plus du
 *   seuil (Paramétrage, 15 % par défaut) au taux moyen des 7 jours précédents (3 jours collectés
 *   au minimum pour comparer).
 * - CA = montants dus des recettes non annulées (date de la recette) ; l'encaissé est montré à côté.
 *   Marge = CA − dépenses (les achats d'intrants sont des dépenses : les consommations ne sont pas
 *   recomptées).
 * - Marge par lot / cheptel, depuis le début : recettes imputées − dépenses imputées − valeur des
 *   intrants consommés imputés ; pour un cheptel, montants imputés à ses animaux compris, et prix
 *   d'achat de ses animaux déduits.
 * - Lots reproducteurs : pas de marge, ce sont des centres de coût. Coût net d'une espèce sur une
 *   année = coûts imputés à ses lots reproducteurs − leurs recettes (œufs de table vendus…) ;
 *   coût d'un poussin = coût net / poussins éclos de l'espèce dans l'année (jamais négatif).
 *   Un lot de chair ou de ponte issu d'une éclosion porte en plus ses poussins : coût net de l'année
 *   où il a commencé × effectif initial ÷ éclos de cette année (sans arrondi intermédiaire). Les reproducteurs eux-mêmes ne
 *   portent pas de coût de poussin (ce serait circulaire). Calculé à l'affichage : le coût d'un
 *   poussin de l'année en cours évolue jusqu'au 31 décembre.
 */
class KpiService
{
    public const HATCH_ALERT_DAYS = 2;

    private const MIN_DAYS_FOR_DROP = 3;

    public function __construct(
        private readonly KpiRepositoryInterface $kpis,
        private readonly PoultryBatchRepositoryInterface $batches,
        private readonly IncubationRepositoryInterface $incubations,
        private readonly InventoryItemRepositoryInterface $items,
        private readonly InventoryMovementRepositoryInterface $movements,
        private readonly EggStockRepositoryInterface $eggs,
        private readonly SpeciesRepositoryInterface $species,
        private readonly HerdRepositoryInterface $herds,
        private readonly RevenueRepositoryInterface $revenues,
        private readonly AppSettingService $settings,
    ) {}

    /**
     * Lots de ponte et de reproduction actifs : effectif, taux de ponte (jour, 7 j, 30 j),
     * mortalité (cumulée, 30 j) et courbe du taux sur 30 jours.
     *
     * @return list<array{batch: PoultryBatch, count: int, rate_today: ?float, rate_7: ?float, rate_30: ?float, mortality_rate: float, mortality_30: int, series: array<string, ?float>}>
     */
    public function layingBatches(CarbonImmutable $today): array
    {
        $batches = $this->batches->activeLaying();
        $ids = $batches->pluck('id')->all();
        $from = $today->subDays(29);
        $collections = $this->kpis->dailyCollections($ids, $from, $today);
        $removals = $this->kpis->dailyRemovals($ids, $today);
        $mortality30 = $this->kpis->mortalityBetween($ids, $from, $today);

        $rows = [];
        foreach ($batches as $batch) {
            $daily = $this->dailyRates($batch, $collections[$batch->id] ?? [], $removals[$batch->id] ?? [], $from, $today);
            $removed = array_sum($removals[$batch->id] ?? []);
            $dead = (int) $batch->getAttribute('mortalities_sum_quantity');

            $rows[] = [
                'batch' => $batch,
                'count' => $batch->initial_count - $removed,
                'rate_today' => $daily[$today->toDateString()]['rate'] ?? null,
                'rate_7' => $this->periodRate($daily, $today->subDays(6), $today),
                'rate_30' => $this->periodRate($daily, $from, $today),
                'mortality_rate' => $batch->initial_count > 0 ? round($dead / $batch->initial_count * 100, 1) : 0.0,
                'mortality_30' => $mortality30[$batch->id] ?? 0,
                'series' => array_map(fn (array $day): ?float => $day['rate'], $daily),
            ];
        }

        return $rows;
    }

    /**
     * Alertes du jour : intrants sous le seuil, éclosions imminentes, chutes de ponte.
     * Aucune valeur monétaire : ces alertes sont aussi montrées à l'ouvrier.
     *
     * @return array{inventory: list<array{item: InventoryItem, stock: int}>, hatches: list<Incubation>, laying: list<array{batch: PoultryBatch, date: string, rate: float, average: float, drop: float}>}
     */
    public function alerts(CarbonImmutable $today): array
    {
        return [
            'inventory' => $this->lowInventory(),
            'hatches' => $this->upcomingHatches($today),
            'laying' => $this->layingDrops($today),
        ];
    }

    /**
     * @return list<array{item: InventoryItem, stock: int}> stock en millièmes
     */
    public function lowInventory(): array
    {
        $stocks = $this->movements->stockByItem();

        return $this->items->all()
            ->filter(fn (InventoryItem $item): bool => $item->is_active && $item->isBelowThreshold($stocks[$item->id]['quantity'] ?? 0))
            ->map(fn (InventoryItem $item): array => ['item' => $item, 'stock' => $stocks[$item->id]['quantity'] ?? 0])
            ->values()
            ->all();
    }

    /**
     * Incubations en cours dont l'éclosion est prévue d'ici 2 jours (ou déjà dépassée).
     *
     * @return list<Incubation>
     */
    public function upcomingHatches(CarbonImmutable $today): array
    {
        $limit = $today->addDays(self::HATCH_ALERT_DAYS);

        return $this->incubations->list(running: true)
            ->filter(fn (Incubation $incubation): bool => $incubation->expected_hatch_date->lte($limit))
            ->values()
            ->all();
    }

    /**
     * @return list<array{batch: PoultryBatch, date: string, rate: float, average: float, drop: float}>
     */
    public function layingDrops(CarbonImmutable $today): array
    {
        $threshold = $this->settings->layingDropThreshold();
        $batches = $this->batches->activeLaying();
        $ids = $batches->pluck('id')->all();
        $from = $today->subDays(8);
        $collections = $this->kpis->dailyCollections($ids, $from, $today);
        $removals = $this->kpis->dailyRemovals($ids, $today);

        $alerts = [];
        foreach ($batches as $batch) {
            $daily = $this->dailyRates($batch, $collections[$batch->id] ?? [], $removals[$batch->id] ?? [], $from, $today);

            // Dernier jour collecté : aujourd'hui, sinon hier (la collecte du jour peut manquer encore).
            $last = null;
            foreach ([$today, $today->subDay()] as $day) {
                if (($daily[$day->toDateString()]['rate'] ?? null) !== null) {
                    $last = $day;
                    break;
                }
            }
            if ($last === null) {
                continue;
            }

            $previous = array_filter(
                $daily,
                fn (array $day, string $date): bool => $day['rate'] !== null && $date >= $last->subDays(7)->toDateString() && $date < $last->toDateString(),
                ARRAY_FILTER_USE_BOTH,
            );
            if (count($previous) < self::MIN_DAYS_FOR_DROP) {
                continue;
            }

            $average = $this->ratio(array_sum(array_column($previous, 'collected')), array_sum(array_column($previous, 'count')));
            $rate = (float) $daily[$last->toDateString()]['rate'];

            if ($average !== null && $average > 0 && $rate < $average * (1 - $threshold / 100)) {
                $alerts[] = [
                    'batch' => $batch,
                    'date' => $last->toDateString(),
                    'rate' => $rate,
                    'average' => $average,
                    'drop' => round(($average - $rate) / $average * 100, 1),
                ];
            }
        }

        return $alerts;
    }

    /**
     * Stock d'œufs en vrac par espèce de volaille active.
     *
     * @return list<array{species: string, stock: int}>
     */
    public function eggStock(): array
    {
        $stocks = $this->eggs->stockBySpecies();

        return $this->species->active(SpeciesCategory::Poultry)
            ->map(fn ($species): array => ['species' => $species->name, 'stock' => $stocks[$species->id] ?? 0])
            ->values()
            ->all();
    }

    /**
     * Taux de fertilité et d'éclosion des incubations terminées sur la période.
     *
     * @return array{count: int, fertility: ?float, hatch: ?float}
     */
    public function incubationRates(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $results = $this->kpis->incubationResults($from, $to);

        return [
            'count' => $results['count'],
            'fertility' => $this->ratio($results['fertile'], $results['candled_set']),
            'hatch' => $this->ratio($results['hatched'], $results['hatch_base']),
        ];
    }

    /**
     * Ruminants : effectif par cheptel (mâles / femelles), par espèce, naissances et sorties.
     *
     * @return array{herds: list<array{herd: string, species: string, male: int, female: int, total: int}>, species: array<string, int>, total: int, births: int, exits: array<string, int>}
     */
    public function livestock(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $herds = [];
        $species = [];
        foreach ($this->kpis->headcount() as $row) {
            $herds[$row['herd_id']] ??= ['herd' => $row['herd'], 'species' => $row['species'], 'male' => 0, 'female' => 0, 'total' => 0];
            $herds[$row['herd_id']][$row['sex'] === 'male' ? 'male' : 'female'] += $row['count'];
            $herds[$row['herd_id']]['total'] += $row['count'];
            $species[$row['species']] = ($species[$row['species']] ?? 0) + $row['count'];
        }

        $movements = $this->kpis->livestockMovements($from, $to);
        $exits = [];
        foreach ($movements['exits'] as $status => $count) {
            $exits[AnimalStatus::from($status)->label()] = $count;
        }

        return [
            'herds' => array_values($herds),
            'species' => $species,
            'total' => array_sum($species),
            'births' => $movements['births'],
            'exits' => $exits,
        ];
    }

    /**
     * Finances du mois et de l'année du mois donné, créances, meilleurs clients de l'année,
     * séries des 12 derniers mois.
     *
     * @return array{month: array{due: int, collected: int, expenses: int, margin: int}, year: array{due: int, collected: int, expenses: int, margin: int}, receivable: int, top_customers: list<array{customer: string, amount: int, count: int}>, monthly: array<string, array{due: int, collected: int, expenses: int}>}
     */
    public function finance(CarbonImmutable $month): array
    {
        $monthStart = $month->startOfMonth();
        $monthEnd = $month->endOfMonth();
        $yearStart = $month->startOfYear();
        $yearEnd = $month->endOfYear();

        return [
            'month' => $this->financeTotals($monthStart, $monthEnd),
            'year' => $this->financeTotals($yearStart, $yearEnd),
            'receivable' => $this->revenues->totalReceivable(),
            'top_customers' => $this->kpis->topCustomers($yearStart, $yearEnd),
            'monthly' => $this->kpis->monthlyFinance($monthStart->subMonths(11), $monthEnd),
        ];
    }

    /**
     * Reproducteurs : coût net et coût d'un poussin, par espèce et par année.
     *
     * @return array<int, array<int, array{costs: int, revenues: int, net: int, hatched: int, unit: ?int}>> espèce → année
     */
    public function chickCosts(): array
    {
        $amounts = $this->kpis->breedingAmountsByYear();
        $hatched = $this->kpis->hatchedByYear();

        $result = [];
        foreach (array_unique([...array_keys($amounts), ...array_keys($hatched)]) as $speciesId) {
            $years = array_unique([...array_keys($amounts[$speciesId] ?? []), ...array_keys($hatched[$speciesId] ?? [])]);
            foreach ($years as $year) {
                $costs = $amounts[$speciesId][$year]['costs'] ?? 0;
                $revenues = $amounts[$speciesId][$year]['revenues'] ?? 0;
                $count = $hatched[$speciesId][$year] ?? 0;
                $net = max(0, $costs - $revenues);
                $result[$speciesId][$year] = [
                    'costs' => $costs,
                    'revenues' => $revenues,
                    'net' => $net,
                    'hatched' => $count,
                    'unit' => $count > 0 ? (int) round($net / $count) : null,
                ];
            }
        }

        return $result;
    }

    /**
     * Marge depuis le début des lots de chair et de ponte et des cheptels portant au moins un
     * montant ; centre de coût des reproducteurs pour l'année donnée.
     *
     * @return array{batches: list<array{label: string, active: bool, revenues: int, costs: int, chicks: int, margin: int}>, herds: list<array{label: string, active: bool, revenues: int, costs: int, margin: int}>, breeding: list<array{species: string, costs: int, revenues: int, net: int, hatched: int, unit: ?int}>}
     */
    public function margins(int $year): array
    {
        $chickCosts = $this->chickCosts();
        $amounts = $this->kpis->imputedAmounts();
        $sum = fn (string $key, array $values): int => $values[$key] ?? 0;

        // Montants imputés aux animaux, reportés sur leur cheptel.
        $herdTotals = [];
        foreach ($this->kpis->animalHerds() as $animalId => $herdId) {
            $key = CostTargetType::Animal->value.':'.$animalId;
            foreach (['revenues', 'expenses', 'consumptions'] as $kind) {
                $herdTotals[$herdId][$kind] = ($herdTotals[$herdId][$kind] ?? 0) + $sum($key, $amounts[$kind]);
            }
        }
        $purchases = $this->kpis->purchasePricesByHerd();

        $batches = [];
        foreach ($this->batches->list() as $batch) {
            if ($batch->purpose === BatchPurpose::Breeding) {
                continue;
            }

            $key = CostTargetType::PoultryBatch->value.':'.$batch->id;
            $revenues = $sum($key, $amounts['revenues']);
            $costs = $sum($key, $amounts['expenses']) + $sum($key, $amounts['consumptions']);
            // Coût des poussins calculé d'un seul tenant (coût net × effectif ÷ éclos) : arrondir
            // d'abord le coût unitaire au franc fausserait le total de plusieurs centaines de FCFA.
            $breedingYear = $batch->origin === BatchOrigin::Hatch ? ($chickCosts[$batch->species_id][$batch->start_date->year] ?? null) : null;
            $chicks = $breedingYear !== null && $breedingYear['hatched'] > 0
                ? (int) round($breedingYear['net'] * $batch->initial_count / $breedingYear['hatched'])
                : 0;
            if ($revenues !== 0 || $costs !== 0 || $chicks !== 0) {
                $batches[] = ['label' => $batch->code, 'active' => $batch->isActive(), 'revenues' => $revenues, 'costs' => $costs, 'chicks' => $chicks, 'margin' => $revenues - $costs - $chicks];
            }
        }

        $breeding = [];
        foreach ($this->species->all() as $species) {
            $row = $chickCosts[$species->id][$year] ?? null;
            if ($row !== null) {
                $breeding[] = ['species' => $species->name] + $row;
            }
        }

        $herds = [];
        foreach ($this->herds->all() as $herd) {
            $key = CostTargetType::Herd->value.':'.$herd->id;
            $revenues = $sum($key, $amounts['revenues']) + ($herdTotals[$herd->id]['revenues'] ?? 0);
            $costs = $sum($key, $amounts['expenses']) + $sum($key, $amounts['consumptions'])
                + ($herdTotals[$herd->id]['expenses'] ?? 0) + ($herdTotals[$herd->id]['consumptions'] ?? 0)
                + ($purchases[$herd->id] ?? 0);
            if ($revenues !== 0 || $costs !== 0) {
                $herds[] = ['label' => $herd->name, 'active' => true, 'revenues' => $revenues, 'costs' => $costs, 'margin' => $revenues - $costs];
            }
        }

        return ['batches' => $batches, 'herds' => $herds, 'breeding' => $breeding];
    }

    /**
     * Quantité d'intrant lisible (millièmes → « 12,5 »), pour les vues.
     */
    public static function quantity(int $milli): string
    {
        return Quantity::format($milli);
    }

    /**
     * Effectif, collecte et taux de chaque jour de la période.
     *
     * @param  array<string, int>  $collections
     * @param  array<string, int>  $removals
     * @return array<string, array{count: int, collected: ?int, rate: ?float}>
     */
    private function dailyRates(PoultryBatch $batch, array $collections, array $removals, CarbonImmutable $from, CarbonImmutable $to): array
    {
        ksort($removals);
        $removedBefore = 0;
        $pending = $removals;
        $days = [];

        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            $date = $day->toDateString();
            foreach ($pending as $removalDate => $quantity) {
                if ($removalDate >= $date) {
                    break;
                }
                $removedBefore += $quantity;
                unset($pending[$removalDate]);
            }

            $count = $batch->initial_count - $removedBefore;
            $collected = $collections[$date] ?? null;
            $days[$date] = [
                'count' => $count,
                'collected' => $collected,
                'rate' => $collected === null || $day->lt($batch->start_date) ? null : $this->ratio($collected, $count),
            ];
        }

        return $days;
    }

    /**
     * @param  array<string, array{count: int, collected: ?int, rate: ?float}>  $daily
     */
    private function periodRate(array $daily, CarbonImmutable $from, CarbonImmutable $to): ?float
    {
        $collected = 0;
        $count = 0;
        foreach ($daily as $date => $day) {
            if ($day['rate'] !== null && $date >= $from->toDateString() && $date <= $to->toDateString()) {
                $collected += (int) $day['collected'];
                $count += $day['count'];
            }
        }

        return $this->ratio($collected, $count);
    }

    /**
     * @return array{due: int, collected: int, expenses: int, margin: int}
     */
    private function financeTotals(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $due = $this->kpis->revenueDue($from, $to);
        $expenses = $this->kpis->expenses($from, $to);

        return [
            'due' => $due,
            'collected' => $this->kpis->revenueCollected($from, $to),
            'expenses' => $expenses,
            'margin' => $due - $expenses,
        ];
    }

    /**
     * Pourcentage arrondi à 0,1 ; null si le dénominateur est nul.
     */
    private function ratio(int $part, int $whole): ?float
    {
        return $whole > 0 ? round($part / $whole * 100, 1) : null;
    }
}
