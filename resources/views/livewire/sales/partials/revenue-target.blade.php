{{--
    Imputation facultative d'une recette à un lot ou à un cheptel (marge par lot / cheptel).
    $current : recette en cours de correction (sa cible, devenue inactive, reste proposée).
--}}

<div class="grid grid-cols-2 gap-4">
    <div>
        <x-input-label for="target_type" value="Imputer à" />
        <x-select-input wire:model.live="form.target_type" id="target_type" class="mt-1 block w-full">
            <option value="">Aucune imputation</option>
            @foreach ([\App\Enums\CostTargetType::PoultryBatch, \App\Enums\CostTargetType::Herd] as $type)
                <option value="{{ $type->value }}">{{ $type->label() }}</option>
            @endforeach
        </x-select-input>
    </div>
    @if ($form->target_type !== '')
        <div>
            <x-input-label for="target_id" value="Cible" />
            <x-select-input wire:model="form.target_id" id="target_id" class="mt-1 block w-full" required>
                <option value="">Choisir…</option>
                @foreach ($this->costTargets[$form->target_type] ?? [] as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
                @if ($current && $current->target_type === $form->target_type && ! array_key_exists((int) $current->target_id, $this->costTargets[$form->target_type] ?? []))
                    <option value="{{ $current->target_id }}">{{ \App\Services\CostTargetResolver::label($current->target) }}</option>
                @endif
            </x-select-input>
        </div>
    @endif
</div>
<x-input-error :messages="array_merge($errors->get('form.target_type'), $errors->get('form.target_id'))" class="mt-2" />
