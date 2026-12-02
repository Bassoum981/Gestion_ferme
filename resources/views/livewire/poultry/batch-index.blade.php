<div>
    <header class="border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <div class="mx-auto max-w-7xl px-4 pt-5 sm:px-6 lg:px-8">
            <p class="text-xs font-semibold uppercase tracking-wider text-gold-600 dark:text-gold-400">Aviculture</p>
            <div class="mt-1 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold tracking-tight">Lots de volailles</h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Effectif courant = effectif initial − mortalités − sorties.</p>
                </div>
                @can('create', \App\Models\PoultryBatch::class)
                    <x-primary-button type="button" wire:click="create">Nouveau lot</x-primary-button>
                @endcan
            </div>

            <nav class="-mb-px mt-4 flex gap-5 overflow-x-auto text-sm" aria-label="Filtrer par statut">
                @foreach (['active' => 'Actifs', 'culled' => 'Réformés', 'closed' => 'Clôturés', '' => 'Tous'] as $value => $label)
                    <button type="button" wire:click="$set('status', '{{ $value }}')"
                        @class([
                            'whitespace-nowrap border-b-2 pb-3 font-medium transition',
                            'border-gold-500 text-gray-900 dark:text-white' => $status === $value,
                            'border-transparent text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white' => $status !== $value,
                        ])>{{ $label }}</button>
                @endforeach
            </nav>
        </div>
    </header>

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($this->batches as $batch)
                <a href="{{ route('poultry.batches.show', $batch) }}" wire:navigate wire:key="batch-{{ $batch->id }}"
                   class="block rounded-xl border border-gray-200 bg-white p-4 transition hover:border-gold-500 dark:border-gray-800 dark:bg-gray-900 dark:hover:border-gold-500">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-mono text-sm font-semibold">{{ $batch->code }}</p>
                            <p class="mt-0.5 truncate text-sm text-gray-500 dark:text-gray-400">{{ $batch->species->name }} · {{ $batch->building->name }}</p>
                        </div>
                        <x-badge :color="$batch->isActive() ? 'success' : 'muted'">{{ $batch->status->label() }}</x-badge>
                    </div>
                    <div class="mt-4 flex items-end justify-between gap-3">
                        <div>
                            <p class="text-2xl font-semibold tabular-nums">{{ number_format($batch->currentCountFromSums(), 0, ',', ' ') }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">sur {{ number_format($batch->initial_count, 0, ',', ' ') }} au départ</p>
                        </div>
                        <p class="text-right text-xs text-gray-500 dark:text-gray-400">
                            {{ $batch->purpose->label() }}<br>
                            {{ $batch->ageInWeeks() }} sem. · depuis le {{ $batch->start_date->format('d/m/Y') }}
                        </p>
                    </div>
                </a>
            @empty
                <p class="col-span-full rounded-xl border border-dashed border-gray-300 px-4 py-10 text-center text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">
                    Aucun lot pour ce filtre.
                </p>
            @endforelse
        </div>
    </div>

    @can('create', \App\Models\PoultryBatch::class)
        <x-slide-over wire:model="showForm" title="Nouveau lot">
            <form wire:submit="save" class="space-y-5">
                <div>
                    <x-input-label for="species_id" value="Espèce" />
                    <x-select-input wire:model="form.species_id" id="species_id" class="mt-1 block w-full" required>
                        <option value="">Choisir…</option>
                        @foreach ($this->speciesOptions as $species)
                            <option value="{{ $species->id }}">{{ $species->name }} ({{ $species->code }})</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('form.species_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="building_id" value="Bâtiment" />
                    <x-select-input wire:model="form.building_id" id="building_id" class="mt-1 block w-full" required>
                        <option value="">Choisir…</option>
                        @foreach ($this->buildings as $building)
                            <option value="{{ $building->id }}">{{ $building->name }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('form.building_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="purpose" value="Destination" />
                    <x-select-input wire:model="form.purpose" id="purpose" class="mt-1 block w-full">
                        @foreach (\App\Enums\BatchPurpose::cases() as $purpose)
                            <option value="{{ $purpose->value }}">{{ $purpose->label() }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('form.purpose')" class="mt-2" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="start_date" value="Date de début" />
                        <x-text-input wire:model="form.start_date" id="start_date" type="date" max="{{ today()->toDateString() }}" class="mt-1 block w-full" required />
                        <x-input-error :messages="$errors->get('form.start_date')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="initial_count" value="Effectif initial" />
                        <x-text-input wire:model="form.initial_count" id="initial_count" type="number" inputmode="numeric" min="1" step="1" class="mt-1 block w-full" required />
                        <x-input-error :messages="$errors->get('form.initial_count')" class="mt-2" />
                    </div>
                </div>

                <p class="text-xs text-gray-500 dark:text-gray-400">Le code du lot (ex. CAI-{{ today()->year }}-001) est attribué automatiquement.</p>

                <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                    <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                    <x-primary-button>Créer le lot</x-primary-button>
                </div>
            </form>
        </x-slide-over>
    @endcan
</div>
