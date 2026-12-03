@php($fcfa = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA')
<div>
    <x-inventory.header active="expenses" title="Dépenses" subtitle="Salaires, énergie, transport, soins… Les achats d'intrants apparaissent ici automatiquement.">
        <x-slot:actions>
            <x-primary-button type="button" wire:click="create">Nouvelle dépense</x-primary-button>
        </x-slot:actions>
    </x-inventory.header>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <x-secondary-button wire:click="previousMonth" aria-label="Mois précédent">‹</x-secondary-button>
                <p class="min-w-36 text-center font-semibold capitalize">{{ $this->monthStart->translatedFormat('F Y') }}</p>
                <x-secondary-button wire:click="nextMonth" aria-label="Mois suivant">›</x-secondary-button>
            </div>
            <x-select-input wire:model.live="categoryFilter" class="w-56" aria-label="Catégorie">
                <option value="0">Toutes les catégories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </x-select-input>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <p class="text-xs text-gray-500 dark:text-gray-400">Total du mois</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums">{{ $fcfa($this->total) }}</p>
        </div>

        <ul class="divide-y divide-gray-200 overflow-hidden rounded-xl border border-gray-200 bg-white dark:divide-gray-800 dark:border-gray-800 dark:bg-gray-900">
            @forelse ($this->expenses as $expense)
                <li wire:key="expense-{{ $expense->id }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ $expense->description }}</p>
                        <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                            {{ $expense->date->format('d/m/Y') }} · {{ $expense->category->name }}
                            @if ($expense->supplier) · {{ $expense->supplier->name }} @endif
                            @if ($target = \App\Services\CostTargetResolver::label($expense->target)) · {{ $target }} @endif
                            @if ($expense->isPurchase()) · <span class="text-gold-600 dark:text-gold-400">achat d'intrant</span> @endif
                        </p>
                    </div>
                    <p class="font-semibold tabular-nums">{{ $fcfa($expense->amount) }}</p>
                    <div class="flex items-center gap-2">
                        @if ($expense->attachment_path)
                            <a href="{{ route('expenses.attachment', $expense->id) }}" target="_blank" rel="noopener" class="text-xs font-medium text-gold-600 hover:underline dark:text-gold-400">Justificatif</a>
                        @endif
                        <x-secondary-button wire:click="edit({{ $expense->id }})">{{ $expense->isPurchase() ? 'Justificatif…' : 'Modifier' }}</x-secondary-button>
                        @unless ($expense->isPurchase())
                            <x-secondary-button wire:click="delete({{ $expense->id }})" wire:confirm="Supprimer cette dépense ?">Supprimer</x-secondary-button>
                        @endunless
                    </div>
                </li>
            @empty
                <li class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">Aucune dépense ce mois-ci.</li>
            @endforelse
        </ul>
    </div>

    <x-slide-over wire:model="showForm" :title="$attachmentOnly ? 'Justificatif de l\'achat' : ($editingId ? 'Modifier la dépense' : 'Nouvelle dépense')">
        <form wire:submit="save" class="space-y-5">
            @if ($attachmentOnly)
                <p class="text-sm text-gray-600 dark:text-gray-300">Dépense issue d'un achat d'intrant : seul le justificatif se modifie ici. Pour corriger le montant ou la quantité, annulez l'achat depuis l'écran Intrants.</p>
            @else
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="date" value="Date" />
                        <x-text-input wire:model="form.date" id="date" type="date" max="{{ today()->toDateString() }}" class="mt-1 block w-full" required />
                        <x-input-error :messages="$errors->get('form.date')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="amount" value="Montant (FCFA)" />
                        <x-text-input wire:model="form.amount" id="amount" type="number" inputmode="numeric" min="1" step="1" class="mt-1 block w-full" required />
                    </div>
                </div>
                <x-input-error :messages="$errors->get('form.amount')" class="-mt-3" />

                <div>
                    <x-input-label for="category" value="Catégorie" />
                    <x-select-input wire:model="form.expense_category_id" id="category" class="mt-1 block w-full" required>
                        <option value="">Choisir…</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('form.expense_category_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="description" value="Description" />
                    <x-text-input wire:model="form.description" id="description" placeholder="ex. Salaire de novembre — Moussa" class="mt-1 block w-full" maxlength="255" required />
                    <x-input-error :messages="$errors->get('form.description')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="supplier" value="Fournisseur (facultatif)" />
                    <x-select-input wire:model="form.supplier_id" id="supplier" class="mt-1 block w-full">
                        <option value="">—</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('form.supplier_id')" class="mt-2" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="target_type" value="Imputer à" />
                        <x-select-input wire:model.live="form.target_type" id="target_type" class="mt-1 block w-full">
                            <option value="">Aucune imputation</option>
                            @foreach (\App\Enums\CostTargetType::cases() as $type)
                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                            @endforeach
                        </x-select-input>
                    </div>
                    @if ($form->target_type !== '')
                        <div>
                            <x-input-label for="target_id" value="Cible" />
                            <x-select-input wire:model="form.target_id" id="target_id" class="mt-1 block w-full" required>
                                <option value="">Choisir…</option>
                                @foreach ($this->costTargets[$form->target_type] ?? [] as $id => $label)
                                    <option value="{{ $id }}">{{ $label }}</option>
                                @endforeach
                                {{-- Cible actuelle devenue inactive (lot clôturé, animal vendu) : conservée. --}}
                                @if ($editing && $editing->target_type === $form->target_type && ! array_key_exists((int) $editing->target_id, $this->costTargets[$form->target_type] ?? []))
                                    <option value="{{ $editing->target_id }}">{{ \App\Services\CostTargetResolver::label($editing->target) }}</option>
                                @endif
                            </x-select-input>
                            <x-input-error :messages="$errors->get('form.target_id')" class="mt-2" />
                        </div>
                    @endif
                </div>
            @endif

            <div>
                <x-input-label for="attachment" :value="($editing?->attachment_path ? 'Remplacer le justificatif' : 'Justificatif').' (PDF ou image, 5 Mo max)'" />
                <input wire:model="attachment" id="attachment" type="file" accept="application/pdf,image/jpeg,image/png,image/webp" class="mt-1 block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium dark:text-gray-300 dark:file:bg-gray-800" />
                <div wire:loading wire:target="attachment" class="mt-1 text-xs text-gray-500">Envoi…</div>
                <x-input-error :messages="$errors->get('attachment')" class="mt-2" />
            </div>

            <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                <x-primary-button wire:loading.attr="disabled" wire:target="attachment,save">Enregistrer</x-primary-button>
            </div>
        </form>
    </x-slide-over>
</div>
