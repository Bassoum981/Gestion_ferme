@php
    $fcfa = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
    $selectedProduct = $form->kind === 'product' ? $this->products->firstWhere('id', (int) $form->product_id) : null;
    $eggsNeeded = $selectedProduct ? \App\Services\RevenueService::eggsFor($selectedProduct, max(0, (int) $form->quantity)) : 0;
@endphp
<div>
    <x-sales.header active="revenues" title="Recettes">
        <x-slot:actions>
            <x-primary-button type="button" wire:click="create">Nouvelle recette</x-primary-button>
        </x-slot:actions>
    </x-sales.header>

    <div class="mx-auto max-w-7xl space-y-4 px-4 py-6 sm:px-6 lg:px-8">
        {{-- Mois --}}
        <div class="flex items-center justify-between gap-3">
            <button type="button" wire:click="previousMonth" class="rounded-lg px-3 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800" aria-label="Mois précédent">←</button>
            <p class="text-base font-semibold capitalize">{{ $this->monthStart->translatedFormat('F Y') }}</p>
            <button type="button" wire:click="nextMonth" class="rounded-lg px-3 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800" aria-label="Mois suivant">→</button>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs text-gray-500 dark:text-gray-400">Encaissé ce mois</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums">{{ $fcfa($this->totals['collected']) }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs text-gray-500 dark:text-gray-400">Recettes du mois (montant dû)</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums">{{ $fcfa($this->totals['due']) }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs text-gray-500 dark:text-gray-400">Créances clients (tous mois)</p>
                <p @class(['mt-1 text-2xl font-semibold tabular-nums', 'text-accent-600 dark:text-accent-400' => $this->totals['receivable'] > 0])>{{ $fcfa($this->totals['receivable']) }}</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @foreach (\App\Livewire\Sales\RevenueIndex::FILTERS as $key => $label)
                <button type="button" wire:click="$set('filter', '{{ $key }}')" @class([
                    'rounded-full px-3 py-1.5 text-sm font-medium transition',
                    'bg-forest-900 text-white dark:bg-gold-500 dark:text-forest-950' => $filter === $key,
                    'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300' => $filter !== $key,
                ])>{{ $label }}</button>
            @endforeach
            <x-text-input wire:model.live.debounce.300ms="search" type="search" placeholder="N°, libellé ou client…" class="ml-auto w-full sm:w-64" />
        </div>
        @if ($filter === 'non-soldees')
            <p class="text-xs text-gray-500 dark:text-gray-400">Recettes non soldées de tous les mois.</p>
        @endif

        @if ($filteredCustomer)
            <p class="text-sm">Client : <strong>{{ $filteredCustomer->name }}</strong>
                <button type="button" wire:click="$set('customerFilter', 0)" class="ml-2 text-xs font-medium text-gold-600 hover:underline dark:text-gold-400">Tous les clients</button>
            </p>
        @endif

        <ul class="divide-y divide-gray-200 overflow-hidden rounded-xl border border-gray-200 bg-white dark:divide-gray-800 dark:border-gray-800 dark:bg-gray-900">
            @forelse ($this->revenues as $revenue)
                <li wire:key="revenue-{{ $revenue->id }}">
                    <a href="{{ route('revenues.show', $revenue->id) }}" wire:navigate class="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">{{ $revenue->label }}@if ($revenue->quantity && $revenue->product_id) × {{ $revenue->quantity }}@endif</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                <span class="font-mono">{{ $revenue->number }}</span> · {{ $revenue->date->format('d/m/Y') }} · {{ $revenue->customer?->name ?? 'Sans client' }}
                            </p>
                        </div>
                        <div class="text-right">
                            <p @class(['font-semibold tabular-nums', 'line-through text-gray-400' => $revenue->isCancelled()])>{{ $fcfa($revenue->amount) }}</p>
                            @if ($revenue->isCancelled())
                                <x-badge color="muted">Annulée</x-badge>
                            @elseif ($revenue->remainingAmount() > 0)
                                <x-badge color="alert">Reste {{ $fcfa($revenue->remainingAmount()) }}</x-badge>
                            @else
                                <x-badge color="success">Payée</x-badge>
                            @endif
                        </div>
                    </a>
                </li>
            @empty
                <li class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">Aucune recette.</li>
            @endforelse
        </ul>
    </div>

    <x-slide-over wire:model="showForm" title="Nouvelle recette">
        <form wire:submit="store" class="space-y-5">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <x-input-label for="date" value="Date" />
                    <x-text-input wire:model="form.date" id="date" type="date" max="{{ today()->toDateString() }}" class="mt-1 block w-full" required />
                    <x-input-error :messages="$errors->get('form.date')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="customer_id" value="Client" />
                    <x-select-input wire:model="form.customer_id" id="customer_id" class="mt-1 block w-full">
                        <option value="">Sans client</option>
                        @foreach ($this->customers as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('form.customer_id')" class="mt-2" />
                </div>
            </div>

            <div>
                <x-input-label value="Objet" />
                <div class="mt-1 grid grid-cols-3 gap-2">
                    @foreach (\App\Enums\RevenueKind::cases() as $kind)
                        @if ($kind !== \App\Enums\RevenueKind::Animal || auth()->user()->can('createAnimal', \App\Models\Revenue::class))
                            <button type="button" wire:click="$set('form.kind', '{{ $kind->value }}')" @class([
                                'h-11 rounded-lg border text-sm font-medium transition',
                                'border-gold-500 bg-gold-50 text-gray-900 dark:bg-gray-800 dark:text-white' => $form->kind === $kind->value,
                                'border-gray-300 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800' => $form->kind !== $kind->value,
                            ])>{{ $kind->label() }}</button>
                        @endif
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('form.kind')" class="mt-2" />
            </div>

            @if ($form->kind === 'product')
                <div class="grid grid-cols-[1fr_7rem] gap-4">
                    <div>
                        <x-input-label for="product_id" value="Produit" />
                        <x-select-input wire:model.live="form.product_id" id="product_id" class="mt-1 block w-full">
                            <option value="">Choisir…</option>
                            @foreach ($this->products as $product)
                                <option value="{{ $product->id }}">{{ $product->label() }}@if ($product->default_price > 0) — {{ $fcfa($product->default_price) }}@endif</option>
                            @endforeach
                        </x-select-input>
                        <x-input-error :messages="$errors->get('form.product_id')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="quantity" value="Quantité" />
                        <x-text-input wire:model.live.debounce.300ms="form.quantity" id="quantity" type="number" inputmode="numeric" min="1" step="1" class="mt-1 block w-full" />
                        <x-input-error :messages="$errors->get('form.quantity')" class="mt-2" />
                    </div>
                </div>
                @if ($eggsNeeded > 0)
                    @php($inStock = $this->eggStock[$selectedProduct->species_id] ?? 0)
                    <p @class(['rounded-lg px-3 py-2 text-sm', 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' => $eggsNeeded <= $inStock, 'bg-accent-50 text-accent-700 dark:bg-accent-900/30 dark:text-accent-300' => $eggsNeeded > $inStock])>
                        {{ number_format($eggsNeeded, 0, ',', ' ') }} œufs sortiront du stock vrac ({{ number_format($inStock, 0, ',', ' ') }} disponibles).
                    </p>
                @endif
            @elseif ($form->kind === 'animal')
                <div>
                    <x-input-label for="animal_id" value="Animal vendu sur pied" />
                    <x-select-input wire:model="form.animal_id" id="animal_id" class="mt-1 block w-full">
                        <option value="">Choisir…</option>
                        @foreach ($this->animals as $animal)
                            <option value="{{ $animal->id }}">{{ $animal->label() }} — {{ $animal->species->name }}, {{ $animal->herd->name }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('form.animal_id')" class="mt-2" />
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">L'animal passera « vendu » à la date de la recette.</p>
                </div>
            @else
                <div>
                    <x-input-label for="label" value="Libellé" />
                    <x-text-input wire:model="form.label" id="label" class="mt-1 block w-full" maxlength="255" placeholder="Ex. vente de fumier" />
                    <x-input-error :messages="$errors->get('form.label')" class="mt-2" />
                </div>
            @endif

            <div>
                <x-input-label for="amount" value="Montant dû (FCFA)" />
                <x-text-input wire:model="form.amount" id="amount" type="number" inputmode="numeric" min="1" step="1" class="mt-1 block w-full text-lg" required />
                <x-input-error :messages="$errors->get('form.amount')" class="mt-2" />
            </div>

            @if ($form->kind !== 'animal')
                @include('livewire.sales.partials.revenue-target', ['form' => $form, 'current' => null])
            @endif

            <div>
                <x-input-label for="description" value="Description (facultatif)" />
                <x-text-input wire:model="form.description" id="description" class="mt-1 block w-full" maxlength="2000" />
            </div>

            <div class="space-y-4 rounded-lg border border-gray-200 p-4 dark:border-gray-800">
                <label class="flex items-center gap-3 text-sm font-medium">
                    <input type="checkbox" wire:model.live="paidNow" class="h-5 w-5 rounded border-gray-300 text-forest-900 focus:ring-gold-500 dark:border-gray-700 dark:bg-gray-900" />
                    Argent reçu maintenant
                </label>
                @if ($paidNow)
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="paid_amount" value="Montant reçu (FCFA)" />
                            <x-text-input wire:model="paidAmount" id="paid_amount" type="number" inputmode="numeric" min="1" step="1" class="mt-1 block w-full" placeholder="Tout le montant dû" />
                        </div>
                        <div>
                            <x-input-label for="paid_method" value="Moyen" />
                            <x-select-input wire:model="paidMethod" id="paid_method" class="mt-1 block w-full">
                                @foreach (\App\Enums\PaymentMethod::cases() as $method)
                                    <option value="{{ $method->value }}">{{ $method->label() }}</option>
                                @endforeach
                            </x-select-input>
                        </div>
                    </div>
                    <x-text-input wire:model="paidReference" class="block w-full" maxlength="100" placeholder="Référence de transaction (facultatif)" />
                    <x-input-error :messages="array_merge($errors->get('paidAmount'), $errors->get('paidMethod'), $errors->get('paidReference'))" />
                @endif
            </div>

            <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                <x-primary-button>Enregistrer</x-primary-button>
            </div>
        </form>
    </x-slide-over>
</div>
