<div>
    <header class="border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <div class="mx-auto max-w-7xl px-4 pt-5 sm:px-6 lg:px-8">
            <p class="text-xs font-semibold uppercase tracking-wider text-gold-600 dark:text-gold-400">Aviculture</p>
            <div class="mt-1 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold tracking-tight">Incubation</h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Mise en couveuse → mirage (facultatif) → éclosion : le lot est créé automatiquement.</p>
                </div>
                @can('create', \App\Models\Incubation::class)
                    <x-primary-button type="button" wire:click="create">Mettre en couveuse</x-primary-button>
                @endcan
            </div>

            <nav class="-mb-px mt-4 flex gap-5 overflow-x-auto text-sm" aria-label="Filtrer">
                @foreach (['en-cours' => 'En cours', 'terminees' => 'Terminées', 'toutes' => 'Toutes'] as $value => $label)
                    <button type="button" wire:click="$set('filter', '{{ $value }}')"
                        @class([
                            'whitespace-nowrap border-b-2 pb-3 font-medium transition',
                            'border-gold-500 text-gray-900 dark:text-white' => $filter === $value,
                            'border-transparent text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white' => $filter !== $value,
                        ])>{{ $label }}</button>
                @endforeach
            </nav>
        </div>
    </header>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        {{-- Occupation des couveuses --}}
        @if ($this->incubators->isNotEmpty())
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                @foreach ($this->incubators as $incubator)
                    @php($used = $this->occupied[$incubator->id] ?? 0)
                    <div wire:key="incubator-{{ $incubator->id }}" class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                        <p class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $incubator->name }}</p>
                        <p class="mt-1 text-lg font-semibold tabular-nums">{{ number_format($used, 0, ',', ' ') }} <span class="text-sm font-normal text-gray-500 dark:text-gray-400">/ {{ number_format($incubator->capacity_eggs, 0, ',', ' ') }}</span></p>
                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                            <div class="h-full rounded-full bg-gold-500" style="width: {{ $incubator->capacity_eggs > 0 ? min(100, round($used / $incubator->capacity_eggs * 100)) : 0 }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($this->incubations as $incubation)
                @php($days = $incubation->daysUntilHatch())
                <a href="{{ route('incubation.show', $incubation) }}" wire:navigate wire:key="incubation-{{ $incubation->id }}"
                   class="block rounded-xl border border-gray-200 bg-white p-4 transition hover:border-gold-500 dark:border-gray-800 dark:bg-gray-900 dark:hover:border-gold-500">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold">{{ $incubation->species->name }}</p>
                            <p class="mt-0.5 truncate text-sm text-gray-500 dark:text-gray-400">{{ $incubation->incubator->name }} · mis le {{ $incubation->set_date->format('d/m/Y') }}</p>
                        </div>
                        <x-badge :color="$incubation->isRunning() ? 'success' : 'muted'">{{ $incubation->status->label() }}</x-badge>
                    </div>
                    <div class="mt-4 flex items-end justify-between gap-3">
                        <div>
                            <p class="text-2xl font-semibold tabular-nums">{{ number_format($incubation->eggs_set, 0, ',', ' ') }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">œufs mis{{ $incubation->fertile_count !== null ? ' · '.number_format($incubation->fertile_count, 0, ',', ' ').' fertiles' : '' }}</p>
                        </div>
                        <div class="text-right text-xs">
                            @if ($incubation->isRunning())
                                <p class="text-gray-500 dark:text-gray-400">Éclosion prévue le {{ $incubation->expected_hatch_date->format('d/m/Y') }}</p>
                                <p @class([
                                    'mt-0.5 font-semibold',
                                    'text-accent-600 dark:text-accent-400' => $days < 0,
                                    'text-gold-600 dark:text-gold-400' => $days >= 0 && $days <= 2,
                                    'text-gray-700 dark:text-gray-300' => $days > 2,
                                ])>
                                    {{ $days < 0 ? 'En retard de '.abs($days).' j' : ($days === 0 ? "Aujourd'hui" : 'Dans '.$days.' j') }}
                                </p>
                            @elseif ($incubation->batch)
                                <p class="text-gray-500 dark:text-gray-400">{{ number_format((int) $incubation->hatched_count, 0, ',', ' ') }} éclos · lot</p>
                                <p class="mt-0.5 font-mono font-semibold">{{ $incubation->batch->code }}</p>
                            @else
                                <p class="text-gray-500 dark:text-gray-400">{{ $incubation->failure_reason }}</p>
                            @endif
                        </div>
                    </div>
                </a>
            @empty
                <p class="col-span-full rounded-xl border border-dashed border-gray-300 px-4 py-10 text-center text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">
                    Aucune incubation pour ce filtre.
                </p>
            @endforelse
        </div>
    </div>

    @can('create', \App\Models\Incubation::class)
        <x-slide-over wire:model="showForm" title="Mettre en couveuse">
            <form wire:submit="save" class="space-y-5">
                <div>
                    <x-input-label for="species_id" value="Espèce" />
                    <x-select-input wire:model="form.species_id" id="species_id" class="mt-1 block w-full" required>
                        <option value="">Choisir…</option>
                        @foreach ($this->speciesOptions as $species)
                            <option value="{{ $species->id }}">{{ $species->name }} — {{ number_format($this->eggStock[$species->id] ?? 0, 0, ',', ' ') }} œufs en stock, {{ $species->incubation_days }} j</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('form.species_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="incubator_id" value="Couveuse" />
                    <x-select-input wire:model="form.incubator_id" id="incubator_id" class="mt-1 block w-full" required>
                        <option value="">Choisir…</option>
                        @foreach ($this->incubators as $incubator)
                            <option value="{{ $incubator->id }}">{{ $incubator->name }} — {{ number_format(max(0, $incubator->capacity_eggs - ($this->occupied[$incubator->id] ?? 0)), 0, ',', ' ') }} places libres</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('form.incubator_id')" class="mt-2" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="set_date" value="Date" />
                        <x-text-input wire:model="form.set_date" id="set_date" type="date" max="{{ today()->toDateString() }}" class="mt-1 block w-full" required />
                        <x-input-error :messages="$errors->get('form.set_date')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="eggs_set" value="Nombre d'œufs" />
                        <x-text-input wire:model="form.eggs_set" id="eggs_set" type="number" inputmode="numeric" min="1" step="1" class="mt-1 block w-full text-lg" required />
                    </div>
                </div>
                <x-input-error :messages="$errors->get('form.eggs_set')" class="-mt-3" />

                <div>
                    <x-input-label for="notes" value="Note (facultatif)" />
                    <textarea wire:model="form.notes" id="notes" rows="2" maxlength="1000" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-gold-500 focus:ring-gold-500 dark:border-gray-700 dark:bg-gray-900"></textarea>
                    <x-input-error :messages="$errors->get('form.notes')" class="mt-2" />
                </div>

                <p class="text-xs text-gray-500 dark:text-gray-400">Les œufs sont retirés du stock vrac de l'espèce ; la date d'éclosion prévue découle de la durée d'incubation de l'espèce.</p>

                <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                    <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                    <x-primary-button>Mettre en couveuse</x-primary-button>
                </div>
            </form>
        </x-slide-over>
    @endcan
</div>
