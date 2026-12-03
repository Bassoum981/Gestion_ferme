@php
    $fcfa = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
    $sale = $this->sale;
    $canEdit = auth()->user()->can('update', $sale);
    $canAnimal = auth()->user()->can('addAnimal', $sale);
@endphp
<div>
    <x-sales.header active="sales" :title="$sale->reference()" :subtitle="($sale->customer?->name ?? 'Vente comptoir').' · '.$sale->date->format('d/m/Y')">
        <x-slot:actions>
            @if ($sale->isConfirmed() || $sale->status === \App\Enums\SaleStatus::Cancelled)
                <a href="{{ route('sales.invoice', $sale->id) }}" target="_blank" rel="noopener" class="inline-flex items-center rounded-lg border border-gray-300 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">Facture PDF</a>
            @endif
            @can('cancel', $sale)
                <x-secondary-button wire:click="openCancel">Annuler la vente</x-secondary-button>
            @endcan
            @if ($canEdit)
                <x-secondary-button wire:click="editHeader">Client et date</x-secondary-button>
                <x-secondary-button wire:click="deleteDraft" wire:confirm="Supprimer ce brouillon ?">Supprimer</x-secondary-button>
            @endif
        </x-slot:actions>
    </x-sales.header>

    <div class="mx-auto max-w-4xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center gap-2">
            <x-badge :color="$sale->isConfirmed() ? 'success' : ($sale->isDraft() ? 'neutral' : 'muted')">{{ $sale->status->label() }}</x-badge>
            @if ($sale->isConfirmed())
                <x-badge :color="$sale->remainingAmount() > 0 ? 'alert' : 'success'">{{ $sale->paymentStatus()->label() }}</x-badge>
            @endif
            @if ($sale->notes)<span class="text-sm text-gray-500 dark:text-gray-400">{{ $sale->notes }}</span>@endif
        </div>

        @if ($sale->status === \App\Enums\SaleStatus::Cancelled)
            <p class="rounded-lg bg-accent-50 px-4 py-3 text-sm text-accent-700 dark:bg-accent-900/30 dark:text-accent-300">
                Annulée le {{ $sale->cancelled_at?->format('d/m/Y') }}@if ($sale->canceller) par {{ $sale->canceller->name }}@endif : {{ $sale->cancel_reason }}
            </p>
        @endif

        {{-- Lignes --}}
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
            <ul class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($sale->items as $item)
                    <li wire:key="item-{{ $item->id }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">{{ $item->label }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $item->quantity }} × {{ $fcfa($item->unit_price) }}</p>
                        </div>
                        @if ($canEdit && (! $item->isAnimal() || $canAnimal))
                            <form wire:submit="updateItem({{ $item->id }})" class="flex items-center gap-2">
                                <x-text-input wire:model="lineValues.{{ $item->id }}" type="number" inputmode="numeric" min="1" step="1" class="w-28" :aria-label="$item->isAnimal() ? 'Prix' : 'Quantité'" />
                                <x-secondary-button type="submit">OK</x-secondary-button>
                            </form>
                            <x-secondary-button wire:click="removeItem({{ $item->id }})">Retirer</x-secondary-button>
                        @endif
                        <p class="w-32 text-right font-semibold tabular-nums">{{ $fcfa($item->line_total) }}</p>
                        <x-input-error :messages="$errors->get('lineValues.'.$item->id)" class="w-full" />
                    </li>
                @empty
                    <li class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">Aucune ligne.</li>
                @endforelse
            </ul>

            <dl class="space-y-1 border-t border-gray-200 px-4 py-3 text-sm dark:border-gray-800">
                <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Sous-total</dt><dd class="tabular-nums">{{ $fcfa($sale->subtotal_amount) }}</dd></div>
                @if ($sale->discount_amount > 0)
                    <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Remise ({{ $sale->discount_reason }})</dt><dd class="tabular-nums">− {{ $fcfa($sale->discount_amount) }}</dd></div>
                @endif
                <div class="flex justify-between text-base font-semibold"><dt>Total</dt><dd class="tabular-nums">{{ $fcfa($sale->total_amount) }}</dd></div>
                @if ($sale->isConfirmed())
                    <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Payé</dt><dd class="tabular-nums">{{ $fcfa($sale->paid_amount) }}</dd></div>
                    <div @class(['flex justify-between font-semibold', 'text-accent-600 dark:text-accent-400' => $sale->remainingAmount() > 0])><dt>Reste à payer</dt><dd class="tabular-nums">{{ $fcfa($sale->remainingAmount()) }}</dd></div>
                @endif
            </dl>
        </section>

        @if ($canEdit)
            {{-- Ajout de lignes --}}
            <section class="space-y-4 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <form wire:submit="addProduct" class="grid grid-cols-1 gap-3 sm:grid-cols-[1fr_7rem_auto] sm:items-end">
                    <div>
                        <x-input-label for="product" value="Produit" />
                        <x-select-input wire:model="productId" id="product" class="mt-1 block w-full">
                            <option value="">Choisir…</option>
                            @foreach ($this->products as $product)
                                <option value="{{ $product->id }}">{{ $product->label() }} — {{ $fcfa($product->default_price) }} ({{ $this->stock[$product->id] ?? 0 }} en stock)</option>
                            @endforeach
                        </x-select-input>
                    </div>
                    <div>
                        <x-input-label for="quantity" value="Quantité" />
                        <x-text-input wire:model="productQuantity" id="quantity" type="number" inputmode="numeric" min="1" step="1" class="mt-1 block w-full" />
                    </div>
                    <x-primary-button>Ajouter</x-primary-button>
                </form>
                <x-input-error :messages="array_merge($errors->get('productId'), $errors->get('productQuantity'))" />

                @if ($canAnimal)
                    <form wire:submit="addAnimal" class="grid grid-cols-1 gap-3 border-t border-gray-100 pt-4 sm:grid-cols-[1fr_9rem_auto] sm:items-end dark:border-gray-800">
                        <div>
                            <x-input-label for="animal" value="Animal (vente sur pied)" />
                            <x-select-input wire:model="animalId" id="animal" class="mt-1 block w-full">
                                <option value="">Choisir…</option>
                                @foreach ($this->animals as $animal)
                                    <option value="{{ $animal->id }}">{{ $animal->label() }} — {{ $animal->species->name }}, {{ $animal->herd->name }}</option>
                                @endforeach
                            </x-select-input>
                        </div>
                        <div>
                            <x-input-label for="animal_price" value="Prix (FCFA)" />
                            <x-text-input wire:model="animalPrice" id="animal_price" type="number" inputmode="numeric" min="1" step="1" class="mt-1 block w-full" />
                        </div>
                        <x-primary-button>Ajouter</x-primary-button>
                    </form>
                    <x-input-error :messages="array_merge($errors->get('animalId'), $errors->get('animalPrice'))" />
                @endif

                <form wire:submit="saveDiscount" class="grid grid-cols-1 gap-3 border-t border-gray-100 pt-4 sm:grid-cols-[9rem_1fr_auto] sm:items-end dark:border-gray-800">
                    <div>
                        <x-input-label for="discount" value="Remise (FCFA)" />
                        <x-text-input wire:model="discountAmount" id="discount" type="number" inputmode="numeric" min="0" step="1" class="mt-1 block w-full" />
                    </div>
                    <div>
                        <x-input-label for="discount_reason" value="Motif de la remise" />
                        <x-text-input wire:model="discountReason" id="discount_reason" class="mt-1 block w-full" maxlength="255" />
                    </div>
                    <x-secondary-button type="submit">Appliquer</x-secondary-button>
                </form>
                <x-input-error :messages="array_merge($errors->get('discountAmount'), $errors->get('discountReason'))" />
            </section>

            <div class="space-y-2">
                <button type="button" wire:click="confirm" wire:confirm="Confirmer la vente ? Les stocks seront sortis et la vente ne sera plus modifiable." class="h-14 w-full rounded-xl bg-forest-900 text-base font-semibold text-white shadow-sm transition hover:bg-forest-800 dark:bg-gold-500 dark:text-forest-950 dark:hover:bg-gold-400">Confirmer la vente</button>
                <x-input-error :messages="$errors->get('confirm')" />
                <p class="text-xs text-gray-500 dark:text-gray-400">Les prix des produits sont repris du catalogue au moment de la confirmation.</p>
            </div>
        @endif

        @if ($sale->isConfirmed() || $sale->payments->isNotEmpty())
            {{-- Paiements --}}
            <section>
                <div class="mb-2 flex items-center justify-between">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Paiements</h2>
                    @if ($sale->remainingAmount() > 0)
                        @can('recordPayment', $sale)
                            <x-primary-button type="button" wire:click="openPayment">Encaisser</x-primary-button>
                        @endcan
                    @endif
                </div>
                <ul class="divide-y divide-gray-200 overflow-hidden rounded-xl border border-gray-200 bg-white dark:divide-gray-800 dark:border-gray-800 dark:bg-gray-900">
                    @forelse ($sale->payments as $payment)
                        <li wire:key="payment-{{ $payment->id }}" class="flex items-center gap-4 px-4 py-3">
                            <div class="min-w-0 flex-1">
                                <p class="font-medium">{{ $payment->method->label() }}@if ($payment->reference) · {{ $payment->reference }}@endif</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $payment->date->format('d/m/Y') }}@if ($payment->creator) · {{ $payment->creator->name }}@endif</p>
                            </div>
                            <p class="font-semibold tabular-nums">{{ $fcfa($payment->amount) }}</p>
                            @can('deletePayment', $sale)
                                <x-secondary-button wire:click="deletePayment({{ $payment->id }})" wire:confirm="Supprimer ce paiement ?">Supprimer</x-secondary-button>
                            @endcan
                        </li>
                    @empty
                        <li class="px-4 py-6 text-center text-sm text-gray-500 dark:text-gray-400">Aucun paiement.</li>
                    @endforelse
                </ul>
            </section>
        @endif
    </div>

    @if ($canEdit)
        <x-slide-over wire:model="showHeader" title="Client et date">
            <form wire:submit="saveHeader" class="space-y-5">
                <div>
                    <x-input-label for="h_customer" value="Client" />
                    <x-select-input wire:model="header.customer_id" id="h_customer" class="mt-1 block w-full">
                        <option value="">Vente comptoir (sans client)</option>
                        @foreach ($this->customers as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                        @endforeach
                    </x-select-input>
                </div>
                <div>
                    <x-input-label for="h_date" value="Date" />
                    <x-text-input wire:model="header.date" id="h_date" type="date" max="{{ today()->toDateString() }}" class="mt-1 block w-full" required />
                    <x-input-error :messages="$errors->get('header.date')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="h_notes" value="Notes" />
                    <x-text-input wire:model="header.notes" id="h_notes" class="mt-1 block w-full" maxlength="2000" />
                </div>
                <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                    <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                    <x-primary-button>Enregistrer</x-primary-button>
                </div>
            </form>
        </x-slide-over>
    @endif

    <x-slide-over wire:model="showPayment" title="Encaisser un paiement">
        <form wire:submit="savePayment" class="space-y-5">
            <p class="text-sm text-gray-600 dark:text-gray-300">Reste à payer : <strong>{{ $fcfa($sale->remainingAmount()) }}</strong></p>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <x-input-label for="p_amount" value="Montant (FCFA)" />
                    <x-text-input wire:model="payment.amount" id="p_amount" type="number" inputmode="numeric" min="1" step="1" class="mt-1 block w-full text-lg" required />
                </div>
                <div>
                    <x-input-label for="p_date" value="Date" />
                    <x-text-input wire:model="payment.date" id="p_date" type="date" max="{{ today()->toDateString() }}" class="mt-1 block w-full" required />
                </div>
            </div>
            <x-input-error :messages="array_merge($errors->get('payment.amount'), $errors->get('payment.date'))" class="-mt-3" />
            <div>
                <x-input-label for="p_method" value="Moyen de paiement" />
                <x-select-input wire:model="payment.method" id="p_method" class="mt-1 block w-full">
                    @foreach (\App\Enums\PaymentMethod::cases() as $method)
                        <option value="{{ $method->value }}">{{ $method->label() }}</option>
                    @endforeach
                </x-select-input>
            </div>
            <div>
                <x-input-label for="p_reference" value="Référence (n° de transaction, facultatif)" />
                <x-text-input wire:model="payment.reference" id="p_reference" class="mt-1 block w-full" maxlength="100" />
            </div>
            <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                <x-primary-button>Enregistrer</x-primary-button>
            </div>
        </form>
    </x-slide-over>

    <x-slide-over wire:model="showCancel" title="Annuler la vente">
        <form wire:submit="cancel" class="space-y-5">
            <p class="text-sm text-gray-600 dark:text-gray-300">Les produits reviennent en stock et les animaux redeviennent présents. La vente et son numéro restent dans l'historique. Les paiements doivent avoir été supprimés.</p>
            <div>
                <x-input-label for="cancel_reason" value="Motif" />
                <x-text-input wire:model="cancelReason" id="cancel_reason" class="mt-1 block w-full" maxlength="255" required />
                <x-input-error :messages="$errors->get('cancelReason')" class="mt-2" />
            </div>
            <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                <x-secondary-button type="button" x-on:click="open = false">Fermer</x-secondary-button>
                <x-primary-button>Annuler la vente</x-primary-button>
            </div>
        </form>
    </x-slide-over>
</div>
