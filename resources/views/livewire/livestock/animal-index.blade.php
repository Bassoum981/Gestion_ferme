<div>
    <x-livestock.header active="animals" title="Animaux" subtitle="Bovins, ovins… suivis individuellement par n° de boucle.">
        @can('create', \App\Models\Animal::class)
            <x-slot:actions>
                <x-primary-button type="button" wire:click="create">Nouvel animal</x-primary-button>
            </x-slot:actions>
        @endcan
        <x-slot:filters>
            <div class="grid gap-3 sm:grid-cols-3">
                <x-text-input wire:model.live.debounce.300ms="search" type="search" placeholder="N° de boucle ou nom…" class="block w-full" aria-label="Rechercher" />
                <x-select-input wire:model.live="herdFilter" class="block w-full" aria-label="Cheptel">
                    <option value="0">Tous les cheptels</option>
                    @foreach ($this->herds as $herd)
                        <option value="{{ $herd->id }}">{{ $herd->name }} ({{ $herd->species->name }})</option>
                    @endforeach
                </x-select-input>
                <x-select-input wire:model.live="status" class="block w-full" aria-label="Statut">
                    @foreach (\App\Enums\AnimalStatus::cases() as $case)
                        <option value="{{ $case->value }}">{{ $case->label() }}s</option>
                    @endforeach
                    <option value="">Tous</option>
                </x-select-input>
            </div>
        </x-slot:filters>
    </x-livestock.header>

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <p class="mb-3 text-sm text-gray-500 dark:text-gray-400">{{ $this->animals->count() }} animal(aux)</p>
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
            <ul class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($this->animals as $animal)
                    <li wire:key="animal-{{ $animal->id }}">
                        <a href="{{ route('livestock.animals.show', $animal) }}" wire:navigate class="flex items-center gap-4 px-4 py-3 transition hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <div class="min-w-0 flex-1">
                                <p class="font-medium"><span class="font-mono">{{ $animal->tag_number }}</span>@if ($animal->name) · {{ $animal->name }}@endif</p>
                                <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                                    {{ $animal->species->name }} · {{ $animal->sex->label() }} · {{ $animal->herd->name }}@if ($animal->age()) · {{ $animal->age() }}@endif
                                </p>
                            </div>
                            <x-badge :color="$animal->isActive() ? 'success' : 'muted'">{{ $animal->status->label() }}</x-badge>
                        </a>
                    </li>
                @empty
                    <li class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">Aucun animal pour ces filtres.</li>
                @endforelse
            </ul>
        </div>
    </div>

    @can('create', \App\Models\Animal::class)
        <x-slide-over wire:model="showForm" title="Nouvel animal">
            <form wire:submit="save" class="space-y-5">
                <div>
                    <x-input-label for="herd_id" value="Cheptel" />
                    <x-select-input wire:model.live="form.herd_id" id="herd_id" class="mt-1 block w-full" required>
                        <option value="">Choisir…</option>
                        @foreach ($this->herds as $herd)
                            <option value="{{ $herd->id }}">{{ $herd->name }} ({{ $herd->species->name }})</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('form.herd_id')" class="mt-2" />
                </div>

                @include('livewire.livestock.partials.animal-fields', [
                    'mothers' => $this->mothers,
                    'fathers' => $this->fathers,
                    'showPrice' => auth()->user()->can(\App\Enums\Permission::FinanceView->value),
                    'selectedOrigin' => $form->origin,
                ])

                <p class="text-xs text-gray-500 dark:text-gray-400">L'espèce est celle du cheptel. Un petit né à la ferme s'enregistre plutôt par l'événement « Naissance » sur la fiche de sa mère.</p>

                <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                    <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                    <x-primary-button>Enregistrer</x-primary-button>
                </div>
            </form>
        </x-slide-over>
    @endcan
</div>
