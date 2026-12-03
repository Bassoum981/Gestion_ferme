@php
    $qty = fn (int $milli) => \App\Support\Quantity::format($milli);
    $fcfa = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
@endphp
<div>
    <x-inventory.header active="inventory" title="Intrants" subtitle="Aliments, produits vétérinaires, matériel : stock, consommations imputées, achats.">
        <x-slot:actions>
            @can('consume', \App\Models\InventoryMovement::class)
                <x-primary-button type="button" wire:click="newEntry('consumption')">Consommation</x-primary-button>
                <x-secondary-button wire:click="newEntry('loss')">Perte</x-secondary-button>
            @endcan
            @can('purchase', \App\Models\InventoryMovement::class)
                <x-secondary-button wire:click="newEntry('purchase')">Achat</x-secondary-button>
            @endcan
            @can('adjust', \App\Models\InventoryMovement::class)
                <x-secondary-button wire:click="newEntry('adjustment')">Ajustement</x-secondary-button>
            @endcan
            @can('create', \App\Models\InventoryItem::class)
                <x-secondary-button wire:click="createItem">Nouvel intrant</x-secondary-button>
            @endcan
        </x-slot:actions>
    </x-inventory.header>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($this->items as $item)
                @php($stock = $this->stock[$item->id] ?? ['quantity' => 0, 'value' => 0])
                <div wire:key="item-{{ $item->id }}" @class([
                    'rounded-xl border bg-white p-4 dark:bg-gray-900',
                    'border-gold-500' => $itemFilter === $item->id,
                    'border-gray-200 dark:border-gray-800' => $itemFilter !== $item->id,
                ])>
                    <button type="button" wire:click="$set('itemFilter', {{ $itemFilter === $item->id ? 0 : $item->id }})" class="block w-full text-left">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-sm font-medium">{{ $item->name }}</p>
                            <div class="flex gap-1">
                                @if ($item->isBelowThreshold($stock['quantity']))<x-badge color="alert">Seuil atteint</x-badge>@endif
                                @if (! $item->is_active)<x-badge color="muted">Inactif</x-badge>@endif
                            </div>
                        </div>
                        <p class="mt-1 text-2xl font-semibold tabular-nums">{{ $qty($stock['quantity']) }} <span class="text-sm font-normal text-gray-500 dark:text-gray-400">{{ $item->unit }}</span></p>
                        @if ($item->thresholdMilli() !== null)
                            <p class="text-xs text-gray-500 dark:text-gray-400">Seuil d'alerte : {{ $qty($item->thresholdMilli()) }} {{ $item->unit }}</p>
                        @endif
                        @if ($this->canSeeValues)
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Valeur : {{ $fcfa($stock['value']) }}
                                @if ($stock['quantity'] > 0) · coût moyen {{ $fcfa(round($stock['value'] * 1000 / $stock['quantity'])) }} / {{ $item->unit }}@endif
                            </p>
                        @endif
                    </button>
                    @can('update', $item)
                        <div class="mt-3 flex gap-2 border-t border-gray-100 pt-3 dark:border-gray-800">
                            <x-secondary-button wire:click="editItem({{ $item->id }})">Modifier</x-secondary-button>
                            <x-secondary-button wire:click="archiveItem({{ $item->id }})" wire:confirm="Archiver l'intrant « {{ $item->name }} » ?">Archiver</x-secondary-button>
                        </div>
                    @endcan
                </div>
            @empty
                <p class="col-span-full text-sm text-gray-500 dark:text-gray-400">Aucun intrant.</p>
            @endforelse
        </div>

        <section>
            <div class="mb-2 flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Derniers mouvements</h2>
                @if ($itemFilter)
                    <button type="button" wire:click="$set('itemFilter', 0)" class="text-xs font-medium text-gold-600 hover:underline dark:text-gold-400">Tous les intrants</button>
                @endif
            </div>
            <ul class="divide-y divide-gray-200 overflow-hidden rounded-xl border border-gray-200 bg-white dark:divide-gray-800 dark:border-gray-800 dark:bg-gray-900">
                @forelse ($this->movements as $movement)
                    @php($milli = $movement->quantityMilli())
                    <li wire:key="movement-{{ $movement->id }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p @class(['font-medium', 'line-through text-gray-400 dark:text-gray-500' => $movement->reversal !== null])>
                                {{ $movement->reverses_id ? "Annulation d'achat" : $movement->type->label() }} · {{ $movement->item->name }}
                            </p>
                            <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                                {{ $movement->date->format('d/m/Y') }}
                                @if ($target = \App\Services\CostTargetResolver::label($movement->target)) · {{ $target }} @endif
                                @if ($movement->creator) · {{ $movement->creator->name }} @endif
                                @if ($movement->reason) · {{ $movement->reason }} @endif
                            </p>
                        </div>
                        <div class="text-right">
                            <p @class(['font-semibold tabular-nums', 'text-forest-700 dark:text-forest-300' => $milli > 0])>
                                {{ $milli > 0 ? '+' : '−' }}{{ $qty(abs($milli)) }} {{ $movement->item->unit }}
                            </p>
                            @if ($this->canSeeValues)
                                <p class="text-xs tabular-nums text-gray-500 dark:text-gray-400">{{ $fcfa($movement->value) }}</p>
                            @endif
                        </div>
                        @if ($this->canSeeValues && $movement->isCancellablePurchase())
                            @can('cancel', $movement)
                                <x-secondary-button wire:click="openCancel({{ $movement->id }})">Annuler</x-secondary-button>
                            @endcan
                        @endif
                    </li>
                @empty
                    <li class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">Aucun mouvement.</li>
                @endforelse
            </ul>
        </section>
    </div>

    {{-- Saisie d'un mouvement --}}
    <x-slide-over wire:model="showEntry" :title="['consumption' => 'Consommation', 'loss' => 'Perte', 'purchase' => 'Achat', 'adjustment' => 'Ajustement d\'inventaire'][$entryKind] ?? ''">
        <form wire:submit="saveEntry" class="space-y-5">
            <div>
                <x-input-label for="item_id" value="Intrant" />
                <x-select-input wire:model.live="entry.item_id" id="item_id" class="mt-1 block w-full" required>
                    <option value="">Choisir…</option>
                    @foreach ($this->items as $item)
                        @if ($item->is_active || in_array($entryKind, ['loss', 'adjustment'], true))
                            <option value="{{ $item->id }}">{{ $item->name }} ({{ $qty($this->stock[$item->id]['quantity'] ?? 0) }} {{ $item->unit }})</option>
                        @endif
                    @endforeach
                </x-select-input>
                <x-input-error :messages="$errors->get('entry.item_id')" class="mt-2" />
            </div>

            @if ($entryKind === 'adjustment')
                <div>
                    <x-input-label for="direction" value="Sens" />
                    <x-select-input wire:model="entry.direction" id="direction" class="mt-1 block w-full">
                        <option value="in">Entrée (+) : quantité trouvée en plus</option>
                        <option value="out">Sortie (−) : quantité manquante</option>
                    </x-select-input>
                </div>
            @endif

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <x-input-label for="date" value="Date" />
                    <x-text-input wire:model="entry.date" id="date" type="date" max="{{ today()->toDateString() }}" class="mt-1 block w-full" required />
                    <x-input-error :messages="$errors->get('entry.date')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="quantity" :value="'Quantité'.($selectedItem ? ' ('.$selectedItem->unit.')' : '')" />
                    <x-text-input wire:model="entry.quantity" id="quantity" inputmode="decimal" placeholder="ex. 12,5" class="mt-1 block w-full text-lg" required />
                </div>
            </div>
            <x-input-error :messages="$errors->get('entry.quantity')" class="-mt-3" />

            @if ($entryKind === 'consumption')
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="target_type" value="Imputer à" />
                        <x-select-input wire:model.live="entry.target_type" id="target_type" class="mt-1 block w-full">
                            <option value="">Aucune imputation</option>
                            @foreach (\App\Enums\CostTargetType::cases() as $type)
                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                            @endforeach
                        </x-select-input>
                    </div>
                    @if ($entry->target_type !== '')
                        <div>
                            <x-input-label for="target_id" value="Cible" />
                            <x-select-input wire:model="entry.target_id" id="target_id" class="mt-1 block w-full" required>
                                <option value="">Choisir…</option>
                                @foreach ($this->costTargets[$entry->target_type] ?? [] as $id => $label)
                                    <option value="{{ $id }}">{{ $label }}</option>
                                @endforeach
                            </x-select-input>
                            <x-input-error :messages="$errors->get('entry.target_id')" class="mt-2" />
                        </div>
                    @endif
                </div>
            @endif

            @if ($entryKind === 'purchase')
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="amount" value="Montant payé (FCFA)" />
                        <x-text-input wire:model="entry.amount" id="amount" type="number" inputmode="numeric" min="1" step="1" class="mt-1 block w-full" required />
                        <x-input-error :messages="$errors->get('entry.amount')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="supplier_id" value="Fournisseur" />
                        <x-select-input wire:model="entry.supplier_id" id="supplier_id" class="mt-1 block w-full">
                            <option value="">—</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                            @endforeach
                        </x-select-input>
                        <x-input-error :messages="$errors->get('entry.supplier_id')" class="mt-2" />
                    </div>
                </div>
                <div>
                    <x-input-label for="attachment" value="Justificatif (PDF ou image, 5 Mo max)" />
                    <input wire:model="attachment" id="attachment" type="file" accept="application/pdf,image/jpeg,image/png,image/webp" class="mt-1 block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium dark:text-gray-300 dark:file:bg-gray-800" />
                    <div wire:loading wire:target="attachment" class="mt-1 text-xs text-gray-500">Envoi…</div>
                    <x-input-error :messages="$errors->get('attachment')" class="mt-2" />
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">L'achat crée aussi la dépense (catégorie de l'intrant).</p>
            @endif

            <div>
                <x-input-label for="notes" :value="$entryKind === 'adjustment' ? 'Motif (obligatoire)' : 'Note (facultatif)'" />
                <x-text-input wire:model="entry.notes" id="notes" class="mt-1 block w-full" maxlength="255" :required="$entryKind === 'adjustment'" />
                <x-input-error :messages="$errors->get('entry.notes')" class="mt-2" />
            </div>

            <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                <x-primary-button wire:loading.attr="disabled" wire:target="attachment,saveEntry">Enregistrer</x-primary-button>
            </div>
        </form>
    </x-slide-over>

    {{-- Catalogue (admin) --}}
    @can('create', \App\Models\InventoryItem::class)
        <x-slide-over wire:model="showItem" :title="$editingItemId ? 'Modifier l\'intrant' : 'Nouvel intrant'">
            <form wire:submit="saveItem" class="space-y-5">
                <div>
                    <x-input-label for="item_name" value="Nom" />
                    <x-text-input wire:model="itemForm.name" id="item_name" class="mt-1 block w-full" maxlength="100" required />
                    <x-input-error :messages="$errors->get('itemForm.name')" class="mt-2" />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="item_unit" value="Unité" />
                        <x-text-input wire:model="itemForm.unit" id="item_unit" placeholder="sac, kg, dose…" class="mt-1 block w-full" maxlength="20" required />
                    </div>
                    <div>
                        <x-input-label for="item_threshold" value="Seuil d'alerte" />
                        <x-text-input wire:model="itemForm.alert_threshold" id="item_threshold" inputmode="decimal" placeholder="facultatif" class="mt-1 block w-full" />
                    </div>
                </div>
                <x-input-error :messages="$errors->get('itemForm.unit')" class="-mt-3" />
                <x-input-error :messages="$errors->get('itemForm.alert_threshold')" class="-mt-3" />
                <div>
                    <x-input-label for="item_category" value="Catégorie de dépense (achats)" />
                    <x-select-input wire:model="itemForm.expense_category_id" id="item_category" class="mt-1 block w-full" required>
                        <option value="">Choisir…</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('itemForm.expense_category_id')" class="mt-2" />
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" wire:model="itemForm.is_active" class="rounded border-gray-300 text-forest-900 focus:ring-gold-500 dark:border-gray-700 dark:bg-gray-900" />
                    Actif (proposé à la saisie)
                </label>
                <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                    <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                    <x-primary-button>Enregistrer</x-primary-button>
                </div>
            </form>
        </x-slide-over>

        <x-slide-over wire:model="showCancel" title="Annuler l'achat">
            <form wire:submit="cancelPurchase" class="space-y-5">
                <p class="text-sm text-gray-600 dark:text-gray-300">La quantité achetée sort du stock et la dépense liée est supprimée. L'achat reste visible dans l'historique.</p>
                <div>
                    <x-input-label for="cancel_reason" value="Motif" />
                    <x-text-input wire:model="cancelReason" id="cancel_reason" class="mt-1 block w-full" maxlength="255" required />
                    <x-input-error :messages="$errors->get('cancelReason')" class="mt-2" />
                </div>
                <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                    <x-secondary-button type="button" x-on:click="open = false">Fermer</x-secondary-button>
                    <x-primary-button>Annuler l'achat</x-primary-button>
                </div>
            </form>
        </x-slide-over>
    @endcan
</div>
