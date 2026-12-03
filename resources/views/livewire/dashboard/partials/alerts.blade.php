{{--
    Alertes (sans montant) : intrants sous le seuil, éclosions imminentes, chutes de ponte.
    Variables : $lowInventory, $hatches, $layingDrops.
--}}
@php($empty = $lowInventory === [] && $hatches === [] && $layingDrops === [])
<section>
    <h2 class="mb-2 text-sm font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Alertes</h2>
    @if ($empty)
        <p class="rounded-xl border border-gray-200 bg-white px-4 py-4 text-sm text-gray-500 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-400">Aucune alerte.</p>
    @else
        <ul class="divide-y divide-gray-200 overflow-hidden rounded-xl border border-accent-200 bg-white dark:divide-gray-800 dark:border-accent-900/60 dark:bg-gray-900">
            @foreach ($layingDrops as $drop)
                <li class="flex items-start gap-3 px-4 py-3">
                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-accent-500"></span>
                    <a href="{{ route('poultry.batches.show', $drop['batch']->id) }}" wire:navigate class="text-sm hover:underline">
                        <strong>Chute de ponte · {{ $drop['batch']->code }}</strong> :
                        {{ number_format($drop['rate'], 1, ',', ' ') }} % le {{ \Carbon\CarbonImmutable::parse($drop['date'])->format('d/m') }},
                        contre {{ number_format($drop['average'], 1, ',', ' ') }} % en moyenne sur 7 jours (− {{ number_format($drop['drop'], 1, ',', ' ') }} %).
                    </a>
                </li>
            @endforeach
            @foreach ($hatches as $incubation)
                <li class="flex items-start gap-3 px-4 py-3">
                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-gold-500"></span>
                    <a href="{{ route('incubation.show', $incubation->id) }}" wire:navigate class="text-sm hover:underline">
                        <strong>Éclosion {{ $incubation->daysUntilHatch() < 0 ? 'en retard' : 'prévue' }}</strong> :
                        {{ $incubation->species->name }}, {{ $incubation->incubator->name }}, le {{ $incubation->expected_hatch_date->format('d/m') }}
                        @if ($incubation->daysUntilHatch() === 0) (aujourd'hui) @elseif ($incubation->daysUntilHatch() > 0) (dans {{ $incubation->daysUntilHatch() }} j) @endif
                    </a>
                </li>
            @endforeach
            @foreach ($lowInventory as $row)
                <li class="flex items-start gap-3 px-4 py-3">
                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-accent-500"></span>
                    <a href="{{ route('inventory.index') }}" wire:navigate class="text-sm hover:underline">
                        <strong>Stock bas · {{ $row['item']->name }}</strong> :
                        {{ \App\Services\KpiService::quantity($row['stock']) }} {{ $row['item']->unit }}
                        (seuil {{ \App\Services\KpiService::quantity((int) $row['item']->thresholdMilli()) }})
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</section>
