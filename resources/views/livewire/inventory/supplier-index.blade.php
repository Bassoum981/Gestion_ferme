<div>
    <x-inventory.header active="suppliers" title="Fournisseurs">
        <x-slot:actions>
            <x-primary-button type="button" wire:click="create">Ajouter un fournisseur</x-primary-button>
        </x-slot:actions>
    </x-inventory.header>

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <ul class="divide-y divide-gray-200 overflow-hidden rounded-xl border border-gray-200 bg-white dark:divide-gray-800 dark:border-gray-800 dark:bg-gray-900">
            @forelse ($this->suppliers as $supplier)
                <li wire:key="supplier-{{ $supplier->id }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ $supplier->name }}</p>
                        <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                            @if ($supplier->phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $supplier->phone) }}" class="hover:underline">{{ $supplier->phone }}</a>@endif
                            @if ($supplier->notes) · {{ $supplier->notes }}@endif
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <x-secondary-button wire:click="edit({{ $supplier->id }})">Modifier</x-secondary-button>
                        <x-secondary-button wire:click="archive({{ $supplier->id }})" wire:confirm="Archiver le fournisseur « {{ $supplier->name }} » ?">Archiver</x-secondary-button>
                    </div>
                </li>
            @empty
                <li class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">Aucun fournisseur pour l'instant.</li>
            @endforelse
        </ul>
    </div>

    <x-slide-over wire:model="showForm" :title="$editingId ? 'Modifier le fournisseur' : 'Nouveau fournisseur'">
        <form wire:submit="save" class="space-y-5">
            <div>
                <x-input-label for="name" value="Nom" />
                <x-text-input wire:model="form.name" id="name" class="mt-1 block w-full" maxlength="100" required />
                <x-input-error :messages="$errors->get('form.name')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="phone" value="Téléphone" />
                <x-text-input wire:model="form.phone" id="phone" type="tel" inputmode="tel" class="mt-1 block w-full" maxlength="30" />
                <x-input-error :messages="$errors->get('form.phone')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="notes" value="Notes" />
                <textarea wire:model="form.notes" id="notes" rows="3" maxlength="2000" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-gold-500 focus:ring-gold-500 dark:border-gray-700 dark:bg-gray-900"></textarea>
                <x-input-error :messages="$errors->get('form.notes')" class="mt-2" />
            </div>
            <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                <x-primary-button>Enregistrer</x-primary-button>
            </div>
        </form>
    </x-slide-over>
</div>
