{{-- Champs de la fiche animal (création et modification), formulaire `form`. $mothers, $fathers, $showPrice, $selectedOrigin. --}}
<div class="grid grid-cols-2 gap-4">
    <div>
        <x-input-label for="tag_number" value="N° de boucle" />
        <x-text-input wire:model="form.tag_number" id="tag_number" class="mt-1 block w-full font-mono uppercase" maxlength="30" required />
    </div>
    <div>
        <x-input-label for="name" value="Nom (facultatif)" />
        <x-text-input wire:model="form.name" id="name" class="mt-1 block w-full" maxlength="100" />
    </div>
</div>
<x-input-error :messages="array_merge($errors->get('form.tag_number'), $errors->get('form.name'))" class="-mt-3" />

<div class="grid grid-cols-2 gap-4">
    <div>
        <x-input-label for="sex" value="Sexe" />
        <x-select-input wire:model="form.sex" id="sex" class="mt-1 block w-full">
            @foreach (\App\Enums\Sex::cases() as $sex)
                <option value="{{ $sex->value }}">{{ $sex->label() }}</option>
            @endforeach
        </x-select-input>
    </div>
    <div>
        <x-input-label for="breed" value="Race (facultatif)" />
        <x-text-input wire:model="form.breed" id="breed" class="mt-1 block w-full" maxlength="100" />
    </div>
</div>
<x-input-error :messages="array_merge($errors->get('form.sex'), $errors->get('form.breed'))" class="-mt-3" />

{{-- L'origine décide des dates demandées : un animal acheté a une date d'achat, sa naissance est souvent inconnue. --}}
<div>
    <x-input-label for="origin" value="Origine" />
    <x-select-input wire:model.live="form.origin" id="origin" class="mt-1 block w-full">
        @foreach (\App\Enums\AnimalOrigin::cases() as $case)
            <option value="{{ $case->value }}">{{ $case->label() }}</option>
        @endforeach
    </x-select-input>
    <x-input-error :messages="$errors->get('form.origin')" class="mt-2" />
</div>

@if ($selectedOrigin === 'purchase')
    <div class="grid grid-cols-2 gap-4">
        <div>
            <x-input-label for="purchase_date" value="Date d'achat" />
            <x-text-input wire:model="form.purchase_date" id="purchase_date" type="date" max="{{ today()->toDateString() }}" class="mt-1 block w-full" required />
        </div>
        <div>
            <x-input-label for="birth_date" value="Date de naissance (si connue)" />
            <x-text-input wire:model="form.birth_date" id="birth_date" type="date" max="{{ today()->toDateString() }}" class="mt-1 block w-full" />
        </div>
    </div>
    <x-input-error :messages="array_merge($errors->get('form.purchase_date'), $errors->get('form.birth_date'))" class="-mt-3" />

    @if ($showPrice)
        <div>
            <x-input-label for="purchase_price" value="Prix d'achat (FCFA, facultatif)" />
            <x-text-input wire:model="form.purchase_price" id="purchase_price" type="number" inputmode="numeric" min="0" step="1" class="mt-1 block w-full" />
            <x-input-error :messages="$errors->get('form.purchase_price')" class="mt-2" />
        </div>
    @endif
@else
    <div>
        <x-input-label for="birth_date" value="Date de naissance" />
        <x-text-input wire:model="form.birth_date" id="birth_date" type="date" max="{{ today()->toDateString() }}" class="mt-1 block w-full" required />
        <x-input-error :messages="$errors->get('form.birth_date')" class="mt-2" />
    </div>
@endif

<div class="grid grid-cols-2 gap-4">
    <div>
        <x-input-label for="mother_id" value="Mère (facultatif)" />
        <x-select-input wire:model="form.mother_id" id="mother_id" class="mt-1 block w-full">
            <option value="">—</option>
            @foreach ($mothers as $mother)
                <option value="{{ $mother->id }}">{{ $mother->label() }}</option>
            @endforeach
        </x-select-input>
    </div>
    <div>
        <x-input-label for="father_id" value="Père (facultatif)" />
        <x-select-input wire:model="form.father_id" id="father_id" class="mt-1 block w-full">
            <option value="">—</option>
            @foreach ($fathers as $father)
                <option value="{{ $father->id }}">{{ $father->label() }}</option>
            @endforeach
        </x-select-input>
    </div>
</div>
<x-input-error :messages="array_merge($errors->get('form.mother_id'), $errors->get('form.father_id'))" class="-mt-3" />
