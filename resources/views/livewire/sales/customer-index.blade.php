@php($fcfa = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA')
<div>
    <x-sales.header active="customers" title="Clients">
        <x-slot:actions>
            <x-primary-button type="button" wire:click="create">Ajouter un client</x-primary-button>
        </x-slot:actions>
    </x-sales.header>

    <div class="mx-auto max-w-7xl space-y-4 px-4 py-6 sm:px-6 lg:px-8">
        <x-text-input wire:model.live.debounce.300ms="search" type="search" placeholder="Rechercher un nom ou un téléphone…" class="block w-full sm:w-80" />

        <ul class="divide-y divide-gray-200 overflow-hidden rounded-xl border border-gray-200 bg-white dark:divide-gray-800 dark:border-gray-800 dark:bg-gray-900">
            @forelse ($this->customers as $customer)
                <li wire:key="customer-{{ $customer->id }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ $customer->name }} <x-badge>{{ $customer->type->label() }}</x-badge></p>
                        <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                            @if ($customer->phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $customer->phone) }}" class="hover:underline">{{ $customer->phone }}</a>@endif
                            @if ($customer->address) · {{ $customer->address }}@endif
                        </p>
                    </div>
                    @if ($customer->receivable > 0)
                        <a href="{{ route('revenues.index', ['client' => $customer->id, 'filtre' => 'non-soldees']) }}" wire:navigate class="text-sm font-semibold tabular-nums text-accent-600 hover:underline dark:text-accent-400">Doit {{ $fcfa($customer->receivable) }}</a>
                    @endif
                    <div class="flex items-center gap-2">
                        <a href="{{ route('revenues.index', ['client' => $customer->id]) }}" wire:navigate class="text-xs font-medium text-gold-600 hover:underline dark:text-gold-400">Recettes</a>
                        <x-secondary-button wire:click="edit({{ $customer->id }})">Modifier</x-secondary-button>
                        <x-secondary-button wire:click="archive({{ $customer->id }})" wire:confirm="Archiver le client « {{ $customer->name }} » ?">Archiver</x-secondary-button>
                    </div>
                </li>
            @empty
                <li class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">Aucun client.</li>
            @endforelse
        </ul>
    </div>

    <x-slide-over wire:model="showForm" :title="$editingId ? 'Modifier le client' : 'Nouveau client'">
        <form wire:submit="save" class="space-y-5">
            <div>
                <x-input-label for="name" value="Nom" />
                <x-text-input wire:model="form.name" id="name" class="mt-1 block w-full" maxlength="100" required />
                <x-input-error :messages="$errors->get('form.name')" class="mt-2" />
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <x-input-label for="phone" value="Téléphone" />
                    <x-text-input wire:model="form.phone" id="phone" type="tel" inputmode="tel" class="mt-1 block w-full" maxlength="30" />
                    <x-input-error :messages="$errors->get('form.phone')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="type" value="Type" />
                    <x-select-input wire:model="form.type" id="type" class="mt-1 block w-full">
                        @foreach (\App\Enums\CustomerType::cases() as $type)
                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                        @endforeach
                    </x-select-input>
                </div>
            </div>
            <div>
                <x-input-label for="address" value="Adresse" />
                <x-text-input wire:model="form.address" id="address" class="mt-1 block w-full" maxlength="255" />
            </div>
            <div>
                <x-input-label for="notes" value="Notes" />
                <textarea wire:model="form.notes" id="notes" rows="3" maxlength="2000" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-gold-500 focus:ring-gold-500 dark:border-gray-700 dark:bg-gray-900"></textarea>
            </div>
            <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                <x-primary-button>Enregistrer</x-primary-button>
            </div>
        </form>
    </x-slide-over>
</div>
