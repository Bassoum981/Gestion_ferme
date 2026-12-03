@php($fcfa = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA')
<div>
    <x-sales.header active="sales" title="Ventes">
        <x-slot:actions>
            <x-primary-button type="button" wire:click="create">Nouvelle vente</x-primary-button>
        </x-slot:actions>
    </x-sales.header>

    <div class="mx-auto max-w-7xl space-y-4 px-4 py-6 sm:px-6 lg:px-8">
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <p class="text-xs text-gray-500 dark:text-gray-400">Créances clients (ventes non soldées)</p>
            <p @class(['mt-1 text-2xl font-semibold tabular-nums', 'text-accent-600 dark:text-accent-400' => $this->receivable > 0])>{{ $fcfa($this->receivable) }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @foreach (\App\Livewire\Sales\SaleIndex::FILTERS as $key => $label)
                <button type="button" wire:click="$set('filter', '{{ $key }}')" @class([
                    'rounded-full px-3 py-1.5 text-sm font-medium transition',
                    'bg-forest-900 text-white dark:bg-gold-500 dark:text-forest-950' => $filter === $key,
                    'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300' => $filter !== $key,
                ])>{{ $label }}</button>
            @endforeach
            <x-text-input wire:model.live.debounce.300ms="search" type="search" placeholder="N° ou client…" class="ml-auto w-full sm:w-64" />
        </div>

        @if ($filteredCustomer)
            <p class="text-sm">Client : <strong>{{ $filteredCustomer->name }}</strong>
                <button type="button" wire:click="$set('customerFilter', 0)" class="ml-2 text-xs font-medium text-gold-600 hover:underline dark:text-gold-400">Tous les clients</button>
            </p>
        @endif

        <ul class="divide-y divide-gray-200 overflow-hidden rounded-xl border border-gray-200 bg-white dark:divide-gray-800 dark:border-gray-800 dark:bg-gray-900">
            @forelse ($this->sales as $sale)
                <li wire:key="sale-{{ $sale->id }}">
                    <a href="{{ route('sales.show', $sale->id) }}" wire:navigate class="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">
                                <span class="font-mono">{{ $sale->reference() }}</span>
                                · {{ $sale->customer?->name ?? 'Vente comptoir' }}
                            </p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $sale->date->format('d/m/Y') }}@if ($sale->creator) · {{ $sale->creator->name }}@endif</p>
                        </div>
                        <div class="text-right">
                            <p @class(['font-semibold tabular-nums', 'line-through text-gray-400' => $sale->status === \App\Enums\SaleStatus::Cancelled])>{{ $fcfa($sale->total_amount) }}</p>
                            @if ($sale->isConfirmed())
                                @if ($sale->remainingAmount() > 0)
                                    <x-badge color="alert">Reste {{ $fcfa($sale->remainingAmount()) }}</x-badge>
                                @else
                                    <x-badge color="success">Payée</x-badge>
                                @endif
                            @else
                                <x-badge :color="$sale->isDraft() ? 'neutral' : 'muted'">{{ $sale->status->label() }}</x-badge>
                            @endif
                        </div>
                    </a>
                </li>
            @empty
                <li class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">Aucune vente.</li>
            @endforelse
        </ul>
    </div>

    <x-slide-over wire:model="showForm" title="Nouvelle vente">
        <form wire:submit="store" class="space-y-5">
            <div>
                <x-input-label for="customer_id" value="Client" />
                <x-select-input wire:model="form.customer_id" id="customer_id" class="mt-1 block w-full">
                    <option value="">Vente comptoir (sans client)</option>
                    @foreach ($this->customers as $customer)
                        <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                    @endforeach
                </x-select-input>
                <x-input-error :messages="$errors->get('form.customer_id')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="date" value="Date" />
                <x-text-input wire:model="form.date" id="date" type="date" max="{{ today()->toDateString() }}" class="mt-1 block w-full" required />
                <x-input-error :messages="$errors->get('form.date')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="notes" value="Notes" />
                <x-text-input wire:model="form.notes" id="notes" class="mt-1 block w-full" maxlength="2000" />
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">La vente est créée en brouillon : ajoutez les lignes, puis confirmez.</p>
            <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                <x-primary-button>Créer le brouillon</x-primary-button>
            </div>
        </form>
    </x-slide-over>
</div>
