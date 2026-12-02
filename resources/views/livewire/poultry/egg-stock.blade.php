<div>
    <x-poultry.eggs-header active="stock" title="Stock d'œufs en vrac" subtitle="Stock par espèce = somme des mouvements (collectes, casse, couveuse, conditionnement, ajustements).">
        @canany(['recordLoss', 'adjust'], \App\Models\EggStockMovement::class)
            <x-slot:actions>
                @can('recordLoss', \App\Models\EggStockMovement::class)
                    <x-secondary-button wire:click="newEntry('loss')">Casse / autoconsommation</x-secondary-button>
                @endcan
                @can('adjust', \App\Models\EggStockMovement::class)
                    <x-secondary-button wire:click="newEntry('adjustment')">Ajustement</x-secondary-button>
                @endcan
            </x-slot:actions>
        @endcanany
    </x-poultry.eggs-header>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        {{-- Niveaux de stock --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @forelse ($this->speciesList as $species)
                <button type="button" wire:key="stock-{{ $species->id }}" wire:click="$set('speciesFilter', {{ $speciesFilter === $species->id ? 0 : $species->id }})"
                    @class([
                        'rounded-xl border bg-white p-4 text-left transition dark:bg-gray-900',
                        'border-gold-500' => $speciesFilter === $species->id,
                        'border-gray-200 hover:border-gold-500 dark:border-gray-800' => $speciesFilter !== $species->id,
                    ])>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $species->name }}</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums">{{ number_format($this->stockBySpecies[$species->id] ?? 0, 0, ',', ' ') }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">œufs en vrac</p>
                </button>
            @empty
                <p class="col-span-full text-sm text-gray-500 dark:text-gray-400">Aucune volaille paramétrée.</p>
            @endforelse
        </div>

        {{-- Historique --}}
        <section>
            <div class="mb-2 flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Derniers mouvements</h2>
                @if ($speciesFilter)
                    <button type="button" wire:click="$set('speciesFilter', 0)" class="text-xs font-medium text-gold-600 hover:underline dark:text-gold-400">Toutes les espèces</button>
                @endif
            </div>
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
                <ul class="divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse ($this->movements as $movement)
                        <li wire:key="movement-{{ $movement->id }}" class="flex items-center gap-4 px-4 py-3">
                            <div class="min-w-0 flex-1">
                                <p class="font-medium">{{ $movement->type->label() }} · {{ $movement->species->name }}</p>
                                <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                                    {{ $movement->date->format('d/m/Y') }}
                                    @if ($movement->creator) · {{ $movement->creator->name }} @endif
                                    @if ($movement->reason) · {{ $movement->reason }} @endif
                                </p>
                            </div>
                            <p @class(['font-semibold tabular-nums', 'text-forest-700 dark:text-forest-300' => $movement->quantity > 0])>
                                {{ $movement->quantity > 0 ? '+' : '−' }}{{ number_format(abs($movement->quantity), 0, ',', ' ') }}
                            </p>
                        </li>
                    @empty
                        <li class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">Aucun mouvement.</li>
                    @endforelse
                </ul>
            </div>
        </section>
    </div>

    @canany(['recordLoss', 'adjust'], \App\Models\EggStockMovement::class)
        <x-slide-over wire:model="showForm" :title="$entryKind === 'adjustment' ? 'Ajustement d\'inventaire' : 'Casse / autoconsommation'">
            <form wire:submit="save" class="space-y-5">
                <div>
                    <x-input-label for="species_id" value="Espèce" />
                    <x-select-input wire:model="form.species_id" id="species_id" class="mt-1 block w-full" required>
                        @foreach ($this->speciesList as $species)
                            <option value="{{ $species->id }}">{{ $species->name }} ({{ number_format($this->stockBySpecies[$species->id] ?? 0, 0, ',', ' ') }} en stock)</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('form.species_id')" class="mt-2" />
                </div>

                @if ($entryKind === 'adjustment')
                    <div>
                        <x-input-label for="direction" value="Sens" />
                        <x-select-input wire:model="form.direction" id="direction" class="mt-1 block w-full">
                            <option value="in">Entrée (+) : œufs trouvés en plus</option>
                            <option value="out">Sortie (−) : œufs manquants</option>
                        </x-select-input>
                        <x-input-error :messages="$errors->get('form.direction')" class="mt-2" />
                    </div>
                @else
                    <div>
                        <x-input-label for="type" value="Type de sortie" />
                        <x-select-input wire:model="form.type" id="type" class="mt-1 block w-full">
                            @foreach ([\App\Enums\EggMovementType::Breakage, \App\Enums\EggMovementType::SelfConsumption] as $type)
                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                            @endforeach
                        </x-select-input>
                        <x-input-error :messages="$errors->get('form.type')" class="mt-2" />
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="date" value="Date" />
                        <x-text-input wire:model="form.date" id="date" type="date" max="{{ today()->toDateString() }}" class="mt-1 block w-full" required />
                        <x-input-error :messages="$errors->get('form.date')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="quantity" value="Nombre d'œufs" />
                        <x-text-input wire:model="form.quantity" id="quantity" type="number" inputmode="numeric" min="1" step="1" class="mt-1 block w-full text-lg" required />
                    </div>
                </div>
                <x-input-error :messages="$errors->get('form.quantity')" class="-mt-3" />

                <div>
                    <x-input-label for="reason" :value="$entryKind === 'adjustment' ? 'Motif (obligatoire)' : 'Motif (facultatif)'" />
                    <x-text-input wire:model="form.reason" id="reason" class="mt-1 block w-full" maxlength="255" :required="$entryKind === 'adjustment'" placeholder="{{ $entryKind === 'adjustment' ? 'Écart constaté à l\'inventaire…' : 'Chute d\'un plateau, repas du personnel…' }}" />
                    <x-input-error :messages="$errors->get('form.reason')" class="mt-2" />
                </div>

                <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                    <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                    <x-primary-button>Enregistrer</x-primary-button>
                </div>
            </form>
        </x-slide-over>
    @endcanany
</div>
