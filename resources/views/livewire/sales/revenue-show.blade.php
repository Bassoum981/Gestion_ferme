@php
    $fcfa = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
    $revenue = $this->revenue;
@endphp
<div>
    <x-sales.header active="revenues" :title="$revenue->number" :subtitle="($revenue->customer?->name ?? 'Sans client').' · '.$revenue->date->format('d/m/Y')">
        <x-slot:actions>
            @can('update', $revenue)
                <x-secondary-button wire:click="edit">Modifier</x-secondary-button>
            @endcan
            @can('cancel', $revenue)
                <x-secondary-button wire:click="openCancel">Annuler la recette</x-secondary-button>
            @endcan
        </x-slot:actions>
    </x-sales.header>

    <div class="mx-auto max-w-4xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        @if ($revenue->isCancelled())
            <p class="rounded-lg bg-accent-50 px-4 py-3 text-sm text-accent-700 dark:bg-accent-900/30 dark:text-accent-300">
                Annulée le {{ $revenue->cancelled_at?->format('d/m/Y') }}@if ($revenue->canceller) par {{ $revenue->canceller->name }}@endif : {{ $revenue->cancel_reason }}
            </p>
        @endif

        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
            <div class="flex flex-wrap items-start justify-between gap-3 px-4 py-4">
                <div class="min-w-0">
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $revenue->kind->label() }}</p>
                    <p class="text-lg font-semibold">{{ $revenue->label }}@if ($revenue->product_id) × {{ $revenue->quantity }}@endif</p>
                    @if ($revenue->product && \App\Services\RevenueService::eggsFor($revenue->product, (int) $revenue->quantity) > 0)
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ number_format(\App\Services\RevenueService::eggsFor($revenue->product, (int) $revenue->quantity), 0, ',', ' ') }} œufs sortis du stock vrac</p>
                    @endif
                    @if ($revenue->animal)
                        <a href="{{ route('livestock.animals.show', $revenue->animal->id) }}" wire:navigate class="text-sm font-medium text-gold-600 hover:underline dark:text-gold-400">Fiche de l'animal →</a>
                    @endif
                    @if ($revenue->target && ! $revenue->animal_id)
                        <p class="text-sm text-gray-500 dark:text-gray-400">Imputée : {{ \App\Services\CostTargetResolver::label($revenue->target) }}</p>
                    @endif
                    @if ($revenue->description)
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $revenue->description }}</p>
                    @endif
                </div>
                @unless ($revenue->isCancelled())
                    <x-badge :color="$revenue->remainingAmount() > 0 ? 'alert' : 'success'">{{ $revenue->paymentStatus()->label() }}</x-badge>
                @endunless
            </div>

            <dl class="space-y-1 border-t border-gray-200 px-4 py-3 text-sm dark:border-gray-800">
                <div class="flex justify-between text-base font-semibold"><dt>Montant dû</dt><dd class="tabular-nums">{{ $fcfa($revenue->amount) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Encaissé</dt><dd class="tabular-nums">{{ $fcfa($revenue->paid_amount) }}</dd></div>
                @unless ($revenue->isCancelled())
                    <div @class(['flex justify-between font-semibold', 'text-accent-600 dark:text-accent-400' => $revenue->remainingAmount() > 0])><dt>Reste dû</dt><dd class="tabular-nums">{{ $fcfa($revenue->remainingAmount()) }}</dd></div>
                @endunless
            </dl>
        </section>

        <section>
            <div class="mb-2 flex items-center justify-between">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Encaissements</h2>
                @if ($revenue->remainingAmount() > 0)
                    @can('recordPayment', $revenue)
                        <x-primary-button type="button" wire:click="openPayment">Encaisser</x-primary-button>
                    @endcan
                @endif
            </div>
            <ul class="divide-y divide-gray-200 overflow-hidden rounded-xl border border-gray-200 bg-white dark:divide-gray-800 dark:border-gray-800 dark:bg-gray-900">
                @forelse ($revenue->payments as $payment)
                    <li wire:key="payment-{{ $payment->id }}" class="flex items-center gap-4 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">{{ $payment->method->label() }}@if ($payment->reference) · {{ $payment->reference }}@endif</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $payment->date->format('d/m/Y') }}@if ($payment->creator) · {{ $payment->creator->name }}@endif</p>
                        </div>
                        <p class="font-semibold tabular-nums">{{ $fcfa($payment->amount) }}</p>
                        @can('deletePayment', $revenue)
                            <x-secondary-button wire:click="deletePayment({{ $payment->id }})" wire:confirm="Supprimer cet encaissement ?">Supprimer</x-secondary-button>
                        @endcan
                    </li>
                @empty
                    <li class="px-4 py-6 text-center text-sm text-gray-500 dark:text-gray-400">Aucun encaissement.</li>
                @endforelse
            </ul>
        </section>

        <p class="text-xs text-gray-500 dark:text-gray-400">Saisie le {{ $revenue->created_at?->format('d/m/Y à H:i') }}@if ($revenue->creator) par {{ $revenue->creator->name }}@endif.</p>
    </div>

    @can('update', $revenue)
        <x-slide-over wire:model="showForm" title="Modifier la recette">
            <form wire:submit="save" class="space-y-5">
                <p class="text-sm text-gray-600 dark:text-gray-300">L'objet et la date ne se modifient pas : en cas d'erreur, annulez la recette et ressaisissez-la.</p>
                <div>
                    <x-input-label for="e_customer" value="Client" />
                    <x-select-input wire:model="form.customer_id" id="e_customer" class="mt-1 block w-full">
                        <option value="">Sans client</option>
                        @foreach ($this->customers as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('form.customer_id')" class="mt-2" />
                </div>
                @if ($revenue->kind === \App\Enums\RevenueKind::Other)
                    <div>
                        <x-input-label for="e_label" value="Libellé" />
                        <x-text-input wire:model="form.label" id="e_label" class="mt-1 block w-full" maxlength="255" />
                        <x-input-error :messages="$errors->get('form.label')" class="mt-2" />
                    </div>
                @endif
                <div>
                    <x-input-label for="e_amount" value="Montant dû (FCFA)" />
                    <x-text-input wire:model="form.amount" id="e_amount" type="number" inputmode="numeric" min="1" step="1" class="mt-1 block w-full text-lg" required />
                    <x-input-error :messages="$errors->get('form.amount')" class="mt-2" />
                </div>
                @if ($revenue->kind !== \App\Enums\RevenueKind::Animal)
                    @include('livewire.sales.partials.revenue-target', ['form' => $form, 'current' => $revenue])
                @endif
                <div>
                    <x-input-label for="e_description" value="Description" />
                    <x-text-input wire:model="form.description" id="e_description" class="mt-1 block w-full" maxlength="2000" />
                </div>
                <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                    <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                    <x-primary-button>Enregistrer</x-primary-button>
                </div>
            </form>
        </x-slide-over>
    @endcan

    <x-slide-over wire:model="showPayment" title="Encaisser">
        <form wire:submit="savePayment" class="space-y-5">
            <p class="text-sm text-gray-600 dark:text-gray-300">Reste dû : <strong>{{ $fcfa($revenue->remainingAmount()) }}</strong></p>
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

    <x-slide-over wire:model="showCancel" title="Annuler la recette">
        <form wire:submit="cancel" class="space-y-5">
            <p class="text-sm text-gray-600 dark:text-gray-300">Les œufs reviennent dans le stock vrac et l'animal redevient présent. La recette et son numéro restent dans le journal. Les encaissements doivent avoir été supprimés.</p>
            <div>
                <x-input-label for="cancel_reason" value="Motif" />
                <x-text-input wire:model="cancelReason" id="cancel_reason" class="mt-1 block w-full" maxlength="255" required />
                <x-input-error :messages="$errors->get('cancelReason')" class="mt-2" />
            </div>
            <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                <x-secondary-button type="button" x-on:click="open = false">Fermer</x-secondary-button>
                <x-primary-button>Annuler la recette</x-primary-button>
            </div>
        </form>
    </x-slide-over>
</div>
