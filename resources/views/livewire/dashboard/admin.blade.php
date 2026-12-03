{{-- Tableau de bord de l'admin : alertes, aviculture, incubation, ruminants, finances, marges. --}}
@php
    $fcfa = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
    $pct = fn ($n) => $n === null ? '—' : number_format($n, 1, ',', ' ').' %';
    $card = 'rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900';
    $h2 = 'mb-2 text-sm font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400';
    $monthLabel = $this->monthStart->translatedFormat('F Y');
    $isCurrentMonth = $this->monthStart->format('Y-m') === today()->format('Y-m');
@endphp
<div>
    <header class="border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <div class="mx-auto flex max-w-7xl flex-wrap items-end justify-between gap-3 px-4 py-5 sm:px-6 lg:px-8">
            <div>
                <h1 class="text-xl font-semibold tracking-tight">Tableau de bord</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Aviculture et alertes au {{ today()->format('d/m/Y') }} · finances et ruminants sur le mois choisi</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" wire:click="previousMonth" class="rounded-lg px-3 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800" aria-label="Mois précédent">←</button>
                <span class="min-w-32 text-center text-sm font-semibold capitalize">{{ $monthLabel }}</span>
                <button type="button" wire:click="nextMonth" @disabled($isCurrentMonth) class="rounded-lg px-3 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100 disabled:opacity-30 dark:text-gray-300 dark:hover:bg-gray-800" aria-label="Mois suivant">→</button>
                <a href="{{ route('exports.index') }}" wire:navigate class="ml-2 inline-flex items-center rounded-lg border border-gray-300 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">Exports CSV</a>
            </div>
        </div>
    </header>

    <div class="mx-auto max-w-7xl space-y-8 px-4 py-6 sm:px-6 lg:px-8">
        @include('livewire.dashboard.partials.alerts', ['lowInventory' => $alerts['inventory'], 'hatches' => $alerts['hatches'], 'layingDrops' => $alerts['laying']])

        {{-- Finances --}}
        <section>
            <h2 class="{{ $h2 }}">Finances</h2>
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                @foreach ([['Recettes', 'due'], ['Encaissé', 'collected'], ['Dépenses', 'expenses'], ['Marge', 'margin']] as [$label, $key])
                    <div class="{{ $card }}">
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $label }} · <span class="capitalize">{{ $monthLabel }}</span></p>
                        <p @class(['mt-1 text-xl font-semibold tabular-nums', 'text-accent-600 dark:text-accent-400' => $key === 'margin' && $finance['month'][$key] < 0])>{{ $fcfa($finance['month'][$key]) }}</p>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Année {{ $this->monthStart->year }} : <span class="tabular-nums">{{ $fcfa($finance['year'][$key]) }}</span></p>
                    </div>
                @endforeach
            </div>

            <div class="mt-3 grid gap-3 lg:grid-cols-3">
                <div class="{{ $card }} lg:col-span-2">
                    <p class="text-sm font-medium">12 derniers mois</p>
                    <x-chart :config="$financeChart" wire:key="finance-chart-{{ $this->month }}" />
                </div>
                <div class="{{ $card }} space-y-4">
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Créances clients</p>
                        <a href="{{ route('revenues.index', ['filtre' => 'non-soldees']) }}" wire:navigate @class(['mt-1 block text-xl font-semibold tabular-nums hover:underline', 'text-accent-600 dark:text-accent-400' => $finance['receivable'] > 0])>{{ $fcfa($finance['receivable']) }}</a>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Meilleurs clients {{ $this->monthStart->year }}</p>
                        <ol class="mt-2 space-y-1 text-sm">
                            @forelse ($finance['top_customers'] as $row)
                                <li class="flex justify-between gap-3"><span class="truncate">{{ $row['customer'] }}</span><span class="tabular-nums">{{ $fcfa($row['amount']) }}</span></li>
                            @empty
                                <li class="text-gray-500 dark:text-gray-400">Aucune recette avec client.</li>
                            @endforelse
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        {{-- Aviculture --}}
        <section>
            <h2 class="{{ $h2 }}">Ponte</h2>
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-xs text-gray-500 dark:text-gray-400">
                        <tr class="border-b border-gray-200 dark:border-gray-800">
                            <th class="px-4 py-2 font-medium">Lot</th>
                            <th class="px-4 py-2 text-right font-medium">Effectif</th>
                            <th class="px-4 py-2 text-right font-medium">Ponte jour</th>
                            <th class="px-4 py-2 text-right font-medium">7 j</th>
                            <th class="px-4 py-2 text-right font-medium">30 j</th>
                            <th class="px-4 py-2 text-right font-medium">Mortalité cumulée</th>
                            <th class="px-4 py-2 text-right font-medium">Morts 30 j</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($laying as $row)
                            <tr>
                                <td class="px-4 py-2"><a href="{{ route('poultry.batches.show', $row['batch']->id) }}" wire:navigate class="font-mono font-medium hover:underline">{{ $row['batch']->code }}</a> <span class="text-xs text-gray-500 dark:text-gray-400">{{ $row['batch']->species->name }}</span></td>
                                <td class="px-4 py-2 text-right tabular-nums">{{ number_format($row['count'], 0, ',', ' ') }}</td>
                                <td class="px-4 py-2 text-right tabular-nums">{{ $pct($row['rate_today']) }}</td>
                                <td class="px-4 py-2 text-right tabular-nums">{{ $pct($row['rate_7']) }}</td>
                                <td class="px-4 py-2 text-right tabular-nums">{{ $pct($row['rate_30']) }}</td>
                                <td class="px-4 py-2 text-right tabular-nums">{{ $pct($row['mortality_rate']) }}</td>
                                <td class="px-4 py-2 text-right tabular-nums">{{ number_format($row['mortality_30'], 0, ',', ' ') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-6 text-center text-gray-500 dark:text-gray-400">Aucun lot de ponte actif.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($laying !== [])
                <div class="{{ $card }} mt-3">
                    <p class="text-sm font-medium">Taux de ponte, 30 derniers jours</p>
                    <x-chart :config="$layingChart" wire:key="laying-chart" />
                </div>
            @endif
        </section>

        <div class="grid gap-8 lg:grid-cols-2">
            <section>
                <h2 class="{{ $h2 }}">Œufs en vrac</h2>
                <div class="grid grid-cols-2 gap-3">
                    @forelse ($eggStock as $row)
                        <div class="{{ $card }}">
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $row['species'] }}</p>
                            <p class="mt-1 text-xl font-semibold tabular-nums">{{ number_format($row['stock'], 0, ',', ' ') }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500 dark:text-gray-400">Aucune espèce de volaille.</p>
                    @endforelse
                </div>
            </section>

            <section>
                <h2 class="{{ $h2 }}">Incubation {{ $this->monthStart->year }}</h2>
                <div class="grid grid-cols-3 gap-3">
                    <div class="{{ $card }}"><p class="text-xs text-gray-500 dark:text-gray-400">Terminées</p><p class="mt-1 text-xl font-semibold tabular-nums">{{ $incubation['count'] }}</p></div>
                    <div class="{{ $card }}"><p class="text-xs text-gray-500 dark:text-gray-400">Fertilité</p><p class="mt-1 text-xl font-semibold tabular-nums">{{ $pct($incubation['fertility']) }}</p></div>
                    <div class="{{ $card }}"><p class="text-xs text-gray-500 dark:text-gray-400">Éclosion</p><p class="mt-1 text-xl font-semibold tabular-nums">{{ $pct($incubation['hatch']) }}</p></div>
                </div>
                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Fertilité = fertiles / mis (incubations mirées) ; éclosion = éclos / fertiles (ou / mis sans mirage). Les incubations en cours sont dans <a href="{{ route('incubation.index') }}" wire:navigate class="font-medium text-gold-600 hover:underline dark:text-gold-400">Incubation</a>.</p>
            </section>
        </div>

        {{-- Ruminants --}}
        <section>
            <h2 class="{{ $h2 }}">Ruminants</h2>
            <div class="grid gap-3 lg:grid-cols-3">
                <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white lg:col-span-2 dark:border-gray-800 dark:bg-gray-900">
                    <table class="min-w-full text-sm">
                        <thead class="text-left text-xs text-gray-500 dark:text-gray-400">
                            <tr class="border-b border-gray-200 dark:border-gray-800">
                                <th class="px-4 py-2 font-medium">Cheptel</th>
                                <th class="px-4 py-2 text-right font-medium">Femelles</th>
                                <th class="px-4 py-2 text-right font-medium">Mâles</th>
                                <th class="px-4 py-2 text-right font-medium">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($livestock['herds'] as $row)
                                <tr>
                                    <td class="px-4 py-2">{{ $row['herd'] }} <span class="text-xs text-gray-500 dark:text-gray-400">{{ $row['species'] }}</span></td>
                                    <td class="px-4 py-2 text-right tabular-nums">{{ $row['female'] }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums">{{ $row['male'] }}</td>
                                    <td class="px-4 py-2 text-right font-semibold tabular-nums">{{ $row['total'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500 dark:text-gray-400">Aucun animal présent.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="{{ $card }} space-y-2 text-sm">
                    @foreach ($livestock['species'] as $species => $count)
                        <p class="flex justify-between"><span>{{ $species }}</span><span class="font-semibold tabular-nums">{{ $count }}</span></p>
                    @endforeach
                    <p class="border-t border-gray-100 pt-2 text-xs uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:text-gray-400"><span class="capitalize">{{ $monthLabel }}</span></p>
                    <p class="flex justify-between"><span>Naissances</span><span class="tabular-nums">{{ $livestock['births'] }}</span></p>
                    @forelse ($livestock['exits'] as $label => $count)
                        <p class="flex justify-between"><span>{{ $label }}</span><span class="tabular-nums">{{ $count }}</span></p>
                    @empty
                        <p class="text-gray-500 dark:text-gray-400">Aucune sortie.</p>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- Marges --}}
        <section>
            <h2 class="{{ $h2 }}">Marge des lots de chair et de ponte (depuis le début)</h2>
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-xs text-gray-500 dark:text-gray-400">
                        <tr class="border-b border-gray-200 dark:border-gray-800">
                            <th class="px-4 py-2 font-medium">Lot</th>
                            <th class="px-4 py-2 text-right font-medium">Recettes</th>
                            <th class="px-4 py-2 text-right font-medium">Coûts</th>
                            <th class="px-4 py-2 text-right font-medium">Poussins</th>
                            <th class="px-4 py-2 text-right font-medium">Marge</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($margins['batches'] as $row)
                            <tr>
                                <td @class(['px-4 py-2 font-mono', 'text-gray-400' => ! $row['active']])>{{ $row['label'] }}</td>
                                <td class="px-4 py-2 text-right tabular-nums">{{ $fcfa($row['revenues']) }}</td>
                                <td class="px-4 py-2 text-right tabular-nums">{{ $fcfa($row['costs']) }}</td>
                                <td class="px-4 py-2 text-right tabular-nums">{{ $row['chicks'] > 0 ? $fcfa($row['chicks']) : '—' }}</td>
                                <td @class(['px-4 py-2 text-right font-semibold tabular-nums', 'text-accent-600 dark:text-accent-400' => $row['margin'] < 0])>{{ $fcfa($row['margin']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500 dark:text-gray-400">Aucun montant imputé.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Coûts = dépenses et intrants consommés imputés. Poussins = effectif initial d'un lot issu d'éclosion × coût du poussin de son année (reproducteurs, ci-dessous).</p>
        </section>

        <div class="grid gap-8 lg:grid-cols-2">
            <section>
                <h2 class="{{ $h2 }}">Reproducteurs {{ $this->monthStart->year }} (centre de coût)</h2>
                <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
                    <table class="min-w-full text-sm">
                        <thead class="text-left text-xs text-gray-500 dark:text-gray-400">
                            <tr class="border-b border-gray-200 dark:border-gray-800">
                                <th class="px-4 py-2 font-medium">Espèce</th>
                                <th class="px-4 py-2 text-right font-medium">Coût net</th>
                                <th class="px-4 py-2 text-right font-medium">Éclos</th>
                                <th class="px-4 py-2 text-right font-medium">Coût / poussin</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($margins['breeding'] as $row)
                                <tr>
                                    <td class="px-4 py-2">{{ $row['species'] }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums" title="Coûts {{ $fcfa($row['costs']) }} − recettes {{ $fcfa($row['revenues']) }}">{{ $fcfa($row['net']) }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums">{{ number_format($row['hatched'], 0, ',', ' ') }}</td>
                                    <td class="px-4 py-2 text-right font-semibold tabular-nums">{{ $row['unit'] === null ? '—' : $fcfa($row['unit']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500 dark:text-gray-400">Aucun coût ni éclosion cette année.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Coût net = coûts imputés aux lots reproducteurs − leurs recettes (œufs vendus…). Coût / poussin = coût net ÷ poussins éclos de l'année.</p>
            </section>

            <section>
                <h2 class="{{ $h2 }}">Marge par cheptel (depuis le début)</h2>
                <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
                    <table class="min-w-full text-sm">
                        <thead class="text-left text-xs text-gray-500 dark:text-gray-400">
                            <tr class="border-b border-gray-200 dark:border-gray-800">
                                <th class="px-4 py-2 font-medium">Cheptel</th>
                                <th class="px-4 py-2 text-right font-medium">Recettes</th>
                                <th class="px-4 py-2 text-right font-medium">Coûts</th>
                                <th class="px-4 py-2 text-right font-medium">Marge</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($margins['herds'] as $row)
                                <tr>
                                    <td class="px-4 py-2">{{ $row['label'] }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums">{{ $fcfa($row['revenues']) }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums">{{ $fcfa($row['costs']) }}</td>
                                    <td @class(['px-4 py-2 text-right font-semibold tabular-nums', 'text-accent-600 dark:text-accent-400' => $row['margin'] < 0])>{{ $fcfa($row['margin']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500 dark:text-gray-400">Aucun montant imputé.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Coûts = dépenses et intrants imputés au cheptel et à ses animaux, et prix d'achat des animaux.</p>
            </section>
        </div>
    </div>
</div>
