<x-settings.layout title="Conditionnements" description="Barquettes, boîtes et unités de vente. Le nombre d'unités sert aux conversions de stock.">
    <x-slot name="actions">
        <x-primary-button type="button" wire:click="create">Ajouter un conditionnement</x-primary-button>
    </x-slot>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <ul class="divide-y divide-gray-200 dark:divide-gray-800">
            @forelse ($this->packagings as $packaging)
                <li wire:key="packaging-{{ $packaging->id }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <span class="font-medium">{{ $packaging->name }}</span>
                        <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                            {{ $packaging->unit_quantity }} {{ $packaging->unit_quantity > 1 ? 'unités' : 'unité' }} par conditionnement
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <x-secondary-button wire:click="edit({{ $packaging->id }})">Modifier</x-secondary-button>
                        <x-secondary-button
                            wire:click="archive({{ $packaging->id }})"
                            wire:confirm="Archiver le conditionnement « {{ $packaging->name }} » ?"
                        >Archiver</x-secondary-button>
                    </div>
                </li>
            @empty
                <li class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                    Aucun conditionnement pour l'instant.
                </li>
            @endforelse
        </ul>
    </div>

    <x-slide-over wire:model="showForm" :title="$editingId ? 'Modifier le conditionnement' : 'Nouveau conditionnement'">
        <form wire:submit="save" class="space-y-5">
            <div>
                <x-input-label for="name" value="Nom" />
                <x-text-input wire:model="form.name" id="name" class="mt-1 block w-full" required maxlength="100" placeholder="Ex. Barquette de 30" />
                <x-input-error :messages="$errors->get('form.name')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="unit_quantity" value="Nombre d'unités (œufs, oiseaux…)" />
                <x-text-input wire:model="form.unit_quantity" id="unit_quantity" type="number" inputmode="numeric" min="1" class="mt-1 block w-full" required />
                <x-input-error :messages="$errors->get('form.unit_quantity')" class="mt-2" />
                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Non modifiable une fois le conditionnement utilisé par un produit.</p>
            </div>

            <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                <x-primary-button>Enregistrer</x-primary-button>
            </div>
        </form>
    </x-slide-over>
</x-settings.layout>
