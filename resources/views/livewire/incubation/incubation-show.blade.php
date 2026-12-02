@php($incubation = $this->incubation)
@php($days = $incubation->daysUntilHatch())
<div>
    <header class="border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
            <a href="{{ route('incubation.index') }}" wire:navigate class="text-xs font-semibold uppercase tracking-wider text-gold-600 hover:underline dark:text-gold-400">← Incubation</a>
            <div class="mt-1 flex flex-wrap items-center gap-3">
                <h1 class="text-xl font-semibold tracking-tight">{{ $incubation->species->name }} · {{ $incubation->incubator->name }}</h1>
                <x-badge :color="$incubation->isRunning() ? 'success' : 'muted'">{{ $incubation->status->label() }}</x-badge>
            </div>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Mis en couveuse le {{ $incubation->set_date->format('d/m/Y') }}
                @if ($incubation->creator) par {{ $incubation->creator->name }} @endif
                · éclosion prévue le {{ $incubation->expected_hatch_date->format('d/m/Y') }}
                @if ($incubation->isRunning())
                    <span @class([
                        'font-semibold',
                        'text-accent-600 dark:text-accent-400' => $days < 0,
                        'text-gold-600 dark:text-gold-400' => $days >= 0 && $days <= 2,
                    ])>({{ $days < 0 ? 'en retard de '.abs($days).' j' : ($days === 0 ? "aujourd'hui" : 'dans '.$days.' j') }})</span>
                @endif
            </p>
        </div>
    </header>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        {{-- Chiffres clés --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ([
                ['Œufs mis', number_format($incubation->eggs_set, 0, ',', ' ')],
                ['Fertiles', $incubation->fertile_count !== null ? number_format($incubation->fertile_count, 0, ',', ' ').' ('.number_format((float) $incubation->fertilityRate(), 1, ',', ' ').' %)' : '—'],
                ['Éclos', $incubation->hatched_count !== null ? number_format($incubation->hatched_count, 0, ',', ' ').' ('.number_format((float) $incubation->hatchRate(), 1, ',', ' ').' %)' : '—'],
                ['Lot créé', $incubation->batch?->code ?? '—'],
            ] as [$label, $value])
                <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $label }}</p>
                    <p class="mt-1 text-xl font-semibold tabular-nums">{{ $value }}</p>
                </div>
            @endforeach
        </div>

        {{-- Saisie terrain : gros boutons --}}
        @if ($incubation->isRunning())
            @can('record', $incubation)
                <div class="grid grid-cols-2 gap-3">
                    @if ($incubation->status === \App\Enums\IncubationStatus::Incubating)
                        <button type="button" wire:click="open('candling')" class="h-14 rounded-xl border border-forest-900 text-base font-semibold text-forest-900 transition hover:bg-forest-50 dark:border-gold-500 dark:text-gold-400 dark:hover:bg-gray-800">Mirage</button>
                    @endif
                    <button type="button" wire:click="open('hatch')" class="h-14 rounded-xl bg-forest-900 text-base font-semibold text-white shadow-sm transition hover:bg-forest-800 dark:bg-gold-500 dark:text-forest-950 dark:hover:bg-gold-400">Éclosion</button>
                </div>
            @endcan
        @endif

        {{-- Étapes --}}
        <section>
            <h2 class="mb-2 text-sm font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Étapes</h2>
            <ul class="divide-y divide-gray-200 overflow-hidden rounded-xl border border-gray-200 bg-white dark:divide-gray-800 dark:border-gray-800 dark:bg-gray-900">
                <li class="px-4 py-3">
                    <p class="font-medium">Mise en couveuse · {{ number_format($incubation->eggs_set, 0, ',', ' ') }} œufs</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $incubation->set_date->format('d/m/Y') }}@if ($incubation->notes) · {{ $incubation->notes }}@endif</p>
                </li>
                @if ($incubation->candling_date)
                    <li class="flex flex-wrap items-center gap-3 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">Mirage · {{ number_format((int) $incubation->fertile_count, 0, ',', ' ') }} fertiles</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $incubation->candling_date->format('d/m/Y') }}@if ($incubation->candler) · {{ $incubation->candler->name }}@endif</p>
                        </div>
                        @if ($incubation->status === \App\Enums\IncubationStatus::Candled)
                            @can('updateCandling', $incubation)
                                <x-secondary-button wire:click="open('candling', true)">Corriger</x-secondary-button>
                            @endcan
                        @endif
                    </li>
                @endif
                @if ($incubation->hatch_date)
                    <li class="flex flex-wrap items-center gap-3 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">
                                Éclosion · {{ number_format((int) $incubation->hatched_count, 0, ',', ' ') }} poussin(s)
                                @if ($incubation->batch)
                                    · @can('view', $incubation->batch)<a href="{{ route('poultry.batches.show', $incubation->batch) }}" wire:navigate class="font-mono text-gold-600 hover:underline dark:text-gold-400">{{ $incubation->batch->code }}</a>@else<span class="font-mono">{{ $incubation->batch->code }}</span>@endcan
                                @endif
                            </p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $incubation->hatch_date->format('d/m/Y') }}@if ($incubation->hatcher) · {{ $incubation->hatcher->name }}@endif</p>
                        </div>
                        @if ($incubation->batch?->isActive())
                            @can('updateHatch', $incubation)
                                <x-secondary-button wire:click="open('hatch_fix')">Corriger</x-secondary-button>
                            @endcan
                        @endif
                    </li>
                @endif
                @if ($incubation->status === \App\Enums\IncubationStatus::Failed)
                    <li class="px-4 py-3">
                        <p class="font-medium text-accent-700 dark:text-accent-400">Échec · {{ $incubation->failure_reason }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $incubation->failed_at?->format('d/m/Y') }}</p>
                    </li>
                @endif
            </ul>
        </section>

        @if ($incubation->isRunning())
            @can('record', $incubation)
                <div class="text-right">
                    <button type="button" wire:click="open('fail')" class="text-sm font-medium text-accent-600 hover:underline dark:text-accent-400">Déclarer un échec (couvée perdue)</button>
                </div>
            @endcan
        @endif
    </div>

    @canany(['record', 'updateCandling', 'updateHatch'], $incubation)
        <x-slide-over wire:model="showForm" :title="match ($stepKind) {
            'candling' => $correcting ? 'Corriger le mirage' : 'Mirage',
            'hatch' => 'Éclosion',
            'hatch_fix' => 'Corriger le nombre d\'éclos',
            default => 'Déclarer un échec',
        }">
            <form wire:submit="save" class="space-y-5">
                @if ($stepKind === 'fail')
                    <p class="text-sm text-gray-600 dark:text-gray-300">L'incubation sera close sans lot. Les œufs, déjà sortis du stock à la mise en couveuse, ne reviennent pas en stock.</p>
                    <div>
                        <x-input-label for="reason" value="Motif" />
                        <x-text-input wire:model="step.reason" id="reason" class="mt-1 block w-full" maxlength="255" required placeholder="Coupure de courant, panne de la couveuse…" />
                        <x-input-error :messages="$errors->get('step.reason')" class="mt-2" />
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-4">
                        @if ($stepKind !== 'hatch_fix')
                            <div>
                                <x-input-label for="step_date" value="Date" />
                                <x-text-input wire:model="step.date" id="step_date" type="date" min="{{ $incubation->set_date->toDateString() }}" max="{{ today()->toDateString() }}" class="mt-1 block w-full" required />
                                <x-input-error :messages="$errors->get('step.date')" class="mt-2" />
                            </div>
                        @endif
                        <div>
                            <x-input-label for="step_count" :value="$stepKind === 'candling' ? 'Œufs fertiles' : 'Poussins éclos'" />
                            <x-text-input wire:model="step.count" id="step_count" type="number" inputmode="numeric" min="0" step="1" class="mt-1 block w-full text-lg" required />
                        </div>
                    </div>
                    <x-input-error :messages="$errors->get('step.count')" class="-mt-3" />

                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        @if ($stepKind === 'candling')
                            Au plus {{ number_format($incubation->eggs_set, 0, ',', ' ') }} (œufs mis).
                        @else
                            Au plus {{ number_format($incubation->hatchableCount(), 0, ',', ' ') }} ({{ $incubation->fertile_count !== null ? 'œufs fertiles' : 'œufs mis, pas de mirage' }}).
                            @if ($stepKind === 'hatch_fix')
                                L'effectif initial du lot {{ $incubation->batch?->code }} sera aligné.
                            @endif
                        @endif
                    </p>

                    @if ($stepKind === 'hatch')
                        <div>
                            <x-input-label for="building_id" value="Bâtiment du nouveau lot" />
                            <x-select-input wire:model="step.building_id" id="building_id" class="mt-1 block w-full" required>
                                @foreach ($this->buildings as $building)
                                    <option value="{{ $building->id }}">{{ $building->name }}</option>
                                @endforeach
                            </x-select-input>
                            <x-input-error :messages="$errors->get('step.building_id')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="purpose" value="Destination du lot" />
                            <x-select-input wire:model="step.purpose" id="purpose" class="mt-1 block w-full">
                                @foreach (\App\Enums\BatchPurpose::cases() as $purpose)
                                    <option value="{{ $purpose->value }}">{{ $purpose->label() }}</option>
                                @endforeach
                            </x-select-input>
                            <x-input-error :messages="$errors->get('step.purpose')" class="mt-2" />
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Un lot est créé avec les poussins éclos (date de début = date d'éclosion). Zéro éclos : l'incubation passe en échec.</p>
                    @endif
                @endif

                <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                    <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                    <x-primary-button>Enregistrer</x-primary-button>
                </div>
            </form>
        </x-slide-over>
    @endcanany
</div>
