@php($fmt = fn ($n) => number_format((int) $n, 0, ',', ' '))
<div>
    <x-production.header active="production" title="Production" subtitle="Œufs vrac → barquettes ; oiseaux d'un lot → boîtes de viande (boîtes entières)." />

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        @can('create', \App\Models\ProductionRun::class)
            <div class="grid grid-cols-2 gap-3">
                <button type="button" wire:click="newRun('packaging')" class="h-14 rounded-xl bg-forest-900 text-base font-semibold text-white shadow-sm transition hover:bg-forest-800 dark:bg-gold-500 dark:text-forest-950 dark:hover:bg-gold-400">Conditionner des œufs</button>
                <button type="button" wire:click="newRun('boxing')" class="h-14 rounded-xl border border-forest-900 text-base font-semibold text-forest-900 transition hover:bg-forest-50 dark:border-gold-500 dark:text-gold-400 dark:hover:bg-gray-800">Abattage et mise en boîtes</button>
            </div>
        @endcan

        <section>
            <h2 class="mb-2 text-sm font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Dernières opérations</h2>
            <ul class="divide-y divide-gray-200 overflow-hidden rounded-xl border border-gray-200 bg-white dark:divide-gray-800 dark:border-gray-800 dark:bg-gray-900">
                @forelse ($this->runs as $run)
                    <li wire:key="run-{{ $run->id }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p @class(['font-medium', 'line-through text-gray-400 dark:text-gray-500' => $run->isCancelled()])>
                                {{ $fmt($run->units) }} × {{ $run->product->label() }}
                            </p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                {{ $run->date->format('d/m/Y') }} · {{ $run->type->label() }}
                                · {{ $fmt($run->rawQuantity()) }} {{ $run->type === \App\Enums\ProductionRunType::EggPackaging ? 'œufs' : 'oiseaux' }}
                                @if ($run->batch) · lot <span class="font-mono">{{ $run->batch->code }}</span>@endif
                                @if ($run->creator) · {{ $run->creator->name }}@endif
                            </p>
                            @if ($run->isCancelled())
                                <p class="text-xs text-accent-600 dark:text-accent-400">Annulée le {{ $run->cancelled_at->format('d/m/Y') }}@if ($run->canceller) par {{ $run->canceller->name }}@endif : {{ $run->cancel_reason }}</p>
                            @endif
                        </div>
                        @if (! $run->isCancelled())
                            @can('cancel', $run)
                                <x-secondary-button wire:click="openCancel({{ $run->id }})">Annuler</x-secondary-button>
                            @endcan
                        @endif
                    </li>
                @empty
                    <li class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">Aucune opération.</li>
                @endforelse
            </ul>
        </section>
    </div>

    @can('create', \App\Models\ProductionRun::class)
        <x-slide-over wire:model="showForm" :title="$kind === 'packaging' ? 'Conditionner des œufs' : 'Abattage et mise en boîtes'">
            <form wire:submit="saveRun" class="space-y-5">
                @if ($kind === 'boxing')
                    <div>
                        <x-input-label for="poultry_batch_id" value="Lot" />
                        <x-select-input wire:model.live="form.poultry_batch_id" id="poultry_batch_id" class="mt-1 block w-full" required>
                            <option value="">Choisir…</option>
                            @foreach ($this->batches as $batch)
                                <option value="{{ $batch->id }}">{{ $batch->code }} — {{ $batch->species->name }}, {{ $fmt($batch->currentCountFromSums()) }} oiseaux</option>
                            @endforeach
                        </x-select-input>
                        <x-input-error :messages="$errors->get('form.poultry_batch_id')" class="mt-2" />
                    </div>
                @endif

                <div>
                    <x-input-label for="product_id" value="Produit" />
                    <x-select-input wire:model.live="form.product_id" id="product_id" class="mt-1 block w-full" required>
                        <option value="">Choisir…</option>
                        @foreach ($kind === 'packaging' ? $this->eggProducts : $this->meatProducts->where('species_id', $selectedBatch?->species_id) as $product)
                            <option value="{{ $product->id }}">{{ $product->label() }}@if ($kind === 'packaging') ({{ $fmt($this->eggStock[$product->species_id] ?? 0) }} œufs en vrac)@endif</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('form.product_id')" class="mt-2" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="date" value="Date" />
                        <x-text-input wire:model="form.date" id="date" type="date" max="{{ today()->toDateString() }}" class="mt-1 block w-full" required />
                        <x-input-error :messages="$errors->get('form.date')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="units" :value="$kind === 'packaging' ? 'Barquettes' : 'Boîtes'" />
                        <x-text-input wire:model.live.debounce.300ms="form.units" id="units" type="number" inputmode="numeric" min="1" step="1" class="mt-1 block w-full text-lg" required />
                    </div>
                </div>
                <x-input-error :messages="$errors->get('form.units')" class="-mt-3" />

                @if ($selectedProduct && (int) $form->units > 0)
                    <p class="rounded-lg bg-gray-50 px-3 py-2 text-sm dark:bg-gray-800">
                        {{ $fmt($form->units) }} × {{ $selectedProduct->packaging->unit_quantity }} =
                        <strong>{{ $fmt((int) $form->units * $selectedProduct->packaging->unit_quantity) }} {{ $kind === 'packaging' ? 'œufs retirés du vrac' : 'oiseaux abattus' }}</strong>
                    </p>
                @endif

                @if ($kind === 'boxing')
                    <p class="text-xs text-gray-500 dark:text-gray-400">Boîtes entières seulement : les oiseaux en trop restent dans le lot.</p>
                @endif

                <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                    <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                    <x-primary-button>Enregistrer</x-primary-button>
                </div>
            </form>
        </x-slide-over>
    @endcan

    <x-slide-over wire:model="showCancel" title="Annuler l'opération">
        <form wire:submit="cancel" class="space-y-5">
            <p class="text-sm text-gray-600 dark:text-gray-300">Les unités produites sont retirées du stock ; les œufs reviennent en vrac ou les oiseaux dans leur lot. L'opération reste dans l'historique.</p>
            <div>
                <x-input-label for="cancel_reason" value="Motif" />
                <x-text-input wire:model="cancelReason" id="cancel_reason" class="mt-1 block w-full" maxlength="255" required />
                <x-input-error :messages="$errors->get('cancelReason')" class="mt-2" />
            </div>
            <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                <x-secondary-button type="button" x-on:click="open = false">Fermer</x-secondary-button>
                <x-primary-button>Annuler l'opération</x-primary-button>
            </div>
        </form>
    </x-slide-over>
</div>
