<x-settings.layout title="Espèces" description="Volailles suivies par lot, ruminants suivis individuellement.">
    <x-slot name="actions">
        <x-primary-button type="button" wire:click="create">Ajouter une espèce</x-primary-button>
    </x-slot>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <ul class="divide-y divide-gray-200 dark:divide-gray-800">
            @forelse ($this->speciesList as $species)
                <li wire:key="species-{{ $species->id }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="font-medium">{{ $species->name }}</span>
                            @if ($species->code)
                                <span class="font-mono text-xs text-gray-500 dark:text-gray-400">{{ $species->code }}</span>
                            @endif
                            <x-badge>{{ $species->category->label() }}</x-badge>
                            @unless ($species->is_active)
                                <x-badge color="muted">Inactive</x-badge>
                            @endunless
                        </div>
                        @if ($species->category === \App\Enums\SpeciesCategory::Poultry)
                            <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                                Incubation : {{ $species->incubation_days ? $species->incubation_days.' jours' : 'non' }}
                                · Ponte : {{ $species->laying_start_weeks ? 'dès '.$species->laying_start_weeks.' semaines' : '—' }}
                            </p>
                        @endif
                    </div>

                    <div class="flex items-center gap-2">
                        <x-secondary-button wire:click="edit({{ $species->id }})">Modifier</x-secondary-button>
                        <x-secondary-button
                            wire:click="archive({{ $species->id }})"
                            wire:confirm="Archiver l'espèce « {{ $species->name }} » ?"
                        >Archiver</x-secondary-button>
                    </div>
                </li>
            @empty
                <li class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                    Aucune espèce pour l'instant.
                </li>
            @endforelse
        </ul>
    </div>

    <x-slide-over wire:model="showForm" :title="$editingId ? 'Modifier l\'espèce' : 'Nouvelle espèce'">
        <form wire:submit="save" class="space-y-5">
            <div>
                <x-input-label for="name" value="Nom" />
                <x-text-input wire:model="form.name" id="name" class="mt-1 block w-full" required maxlength="100" />
                <x-input-error :messages="$errors->get('form.name')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="category" value="Famille" />
                <x-select-input wire:model.live="form.category" id="category" class="mt-1 block w-full">
                    @foreach (\App\Enums\SpeciesCategory::cases() as $category)
                        <option value="{{ $category->value }}">{{ $category->label() }}</option>
                    @endforeach
                </x-select-input>
                <x-input-error :messages="$errors->get('form.category')" class="mt-2" />
            </div>

            @if ($form->category === \App\Enums\SpeciesCategory::Poultry->value)
                <div>
                    <x-input-label for="code" value="Abréviation (3 lettres, préfixe des codes de lot)" />
                    <x-text-input wire:model="form.code" id="code" class="mt-1 block w-28 font-mono uppercase" maxlength="3" placeholder="CAI" />
                    <x-input-error :messages="$errors->get('form.code')" class="mt-2" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="incubation_days" value="Incubation (jours)" />
                        <x-text-input wire:model="form.incubation_days" id="incubation_days" type="number" inputmode="numeric" min="1" max="60" class="mt-1 block w-full" />
                        <x-input-error :messages="$errors->get('form.incubation_days')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="laying_start_weeks" value="Ponte dès (semaines)" />
                        <x-text-input wire:model="form.laying_start_weeks" id="laying_start_weeks" type="number" inputmode="numeric" min="1" max="104" class="mt-1 block w-full" />
                        <x-input-error :messages="$errors->get('form.laying_start_weeks')" class="mt-2" />
                    </div>
                </div>
                <p class="-mt-2 text-xs text-gray-500 dark:text-gray-400">Sans durée d'incubation, l'espèce ne pourra pas être mise en couveuse.</p>
            @endif

            <label class="flex items-center gap-3">
                <input type="checkbox" wire:model="form.is_active" class="h-5 w-5 rounded border-gray-300 text-forest-700 focus:ring-gold-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gold-500">
                <span class="text-sm">Active (proposée dans les listes de saisie)</span>
            </label>

            <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                <x-secondary-button type="button" x-on:click="open = false">Annuler</x-secondary-button>
                <x-primary-button>Enregistrer</x-primary-button>
            </div>
        </form>
    </x-slide-over>
</x-settings.layout>
