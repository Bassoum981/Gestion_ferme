@php($fmt = fn ($n) => number_format((int) $n, 0, ',', ' '))
<div>
    <x-production.header active="stock" title="Stock de produits finis" subtitle="En unités de conditionnement : barquettes, boîtes…">
        @canany(['recordLoss', 'adjust'], \App\Models\ProductStockMovement::class)
            <x-slot:actions>
                @can('recordLoss', \App\Models\ProductStockMovement::class)
                    <x-secondary-button wire:click="newEntry('loss')">Perte</x-secondary-button>
                @endcan
                @can('adjust', \App\Models\ProductStockMovement::class)
                    <x-secondary-button wire:click="newEntry('adjustment')">Ajustement</x-secondary-button>
                @endcan
            </x-slot:actions>
        @endcanany
    </x-production.header>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @forelse ($this->productList as $product)
                <button type="button" wire:key="product-{{ $product->id }}" wire:click="$set('productFilter', {{ $productFilter === $product->id ? 0 : $product->id }})"
                    @class([
                        'rounded-xl border bg-white p-4 text-left transition dark:bg-gray-900',
                        'border-gold-500' => $productFilter === $product->id,
                        'border-gray-200 hover:border-gold-500 dark:border-gray-800' => $productFilter !== $product->id,
                    ])>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $product->label() }}</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums">{{ $fmt($this->stockByProduct[$product->id] ?? 0) }}</p>
                    @if (! $product->is_active)<x-badge color="muted">Inactif</x-badge>@endif
                </button>
            @empty
                <p class="col-span-full text-sm text-gray-500 dark:text-gray-400">Aucun produit paramétré.</p>
            @endforelse
        </div>

        <section>
            <div class="mb-2 flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Derniers mouvements</h2>
                @if ($productFilter)
                    <button type="button" wire:click="$set('productFilter', 0)" class="text-xs font-medium text-gold-600 hover:underline dark:text-gold-400">Tous les produits</button>
                @endif
            </div>
            <ul class="divide-y divide-gray-200 overflow-hidden rounded-xl border border-gray-200 bg-white dark:divide-gray-800 dark:border-gray-800 dark:bg-gray-900">
                @forelse ($this->movements as $movement)
                    <li wire:key="movement-{{ $movement->id }}" class="flex items-center gap-4 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">{{ $movement->type->label() }} · {{ $movement->product->label() }}</p>
                            <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                                {{ $movement->date->format('d/m/Y') }}
                                @if ($movement->creator) · {{ $movement->creator->name }} @endif
                                @if ($movement->reason) · {{ $movement->reason }} @endif
                            </p>
                        </div>
                        <p @class(['font-semibold tabular-nums', 'text-forest-700 dark:text-forest-300' => $movement->quantity > 0])>
                            {{ $movement->quantity > 0 ? '+' : '−' }}{{ $fmt(abs($movement->quantity)) }}
                        </p>
                    </li>
                @empty
                    <li class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">Aucun mouvement.</li>
                @endforelse
            </ul>
        </section>
    </div>

    @canany(['recordLoss', 'adjust'], \App\Models\ProductStockMovement::class)
        <x-slide-over wire:model="showForm" :title="$entryKind === 'adjustment' ? 'Ajustement d\'inventaire' : 'Perte'">
            <form wire:submit="save" class="space-y-5">
                <div>
                    <x-input-label for="product_id" value="Produit" />
                    <x-select-input wire:model="form.product_id" id="product_id" class="mt-1 block w-full" required>
                        @foreach ($this->productList as $product)
                            <option value="{{ $product->id }}">{{ $product->label() }} ({{ $fmt($this->stockByProduct[$product->id] ?? 0) }} en stock)</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('form.product_id')" class="mt-2" />
                </div>

                @if ($entryKind === 'adjustment')
                    <div>
                        <x-input-label for="direction" value="Sens" />
                        <x-select-input wire:model="form.direction" id="direction" class="mt-1 block w-full">
                            <option value="in">Entrée (+) : unités trouvées en plus</option>
                            <option value="out">Sortie (−) : unités manquantes</option>
                        </x-select-input>
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="date" value="Date" />
                        <x-text-input wire:model="form.date" id="date" type="date" max="{{ today()->toDateString() }}" class="mt-1 block w-full" required />
                        <x-input-error :messages="$errors->get('form.date')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="quantity" value="Quantité" />
                        <x-text-input wire:model="form.quantity" id="quantity" type="number" inputmode="numeric" min="1" step="1" class="mt-1 block w-full text-lg" required />
                    </div>
                </div>
                <x-input-error :messages="$errors->get('form.quantity')" class="-mt-3" />

                <div>
                    <x-input-label for="reason" :value="$entryKind === 'adjustment' ? 'Motif (obligatoire)' : 'Motif (facultatif)'" />
                    <x-text-input wire:model="form.reason" id="reason" class="mt-1 block w-full" maxlength="255" :required="$entryKind === 'adjustment'" />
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
