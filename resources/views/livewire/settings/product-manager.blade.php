<x-settings.layout title="Produits" description="Produits finis vendus : une espèce de volaille, un type et un conditionnement. Prix en FCFA.">
    <x-slot name="actions">
        <x-primary-button type="button" wire:click="create">Ajouter un produit</x-primary-button>
    </x-slot>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <ul class="divide-y divide-gray-200 dark:divide-gray-800">
            @forelse ($this->products as $product)
                <li wire:key="product-{{ $product->id }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-medium">{{ $product->label() }}</span>
                            @unless ($product->is_active)
                                <x-badge color="muted">Inactif</x-badge>
                            @endunless
                        </div>
                        <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                            Prix par défaut : <span class="font-medium text-gray-900 dark:text-gray-100">{{ number_format($product->default_price, 0, ',', ' ') }} FCFA</span>
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <x-secondary-button wire:click="edit({{ $product->id }})">Modifier</x-secondary-button>
                        <x-secondary-button
                            wire:click="archive({{ $product->id }})"
                            wire:confirm="Archiver le produit « {{ $product->label() }} » ?"
                        >Archiver</x-secondary-button>
                    </div>
                </li>
            @empty
                <li class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                    Aucun produit pour l'instant.
                </li>
            @endforelse
        </ul>
    </div>

    <x-slide-over wire:model="showForm" :title="$editingId ? 'Modifier le produit' : 'Nouveau produit'">
        <form wire:submit="save" class="space-y-5">
            <div>
                <x-input-label for="species_id" value="Espèce (volaille)" />
                <x-select-input wire:model="form.species_id" id="species_id" class="mt-1 block w-full" required>
                    <option value="">Choisir…</option>
                    @foreach ($this->poultrySpecies as $species)
                        <option value="{{ $species->id }}">{{ $species->name }}</option>
                    @endforeach
                </x-select-input>
                <x-input-error :messages="$errors->get('form.species_id')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="type" value="Type" />
                <x-select-input wire:model="form.type" id="type" class="mt-1 block w-full">
                    @foreach (\App\Enums\ProductType::cases() as $type)
                        <option value="{{ $type->value }}">{{ $type->label() }}</option>
                    @endforeach
                </x-select-input>
                <x-input-error :messages="$errors->get('form.type')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="packaging_id" value="Conditionnement" />
                <x-select-input wire:model="form.packaging_id" id="packaging_id" class="mt-1 block w-full" required>
                    <option value="">Choisir…</option>
                    @foreach ($this->packagings as $packaging)
                        <option value="{{ $packaging->id }}">{{ $packaging->name }} ({{ $packaging->unit_quantity }})</option>
                    @endforeach
                </x-select-input>
                <x-input-error :messages="$errors->get('form.packaging_id')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="default_price" value="Prix par défaut (FCFA)" />
                <x-text-input wire:model="form.default_price" id="default_price" type="number" inputmode="numeric" min="0" step="1" class="mt-1 block w-full" required />
                <x-input-error :messages="$errors->get('form.default_price')" class="mt-2" />
            </div>

            <label class="flex items-center gap-3">
                <input type="checkbox" wire:model="form.is_active" class="h-5 w-5 rounded border-gray-300 text-forest-700 focus:ring-gold-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gold-500">
                <span class="text-sm">Actif (proposé à la vente)</span>
            </label>

            <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                <x-primary-button>Enregistrer</x-primary-button>
            </div>
        </form>
    </x-slide-over>
</x-settings.layout>
