@php($animal = $this->animal)
@php($fmt = fn ($n, $d = 0) => number_format((float) $n, $d, ',', ' '))
<div>
    <header class="border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
            <a href="{{ route('livestock.animals.index') }}" wire:navigate class="text-xs font-semibold uppercase tracking-wider text-gold-600 hover:underline dark:text-gold-400">← Animaux</a>
            <div class="mt-1 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="font-mono text-xl font-semibold tracking-tight">{{ $animal->tag_number }}</h1>
                    @if ($animal->name)<span class="text-lg">{{ $animal->name }}</span>@endif
                    <x-badge :color="$animal->isActive() ? 'success' : 'muted'">{{ $animal->status->label() }}</x-badge>
                </div>
                @can('update', $animal)
                    <div class="flex flex-wrap gap-2">
                        <x-secondary-button wire:click="editAnimal">Modifier la fiche</x-secondary-button>
                        @can('delete', $animal)
                            <x-secondary-button wire:click="archiveAnimal" wire:confirm="Archiver la fiche {{ $animal->tag_number }} ? (seulement pour une fiche saisie par erreur)">Archiver</x-secondary-button>
                        @endcan
                    </div>
                @endcan
            </div>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                {{ $animal->species->name }} · {{ $animal->sex->label() }}@if ($animal->breed) · {{ $animal->breed }}@endif
                · {{ $animal->herd->name }} ({{ $animal->herd->building->name }})
                · {{ $animal->origin->label() }}@if ($animal->purchase_date) le {{ $animal->purchase_date->format('d/m/Y') }}@endif
                @if ($animal->birth_date) · né(e) le {{ $animal->birth_date->format('d/m/Y') }} ({{ $animal->age() }})@endif
                @if ($animal->exit_date) · sorti(e) le {{ $animal->exit_date->format('d/m/Y') }}@endif
            </p>
        </div>
    </header>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        {{-- Chiffres clés --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs text-gray-500 dark:text-gray-400">Dernier poids</p>
                <p class="mt-1 text-xl font-semibold tabular-nums">{{ $lastWeighing ? $fmt($lastWeighing->value, 1).' kg' : '—' }}</p>
                @if ($lastWeighing)<p class="text-xs text-gray-500 dark:text-gray-400">le {{ $lastWeighing->date->format('d/m/Y') }}</p>@endif
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs text-gray-500 dark:text-gray-400">GMQ</p>
                <p class="mt-1 text-xl font-semibold tabular-nums">{{ $dailyGain !== null ? $fmt($dailyGain * 1000).' g/j' : '—' }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">première → dernière pesée</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs text-gray-500 dark:text-gray-400">Petits</p>
                <p class="mt-1 text-xl font-semibold tabular-nums">{{ $this->offspring->count() }}</p>
            </div>
            @can('viewPurchasePrice', $animal)
                <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Prix d'achat</p>
                    <p class="mt-1 text-xl font-semibold tabular-nums">{{ $animal->purchase_price !== null ? $fmt($animal->purchase_price).' FCFA' : '—' }}</p>
                </div>
            @endcan
        </div>

        @if ($weightChart)
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <p class="text-sm font-medium">Courbe de poids</p>
                <x-chart :config="$weightChart" wire:key="weight-chart-{{ md5(json_encode($weightChart)) }}" />
            </div>
        @endif

        {{-- Saisie terrain : gros boutons --}}
        @if ($animal->isActive())
            @can('record', $animal)
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    @foreach (array_filter([
                        'weighing' => 'Pesée',
                        'care' => 'Soin',
                        'birth' => $animal->sex === \App\Enums\Sex::Female ? 'Naissance' : null,
                        'transfer' => $this->transferHerds->isNotEmpty() ? 'Transfert' : null,
                        'note' => 'Note',
                        'exit' => 'Mort / abattage',
                    ]) as $kind => $label)
                        <button type="button" wire:click="newEvent('{{ $kind }}')"
                            @class([
                                'h-14 rounded-xl text-base font-semibold transition',
                                'bg-forest-900 text-white shadow-sm hover:bg-forest-800 dark:bg-gold-500 dark:text-forest-950 dark:hover:bg-gold-400' => $kind === 'weighing',
                                'border border-forest-900 text-forest-900 hover:bg-forest-50 dark:border-gold-500 dark:text-gold-400 dark:hover:bg-gray-800' => $kind !== 'weighing' && $kind !== 'exit',
                                'border border-accent-300 text-accent-700 hover:bg-accent-50 dark:border-accent-800 dark:text-accent-400 dark:hover:bg-gray-800' => $kind === 'exit',
                            ])>{{ $label }}</button>
                    @endforeach
                </div>
            @endcan
        @endif

        <div class="grid gap-6 lg:grid-cols-3">
            {{-- Historique --}}
            <section class="lg:col-span-2">
                <h2 class="mb-2 text-sm font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Événements</h2>
                <ul class="divide-y divide-gray-200 overflow-hidden rounded-xl border border-gray-200 bg-white dark:divide-gray-800 dark:border-gray-800 dark:bg-gray-900">
                    @forelse ($this->events as $item)
                        <li wire:key="event-{{ $item->id }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                            <div class="min-w-0 flex-1">
                                <p @class(['font-medium', 'text-accent-700 dark:text-accent-400' => $item->type->isExit()])>
                                    {{ $item->type->label() }}
                                    @if ($item->type === \App\Enums\AnimalEventType::Weighing) · <span class="tabular-nums">{{ $fmt($item->value, 1) }} kg</span>@endif
                                    @if ($item->type === \App\Enums\AnimalEventType::Transfer) · {{ $item->fromHerd?->name }} → {{ $item->toHerd?->name }}@endif
                                    @if ($item->type === \App\Enums\AnimalEventType::Birth && $item->offspring)
                                        · <a href="{{ route('livestock.animals.show', $item->offspring) }}" wire:navigate class="font-mono text-gold-600 hover:underline dark:text-gold-400">{{ $item->offspring->tag_number }}</a>
                                    @endif
                                </p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ $item->date->format('d/m/Y') }}
                                    @if ($item->creator) · {{ $item->creator->name }} @endif
                                    @if ($item->details) · {{ $item->details }} @endif
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                @can('update', $item)
                                    <x-secondary-button wire:click="editEvent({{ $item->id }})">Corriger</x-secondary-button>
                                @endcan
                                @can('delete', $item)
                                    <x-secondary-button wire:click="deleteEvent({{ $item->id }})" wire:confirm="{{ $item->type->isExit() ? 'Annuler cette sortie ? L\'animal redeviendra présent.' : ($item->type === \App\Enums\AnimalEventType::Birth ? 'Annuler cette naissance ? La fiche du petit sera archivée.' : 'Annuler cet événement ?') }}">Annuler</x-secondary-button>
                                @endcan
                            </div>
                        </li>
                    @empty
                        <li class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">Aucun événement.</li>
                    @endforelse
                </ul>
            </section>

            {{-- Généalogie --}}
            <section>
                <h2 class="mb-2 text-sm font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Généalogie</h2>
                <dl class="divide-y divide-gray-200 overflow-hidden rounded-xl border border-gray-200 bg-white text-sm dark:divide-gray-800 dark:border-gray-800 dark:bg-gray-900">
                    @foreach (['Mère' => $animal->mother, 'Père' => $animal->father] as $label => $parent)
                        <div class="flex justify-between gap-3 px-4 py-3">
                            <dt class="text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                            <dd>
                                @if ($parent)
                                    <a href="{{ route('livestock.animals.show', $parent) }}" wire:navigate class="font-mono text-gold-600 hover:underline dark:text-gold-400">{{ $parent->label() }}</a>
                                @else
                                    —
                                @endif
                            </dd>
                        </div>
                    @endforeach
                    <div class="px-4 py-3">
                        <dt class="text-gray-500 dark:text-gray-400">Petits</dt>
                        <dd class="mt-1 flex flex-wrap gap-2">
                            @forelse ($this->offspring as $child)
                                <a href="{{ route('livestock.animals.show', $child) }}" wire:navigate class="font-mono text-gold-600 hover:underline dark:text-gold-400">{{ $child->tag_number }}</a>
                            @empty
                                <span>—</span>
                            @endforelse
                        </dd>
                    </div>
                </dl>
            </section>
        </div>
    </div>

    {{-- Événement : saisie ou correction --}}
    <x-slide-over wire:model="showEventForm" :title="match ($eventKind) {
        'weighing' => 'Pesée',
        'care' => 'Soin',
        'note' => 'Note',
        'exit' => 'Mort / abattage',
        'transfer' => 'Transfert',
        'birth' => 'Naissance',
        default => 'Corriger l\'événement',
    }">
        <form wire:submit="saveEvent" class="space-y-5">
            @if ($eventKind === 'care' || $eventKind === 'exit')
                <div>
                    <x-input-label for="event_type" value="Type" />
                    <x-select-input wire:model="event.type" id="event_type" class="mt-1 block w-full">
                        @foreach ($eventKind === 'care' ? [\App\Enums\AnimalEventType::Vaccination, \App\Enums\AnimalEventType::Treatment] : [\App\Enums\AnimalEventType::Death, \App\Enums\AnimalEventType::Slaughter] as $type)
                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('event.type')" class="mt-2" />
                </div>
            @endif

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <x-input-label for="event_date" value="Date" />
                    <x-text-input wire:model="event.date" id="event_date" type="date" min="{{ $animal->arrivalDate()?->toDateString() }}" max="{{ today()->toDateString() }}" class="mt-1 block w-full" required />
                    <x-input-error :messages="$errors->get('event.date')" class="mt-2" />
                </div>
                @if ($eventKind === 'weighing' || ($eventKind === 'edit' && $event->type === 'weighing'))
                    <div>
                        <x-input-label for="event_value" value="Poids (kg)" />
                        <x-text-input wire:model="event.value" id="event_value" type="number" inputmode="decimal" min="0.1" step="0.1" class="mt-1 block w-full text-lg" required />
                        <x-input-error :messages="$errors->get('event.value')" class="mt-2" />
                    </div>
                @endif
            </div>

            @if ($eventKind === 'transfer')
                <div>
                    <x-input-label for="to_herd_id" value="Cheptel d'arrivée" />
                    <x-select-input wire:model="event.to_herd_id" id="to_herd_id" class="mt-1 block w-full" required>
                        @foreach ($this->transferHerds as $herd)
                            <option value="{{ $herd->id }}">{{ $herd->name }} ({{ $herd->building->name }})</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('event.to_herd_id')" class="mt-2" />
                </div>
            @endif

            @if ($eventKind === 'birth')
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="calf_tag" value="N° de boucle du petit" />
                        <x-text-input wire:model="event.tag_number" id="calf_tag" class="mt-1 block w-full font-mono uppercase" maxlength="30" required />
                        <x-input-error :messages="$errors->get('event.tag_number')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="calf_sex" value="Sexe" />
                        <x-select-input wire:model="event.sex" id="calf_sex" class="mt-1 block w-full">
                            @foreach (\App\Enums\Sex::cases() as $sex)
                                <option value="{{ $sex->value }}">{{ $sex->label() }}</option>
                            @endforeach
                        </x-select-input>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="calf_name" value="Nom (facultatif)" />
                        <x-text-input wire:model="event.name" id="calf_name" class="mt-1 block w-full" maxlength="100" />
                    </div>
                    <div>
                        <x-input-label for="calf_breed" value="Race" />
                        <x-text-input wire:model="event.breed" id="calf_breed" class="mt-1 block w-full" maxlength="100" />
                    </div>
                </div>
                <div>
                    <x-input-label for="calf_father" value="Père (facultatif)" />
                    <x-select-input wire:model="event.father_id" id="calf_father" class="mt-1 block w-full">
                        <option value="">—</option>
                        @foreach ($this->fathers as $father)
                            <option value="{{ $father->id }}">{{ $father->label() }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('event.father_id')" class="mt-2" />
                </div>
            @endif

            <div>
                <x-input-label for="event_details" :value="in_array($eventKind, ['care', 'note'], true) ? ($eventKind === 'care' ? 'Produit / soin' : 'Note') : 'Détail (facultatif)'" />
                <textarea wire:model="event.details" id="event_details" rows="2" maxlength="1000" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-gold-500 focus:ring-gold-500 dark:border-gray-700 dark:bg-gray-900" @if (in_array($eventKind, ['care', 'note'], true)) required @endif></textarea>
                <x-input-error :messages="$errors->get('event.details')" class="mt-2" />
            </div>

            @if ($eventKind === 'exit')
                <p class="text-xs text-gray-500 dark:text-gray-400">La fiche sera close : l'animal ne recevra plus d'événement.</p>
            @endif

            <x-input-error :messages="$errors->get('event.base')" />

            <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                <x-primary-button>Enregistrer</x-primary-button>
            </div>
        </form>
    </x-slide-over>

    @can('update', $animal)
        <x-slide-over wire:model="showAnimalForm" title="Modifier la fiche">
            <form wire:submit="saveAnimal" class="space-y-5">
                @include('livewire.livestock.partials.animal-fields', [
                    'mothers' => $this->mothers,
                    'fathers' => $this->fathers,
                    'showPrice' => auth()->user()->can('viewPurchasePrice', $animal),
                    'selectedOrigin' => $form->origin,
                ])
                <p class="text-xs text-gray-500 dark:text-gray-400">Le cheptel change par un transfert, le statut par un événement.</p>
                <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                    <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                    <x-primary-button>Enregistrer</x-primary-button>
                </div>
            </form>
        </x-slide-over>
    @endcan
</div>
