<x-settings.layout title="Catégories de dépenses" description="Classement des dépenses pour le suivi des coûts et des marges.">
    <x-slot name="actions">
        <x-primary-button type="button" wire:click="create">Ajouter une catégorie</x-primary-button>
    </x-slot>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <ul class="divide-y divide-gray-200 dark:divide-gray-800">
            @forelse ($this->categories as $category)
                <li wire:key="category-{{ $category->id }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                    <span class="min-w-0 flex-1 font-medium">{{ $category->name }}</span>

                    <div class="flex items-center gap-2">
                        <x-secondary-button wire:click="edit({{ $category->id }})">Modifier</x-secondary-button>
                        <x-secondary-button
                            wire:click="archive({{ $category->id }})"
                            wire:confirm="Archiver la catégorie « {{ $category->name }} » ?"
                        >Archiver</x-secondary-button>
                    </div>
                </li>
            @empty
                <li class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                    Aucune catégorie pour l'instant.
                </li>
            @endforelse
        </ul>
    </div>

    <x-slide-over wire:model="showForm" :title="$editingId ? 'Modifier la catégorie' : 'Nouvelle catégorie'">
        <form wire:submit="save" class="space-y-5">
            <div>
                <x-input-label for="name" value="Nom" />
                <x-text-input wire:model="form.name" id="name" class="mt-1 block w-full" required maxlength="100" />
                <x-input-error :messages="$errors->get('form.name')" class="mt-2" />
            </div>

            <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                <x-primary-button>Enregistrer</x-primary-button>
            </div>
        </form>
    </x-slide-over>
</x-settings.layout>
