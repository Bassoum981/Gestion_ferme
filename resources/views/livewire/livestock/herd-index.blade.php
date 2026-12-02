<div>
    <x-livestock.header active="herds" title="Cheptels" subtitle="Effectif présent = animaux ni vendus, ni morts, ni abattus.">
        @can('create', \App\Models\Herd::class)
            <x-slot:actions>
                <x-primary-button type="button" wire:click="create">Nouveau cheptel</x-primary-button>
            </x-slot:actions>
        @endcan
    </x-livestock.header>

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($this->herds as $herd)
                <div wire:key="herd-{{ $herd->id }}" class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('livestock.animals.index', ['cheptel' => $herd->id]) }}" wire:navigate class="font-semibold hover:text-gold-600 dark:hover:text-gold-400">{{ $herd->name }}</a>
                            <p class="mt-0.5 truncate text-sm text-gray-500 dark:text-gray-400">{{ $herd->species->name }} · {{ $herd->building->name }}</p>
                        </div>
                        <p class="text-2xl font-semibold tabular-nums">{{ number_format($herd->activeCount(), 0, ',', ' ') }}</p>
                    </div>
                    <div class="mt-3 flex items-center justify-between gap-3">
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ (int) $herd->active_females_count }} femelle(s) · {{ (int) $herd->active_males_count }} mâle(s)</p>
                        @can('update', $herd)
                            <div class="flex gap-2">
                                <x-secondary-button wire:click="edit({{ $herd->id }})">Modifier</x-secondary-button>
                                <x-secondary-button wire:click="archive({{ $herd->id }})" wire:confirm="Archiver le cheptel {{ $herd->name }} ?">Archiver</x-secondary-button>
                            </div>
                        @endcan
                    </div>
                </div>
            @empty
                <p class="col-span-full rounded-xl border border-dashed border-gray-300 px-4 py-10 text-center text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">
                    Aucun cheptel.
                </p>
            @endforelse
        </div>
    </div>

    @can('create', \App\Models\Herd::class)
        <x-slide-over wire:model="showForm" :title="$editingId ? 'Modifier le cheptel' : 'Nouveau cheptel'">
            <form wire:submit="save" class="space-y-5">
                <div>
                    <x-input-label for="name" value="Nom" />
                    <x-text-input wire:model="form.name" id="name" class="mt-1 block w-full" maxlength="100" required />
                    <x-input-error :messages="$errors->get('form.name')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="species_id" value="Espèce" />
                    <x-select-input wire:model="form.species_id" id="species_id" class="mt-1 block w-full" required>
                        <option value="">Choisir…</option>
                        @foreach ($this->speciesOptions as $species)
                            <option value="{{ $species->id }}">{{ $species->name }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('form.species_id')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="building_id" value="Bâtiment / parc" />
                    <x-select-input wire:model="form.building_id" id="building_id" class="mt-1 block w-full" required>
                        <option value="">Choisir…</option>
                        @foreach ($this->buildings as $building)
                            <option value="{{ $building->id }}">{{ $building->name }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('form.building_id')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="notes" value="Notes (facultatif)" />
                    <textarea wire:model="form.notes" id="notes" rows="2" maxlength="1000" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-gold-500 focus:ring-gold-500 dark:border-gray-700 dark:bg-gray-900"></textarea>
                    <x-input-error :messages="$errors->get('form.notes')" class="mt-2" />
                </div>
                <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                    <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                    <x-primary-button>Enregistrer</x-primary-button>
                </div>
            </form>
        </x-slide-over>
    @endcan
</div>
