@php($batch = $this->batch)
<div>
    <header class="border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
            <a href="{{ route('poultry.batches.index') }}" wire:navigate class="text-xs font-semibold uppercase tracking-wider text-gold-600 hover:underline dark:text-gold-400">← Lots de volailles</a>
            <div class="mt-1 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="font-mono text-xl font-semibold tracking-tight">{{ $batch->code }}</h1>
                    <x-badge :color="$batch->isActive() ? 'success' : 'muted'">{{ $batch->status->label() }}</x-badge>
                </div>
                @if ($batch->isActive())
                    <div class="flex flex-wrap gap-2">
                        @can('update', $batch)
                            <x-secondary-button wire:click="editBatch">Modifier</x-secondary-button>
                        @endcan
                        @can('changeStatus', $batch)
                            <x-secondary-button wire:click="openCull">Réformer</x-secondary-button>
                            <x-secondary-button wire:click="close" wire:confirm="Clôturer le lot {{ $batch->code }} ? Il ne recevra plus aucune saisie.">Clôturer</x-secondary-button>
                        @endcan
                    </div>
                @endif
            </div>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                {{ $batch->species->name }} · {{ $batch->building->name }} · {{ $batch->purpose->label() }} ·
                @if ($batch->incubation_id && auth()->user()->can('view', $batch->incubation))
                    <a href="{{ route('incubation.show', $batch->incubation_id) }}" wire:navigate class="text-gold-600 hover:underline dark:text-gold-400">{{ $batch->origin->label() }}</a>
                @else
                    {{ $batch->origin->label() }}
                @endif
                · depuis le {{ $batch->start_date->format('d/m/Y') }} ({{ $batch->ageInWeeks() }} sem.)
            </p>
        </div>
    </header>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        {{-- Chiffres clés --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ([
                ['Effectif courant', number_format($this->currentCount, 0, ',', ' ')],
                ['Effectif initial', number_format($batch->initial_count, 0, ',', ' ')],
                ['Mortalité cumulée', number_format($this->mortalities->sum('quantity'), 0, ',', ' ').' ('.number_format($this->mortalityRate, 1, ',', ' ').' %)'],
                ['Sorties', number_format($this->outputs->sum('quantity'), 0, ',', ' ')],
            ] as [$label, $value])
                <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $label }}</p>
                    <p class="mt-1 text-xl font-semibold tabular-nums">{{ $value }}</p>
                </div>
            @endforeach
        </div>

        {{-- Saisie terrain : gros boutons --}}
        @if ($batch->isActive())
            @can('record', $batch)
                <div class="grid grid-cols-2 gap-3">
                    <button type="button" wire:click="newEntry('mortality')" class="h-14 rounded-xl bg-forest-900 text-base font-semibold text-white shadow-sm transition hover:bg-forest-800 dark:bg-gold-500 dark:text-forest-950 dark:hover:bg-gold-400">+ Mortalité</button>
                    <button type="button" wire:click="newEntry('output')" class="h-14 rounded-xl border border-forest-900 text-base font-semibold text-forest-900 transition hover:bg-forest-50 dark:border-gold-500 dark:text-gold-400 dark:hover:bg-gray-800">+ Sortie</button>
                </div>
            @endcan
            @can(\App\Enums\Permission::ProductionRecord->value)
                <p class="text-right text-sm">
                    <a href="{{ route('production.index', ['lot' => $batch->id]) }}" wire:navigate class="font-medium text-gold-600 hover:underline dark:text-gold-400">Abattage et mise en boîtes →</a>
                </p>
            @endcan
        @endif

        {{-- Historique --}}
        <div class="grid gap-6 lg:grid-cols-2">
            @foreach ([
                ['kind' => 'mortality', 'title' => 'Mortalités', 'entries' => $this->mortalities],
                ['kind' => 'output', 'title' => 'Sorties', 'entries' => $this->outputs],
            ] as $section)
                <section>
                    <h2 class="mb-2 text-sm font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ $section['title'] }}</h2>
                    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
                        <ul class="divide-y divide-gray-200 dark:divide-gray-800">
                            @forelse ($section['entries'] as $entry)
                                <li wire:key="{{ $section['kind'] }}-{{ $entry->id }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                                    <div class="min-w-0 flex-1">
                                        <p class="font-medium">
                                            <span class="tabular-nums">{{ number_format($entry->quantity, 0, ',', ' ') }}</span>
                                            @if ($entry instanceof \App\Models\BatchOutput)
                                                · {{ $entry->type->label() }}
                                            @elseif ($entry->cause)
                                                · {{ $entry->cause }}
                                            @endif
                                        </p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ $entry->date->format('d/m/Y') }}
                                            @if ($entry->creator) · {{ $entry->creator->name }} @endif
                                            @if ($entry->notes) · {{ $entry->notes }} @endif
                                        </p>
                                    </div>
                                    @if ($batch->isActive())
                                        <div class="flex items-center gap-2">
                                            @can('update', $entry)
                                                <x-secondary-button wire:click="editEntry('{{ $section['kind'] }}', {{ $entry->id }})">Corriger</x-secondary-button>
                                            @endcan
                                            @can('delete', $entry)
                                                <x-secondary-button wire:click="deleteEntry('{{ $section['kind'] }}', {{ $entry->id }})" wire:confirm="Supprimer cette saisie ?">Supprimer</x-secondary-button>
                                            @endcan
                                        </div>
                                    @endif
                                </li>
                            @empty
                                <li class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">Aucune saisie.</li>
                            @endforelse
                        </ul>
                    </div>
                </section>
            @endforeach
        </div>
    </div>

    {{-- Saisie mortalité / sortie --}}
    <x-slide-over wire:model="showEntryForm" :title="($editingEntryId ? 'Corriger ' : 'Nouvelle ').($entryKind === 'mortality' ? 'mortalité' : 'sortie')">
        <form wire:submit="saveEntry" class="space-y-5">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <x-input-label for="entry_date" value="Date" />
                    <x-text-input wire:model="entry.date" id="entry_date" type="date" min="{{ $batch->start_date->toDateString() }}" max="{{ today()->toDateString() }}" class="mt-1 block w-full" required />
                    <x-input-error :messages="$errors->get('entry.date')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="entry_quantity" value="Nombre d'oiseaux" />
                    <x-text-input wire:model="entry.quantity" id="entry_quantity" type="number" inputmode="numeric" min="1" step="1" class="mt-1 block w-full text-lg" required />
                </div>
            </div>
            <x-input-error :messages="$errors->get('entry.quantity')" class="-mt-3" />

            @if ($entryKind === 'mortality')
                <div>
                    <x-input-label for="entry_cause" value="Cause (facultatif)" />
                    <x-text-input wire:model="entry.cause" id="entry_cause" class="mt-1 block w-full" maxlength="255" placeholder="Chaleur, maladie, prédateur…" />
                    <x-input-error :messages="$errors->get('entry.cause')" class="mt-2" />
                </div>
            @else
                <div>
                    <x-input-label for="entry_type" value="Type de sortie" />
                    <x-select-input wire:model="entry.type" id="entry_type" class="mt-1 block w-full">
                        @foreach (array_filter(\App\Enums\BatchOutputType::cases(), fn ($case) => $case !== \App\Enums\BatchOutputType::Slaughter) as $type)
                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('entry.type')" class="mt-2" />
                </div>
            @endif

            <div>
                <x-input-label for="entry_notes" value="Note (facultatif)" />
                <textarea wire:model="entry.notes" id="entry_notes" rows="2" maxlength="1000" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-gold-500 focus:ring-gold-500 dark:border-gray-700 dark:bg-gray-900"></textarea>
                <x-input-error :messages="$errors->get('entry.notes')" class="mt-2" />
            </div>

            <p class="text-xs text-gray-500 dark:text-gray-400">Effectif courant : {{ number_format($this->currentCount, 0, ',', ' ') }} oiseau(x).</p>

            <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                <x-primary-button>Enregistrer</x-primary-button>
            </div>
        </form>
    </x-slide-over>

    @can('update', $batch)
        <x-slide-over wire:model="showBatchForm" title="Modifier le lot">
            <form wire:submit="saveBatch" class="space-y-5">
                <div>
                    <x-input-label for="building_id" value="Bâtiment" />
                    <x-select-input wire:model="form.building_id" id="building_id" class="mt-1 block w-full" required>
                        @foreach ($this->buildings as $building)
                            <option value="{{ $building->id }}">{{ $building->name }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('form.building_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="purpose" value="Destination" />
                    <x-select-input wire:model="form.purpose" id="purpose" class="mt-1 block w-full">
                        @foreach (\App\Enums\BatchPurpose::cases() as $purpose)
                            <option value="{{ $purpose->value }}">{{ $purpose->label() }}</option>
                        @endforeach
                    </x-select-input>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="start_date" value="Date de début" />
                        <x-text-input wire:model="form.start_date" id="start_date" type="date" max="{{ today()->toDateString() }}" class="mt-1 block w-full" required />
                        <x-input-error :messages="$errors->get('form.start_date')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="initial_count" value="Effectif initial" />
                        <x-text-input wire:model="form.initial_count" id="initial_count" type="number" inputmode="numeric" min="1" class="mt-1 block w-full" required :disabled="$batch->incubation_id !== null" />
                    </div>
                </div>
                <x-input-error :messages="$errors->get('form.initial_count')" class="-mt-3" />
                @if ($batch->incubation_id)
                    <p class="-mt-3 text-xs text-gray-500 dark:text-gray-400">Lot issu d'une éclosion : l'effectif initial se corrige depuis l'incubation.</p>
                @endif

                <p class="text-xs text-gray-500 dark:text-gray-400">L'espèce n'est pas modifiable : elle détermine le code du lot.</p>

                <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                    <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                    <x-primary-button>Enregistrer</x-primary-button>
                </div>
            </form>
        </x-slide-over>
    @endcan

    @can('changeStatus', $batch)
        <x-slide-over wire:model="showCullForm" title="Réformer le lot">
            <form wire:submit="cull" class="space-y-5">
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    Les {{ number_format($this->currentCount, 0, ',', ' ') }} oiseau(x) restants seront sortis en « réforme » et le lot ne recevra plus de saisie.
                </p>
                <div>
                    <x-input-label for="cull_date" value="Date de réforme" />
                    <x-text-input wire:model="cullDate" id="cull_date" type="date" min="{{ $batch->start_date->toDateString() }}" max="{{ today()->toDateString() }}" class="mt-1 block w-full" required />
                    <x-input-error :messages="$errors->get('cullDate')" class="mt-2" />
                </div>
                <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                    <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                    <x-primary-button>Réformer</x-primary-button>
                </div>
            </form>
        </x-slide-over>
    @endcan
</div>
