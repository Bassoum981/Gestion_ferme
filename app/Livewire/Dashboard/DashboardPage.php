<?php

namespace App\Livewire\Dashboard;

use App\Enums\Permission;
use App\Services\KpiService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Page d'accueil.
 *
 * - Admin (finance.view) : tableau de bord complet (KPI, graphiques, alertes, finances).
 * - Ouvrier, vendeur : raccourcis et alertes de leur périmètre, sans aucun montant. Les
 *   indicateurs financiers ne sont jamais calculés pour eux (rien dans la réponse Livewire).
 *
 * @property-read CarbonImmutable $monthStart
 * @property-read bool $isAdmin
 */
#[Layout('layouts.app')]
#[Title('Tableau de bord')]
class DashboardPage extends Component
{
    #[Url(as: 'mois')]
    public string $month = '';

    public function mount(): void
    {
        // Mois venu de l'URL : format AAAA-MM strict, jamais dans le futur, sinon le mois courant.
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month) !== 1 || $this->month > today()->format('Y-m')) {
            $this->month = today()->format('Y-m');
        }
    }

    #[Computed]
    public function monthStart(): CarbonImmutable
    {
        return (CarbonImmutable::createFromFormat('!Y-m', $this->month) ?: CarbonImmutable::today())->startOfMonth();
    }

    #[Computed]
    public function isAdmin(): bool
    {
        return auth()->user()?->can(Permission::FinanceView->value) ?? false;
    }

    public function previousMonth(): void
    {
        $this->authorize(Permission::FinanceView->value);
        $this->month = $this->monthStart->subMonth()->format('Y-m');
        unset($this->monthStart);
    }

    public function nextMonth(): void
    {
        $this->authorize(Permission::FinanceView->value);
        if ($this->monthStart->addMonth()->format('Y-m') <= today()->format('Y-m')) {
            $this->month = $this->monthStart->addMonth()->format('Y-m');
            unset($this->monthStart);
        }
    }

    public function render(KpiService $kpis): View
    {
        $today = CarbonImmutable::today();

        if ($this->isAdmin) {
            return $this->adminView($kpis, $today);
        }

        $user = auth()->user();
        abort_if($user === null, 403);

        // Alertes non financières, chacune réservée au rôle qui peut agir.
        return view('livewire.dashboard.home', [
            'lowInventory' => $user->can(Permission::InventoryConsume->value) ? $kpis->lowInventory() : [],
            'hatches' => $user->can(Permission::IncubationRecord->value) ? $kpis->upcomingHatches($today) : [],
            'layingDrops' => $user->can(Permission::PoultryRecord->value) ? $kpis->layingDrops($today) : [],
            'eggStock' => $user->can(Permission::PoultryView->value) ? $kpis->eggStock() : [],
        ]);
    }

    private function adminView(KpiService $kpis, CarbonImmutable $today): View
    {
        $monthEnd = $this->monthStart->endOfMonth();
        $laying = $kpis->layingBatches($today);
        $finance = $kpis->finance($this->monthStart);

        return view('livewire.dashboard.admin', [
            'alerts' => $kpis->alerts($today),
            'laying' => $laying,
            'layingChart' => [
                'type' => 'line',
                'format' => 'percent',
                'min' => 0,
                'colors' => ['forest', 'gold', 'gray', 'accent'],
                'categories' => array_map(fn (string $date): string => CarbonImmutable::parse($date)->format('d/m'), array_keys($laying[0]['series'] ?? [])),
                'series' => array_map(fn (array $row): array => ['name' => $row['batch']->code, 'data' => array_values($row['series'])], $laying),
            ],
            'eggStock' => $kpis->eggStock(),
            'incubation' => $kpis->incubationRates($this->monthStart->startOfYear(), $monthEnd),
            'livestock' => $kpis->livestock($this->monthStart, $monthEnd),
            'finance' => $finance,
            'financeChart' => [
                'type' => 'bar',
                'format' => 'fcfa',
                'colors' => ['forest', 'gold', 'gray'],
                'categories' => array_map(fn (string $month): string => CarbonImmutable::createFromFormat('!Y-m', $month)?->translatedFormat('M y') ?? $month, array_keys($finance['monthly'])),
                'series' => [
                    ['name' => 'Recettes', 'data' => array_column($finance['monthly'], 'due')],
                    ['name' => 'Encaissé', 'data' => array_column($finance['monthly'], 'collected')],
                    ['name' => 'Dépenses', 'data' => array_column($finance['monthly'], 'expenses')],
                ],
            ],
            'margins' => $kpis->margins($this->monthStart->year),
        ]);
    }
}
