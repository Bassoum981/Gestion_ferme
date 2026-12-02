<x-settings.layout title="Bâtiments" description="Poulaillers, bergeries, étables et parcs qui accueillent lots et cheptels.">
    <x-slot name="actions">
        <x-primary-button type="button" wire:click="create">Ajouter un bâtiment</x-primary-button>
    </x-slot>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <ul class="divide-y divide-gray-200 dark:divide-gray-800">
            @forelse ($this->buildings as $building)
                <li wire:key="building-{{ $building->id }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="font-medium">{{ $building->name }}</span>
                            <x-badge>{{ $building->type->label() }}</x-badge>
                        </div>
                        <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                            Capacité : {{ $building->capacity ? number_format($building->capacity, 0, ',', ' ') : 'non renseignée' }}
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <x-secondary-button wire:click="edit({{ $building->id }})">Modifier</x-secondary-button>
                        <x-secondary-button
                            wire:click="archive({{ $building->id }})"
                            wire:confirm="Archiver le bâtiment « {{ $building->name }} » ?"
                        >Archiver</x-secondary-button>
                    </div>
                </li>
            @empty
                <li class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                    Aucun bâtiment pour l'instant.
                </li>
            @endforelse
        </ul>
    </div>

    <x-slide-over wire:model="showForm" :title="$editingId ? 'Modifier le bâtiment' : 'Nouveau bâtiment'">
        <form wire:submit="save" class="space-y-5">
            <div>
                <x-input-label for="name" value="Nom" />
                <x-text-input wire:model="form.name" id="name" class="mt-1 block w-full" required maxlength="100" />
                <x-input-error :messages="$errors->get('form.name')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="type" value="Type" />
                <x-select-input wire:model="form.type" id="type" class="mt-1 block w-full">
                    @foreach (\App\Enums\BuildingType::cases() as $type)
                        <option value="{{ $type->value }}">{{ $type->label() }}</option>
                    @endforeach
                </x-select-input>
                <x-input-error :messages="$errors->get('form.type')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="capacity" value="Capacité (nombre d'animaux, facultatif)" />
                <x-text-input wire:model="form.capacity" id="capacity" type="number" inputmode="numeric" min="1" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('form.capacity')" class="mt-2" />
            </div>

            <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                <x-primary-button>Enregistrer</x-primary-button>
            </div>
        </form>
    </x-slide-over>
</x-settings.layout>
