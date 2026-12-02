<?php

namespace App\Livewire\Forms\Poultry;

use App\Enums\BatchPurpose;
use App\Enums\SpeciesCategory;
use App\Models\PoultryBatch;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Formulaire lot de volailles. Le code et le statut ne sont jamais saisis (générés par le service).
 * En modification, l'espèce n'est ni validée ni transmise : elle fonde le code du lot.
 */
class BatchForm extends Form
{
    public int|string|null $species_id = null;

    public int|string|null $building_id = null;

    public string $purpose = 'laying';

    public string $start_date = '';

    public int|string|null $initial_count = null;

    /** Mode modification. Non public : jamais envoyé au client. */
    protected bool $editing = false;

    public function editing(bool $editing = true): static
    {
        $this->editing = $editing;

        return $this;
    }

    public function fillFrom(PoultryBatch $batch): void
    {
        $this->species_id = $batch->species_id;
        $this->building_id = $batch->building_id;
        $this->purpose = $batch->purpose->value;
        $this->start_date = $batch->start_date->toDateString();
        $this->initial_count = $batch->initial_count;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $rules = [
            'building_id' => ['required', 'integer', Rule::exists('buildings', 'id')->whereNull('deleted_at')],
            'purpose' => ['required', Rule::enum(BatchPurpose::class)],
            'start_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'initial_count' => ['required', 'integer', 'min:1', 'max:1000000'],
        ];

        if (! $this->editing) {
            // Volaille active, non archivée, avec une abréviation (préfixe du code de lot).
            $rules['species_id'] = [
                'required', 'integer',
                Rule::exists('species', 'id')
                    ->where('category', SpeciesCategory::Poultry->value)
                    ->where('is_active', true)
                    ->whereNotNull('code')
                    ->whereNull('deleted_at'),
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'species_id' => 'espèce',
            'building_id' => 'bâtiment',
            'purpose' => 'destination',
            'start_date' => 'date de début',
            'initial_count' => 'effectif initial',
        ];
    }

    /**
     * @return array{species_id: int, building_id: int, purpose: BatchPurpose, start_date: CarbonImmutable, initial_count: int}
     */
    public function toCreateData(): array
    {
        return ['species_id' => (int) $this->species_id] + $this->toUpdateData();
    }

    /**
     * @return array{building_id: int, purpose: BatchPurpose, start_date: CarbonImmutable, initial_count: int}
     */
    public function toUpdateData(): array
    {
        return [
            'building_id' => (int) $this->building_id,
            'purpose' => BatchPurpose::from($this->purpose),
            'start_date' => CarbonImmutable::createFromFormat('!Y-m-d', $this->start_date) ?: CarbonImmutable::today(),
            'initial_count' => (int) $this->initial_count,
        ];
    }
}
