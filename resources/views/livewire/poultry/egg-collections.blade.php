@php($isToday = $this->day->isToday())
<div>
    <x-poultry.eggs-header active="collections" title="Collecte d'œufs" subtitle="Une collecte par lot et par jour ; les œufs cassés sont comptés parmi les collectés." />

    <div class="mx-auto max-w-3xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        {{-- Choix du jour --}}
        <div class="flex items-center gap-2">
            <button type="button" wire:click="previousDay" class="h-12 w-12 shrink-0 rounded-xl border border-gray-300 text-lg dark:border-gray-700" aria-label="Jour précédent">←</button>
            <x-text-input wire:model.live="date" type="date" max="{{ today()->toDateString() }}" class="block h-12 w-full text-center" aria-label="Jour" />
            <button type="button" wire:click="nextDay" @disabled($isToday) class="h-12 w-12 shrink-0 rounded-xl border border-gray-300 text-lg disabled:opacity-30 dark:border-gray-700" aria-label="Jour suivant">→</button>
        </div>

        {{-- Totaux du jour --}}
        <div class="grid grid-cols-3 gap-3">
            @foreach ([
                ['Collectés', $this->collections->sum('collected')],
                ['Cassés', $this->collections->sum('broken')],
                ['Lots saisis', $this->collections->count().' / '.$this->batches->count()],
            ] as [$label, $value])
                <div class="rounded-xl border border-gray-200 bg-white p-3 dark:border-gray-800 dark:bg-gray-900">
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $label }}</p>
                    <p class="mt-1 text-lg font-semibold tabular-nums">{{ is_int($value) ? number_format($value, 0, ',', ' ') : $value }}</p>
                </div>
            @endforeach
        </div>

        {{-- Lots de ponte actifs --}}
        <ul class="space-y-3">
            @forelse ($this->batches as $batch)
                @php($collection = $this->collections->get($batch->id))
                @php($canAct = $collection ? auth()->user()->can('update', $collection) : (auth()->user()->can('record', $batch) && $batch->start_date->lte($this->day)))
                <li wire:key="batch-{{ $batch->id }}">
                    <button type="button" @if ($canAct) wire:click="open({{ $batch->id }})" @else disabled @endif
                        @class([
                            'flex w-full items-center gap-4 rounded-xl border bg-white p-4 text-left transition dark:bg-gray-900',
                            'border-forest-300 dark:border-forest-800' => $collection,
                            'border-gray-200 dark:border-gray-800' => ! $collection,
                            'hover:border-gold-500' => $canAct,
                            'cursor-default' => ! $canAct,
                        ])>
                        <div class="min-w-0 flex-1">
                            <p class="font-mono text-sm font-semibold">{{ $batch->code }}</p>
                            <p class="truncate text-sm text-gray-500 dark:text-gray-400">
                                {{ $batch->species->name }} · {{ $batch->building->name }} · {{ number_format($batch->currentCountFromSums(), 0, ',', ' ') }} oiseaux
                            </p>
                        </div>
                        @if ($collection)
                            <div class="text-right">
                                <p class="text-xl font-semibold tabular-nums">{{ number_format($collection->collected, 0, ',', ' ') }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">dont {{ number_format($collection->broken, 0, ',', ' ') }} cassé(s)</p>
                            </div>
                        @elseif ($canAct)
                            <span class="rounded-lg bg-forest-900 px-3 py-2 text-sm font-semibold text-white dark:bg-gold-500 dark:text-forest-950">Saisir</span>
                        @else
                            <x-badge color="muted">Non saisi</x-badge>
                        @endif
                    </button>
                </li>
            @empty
                <li class="rounded-xl border border-dashed border-gray-300 px-4 py-10 text-center text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">
                    Aucun lot de ponte ou de reproduction actif.
                </li>
            @endforelse
        </ul>
    </div>

    <x-slide-over wire:model="showForm" :title="($editingId ? 'Corriger la collecte' : 'Collecte').($editingBatch ? ' · '.$editingBatch->code : '')">
        <form wire:submit="save" class="space-y-5">
            <p class="text-sm text-gray-600 dark:text-gray-300">
                @if ($entryDate)
                    Collecte du {{ \Carbon\CarbonImmutable::parse($entryDate)->format('d/m/Y') }}
                @endif
                @if ($editingBatch)
                    · {{ $editingBatch->species->name }}, {{ number_format($editingBatch->currentCountFromSums(), 0, ',', ' ') }} oiseaux
                @endif
            </p>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <x-input-label for="collected" value="Œufs collectés" />
                    <x-text-input wire:model="form.collected" id="collected" type="number" inputmode="numeric" min="0" step="1" class="mt-1 block w-full text-lg" required autofocus />
                </div>
                <div>
                    <x-input-label for="broken" value="Dont cassés" />
                    <x-text-input wire:model="form.broken" id="broken" type="number" inputmode="numeric" min="0" step="1" class="mt-1 block w-full text-lg" required />
                </div>
            </div>
            <x-input-error :messages="array_merge($errors->get('form.collected'), $errors->get('form.broken'))" class="-mt-3" />

            <div>
                <x-input-label for="notes" value="Note (facultatif)" />
                <textarea wire:model="form.notes" id="notes" rows="2" maxlength="1000" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-gold-500 focus:ring-gold-500 dark:border-gray-700 dark:bg-gray-900"></textarea>
                <x-input-error :messages="$errors->get('form.notes')" class="mt-2" />
            </div>

            @if ($editingId)
                <p class="text-xs text-gray-500 dark:text-gray-400">La correction ajoute au stock la différence avec la saisie précédente (rien n'est effacé).</p>
            @endif

            <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                <x-primary-button>Enregistrer</x-primary-button>
            </div>
        </form>
    </x-slide-over>
</div>
