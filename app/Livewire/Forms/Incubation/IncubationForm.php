<?php

namespace App\Livewire\Forms\Incubation;

use App\Enums\SpeciesCategory;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Mise en couveuse : espèce, couveuse, date, nombre d'œufs.
 * Stock d'œufs et place libre dans la couveuse sont vérifiés par IncubationService.
 */
class IncubationForm extends Form
{
    public int|string|null $species_id = null;

    public int|string|null $incubator_id = null;

    public string $set_date = '';

    public int|string|null $eggs_set = null;

    public string $notes = '';

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            // Volaille active, couvable (durée d'incubation) et dotée d'une abréviation (code du futur lot).
            'species_id' => [
                'required', 'integer',
                Rule::exists('species', 'id')
                    ->where('category', SpeciesCategory::Poultry->value)
                    ->where('is_active', true)
                    ->whereNotNull('incubation_days')
                    ->whereNotNull('code')
                    ->whereNull('deleted_at'),
            ],
            'incubator_id' => ['required', 'integer', Rule::exists('incubators', 'id')->whereNull('deleted_at')],
            'set_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'eggs_set' => ['required', 'integer', 'min:1', 'max:1000000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'species_id' => 'espèce',
            'incubator_id' => 'couveuse',
            'set_date' => 'date de mise en couveuse',
            'eggs_set' => 'nombre d\'œufs',
            'notes' => 'note',
        ];
    }

    /**
     * @return array{species_id: int, incubator_id: int, set_date: CarbonImmutable, eggs_set: int, notes: ?string}
     */
    public function toData(): array
    {
        $notes = trim($this->notes);

        return [
            'species_id' => (int) $this->species_id,
            'incubator_id' => (int) $this->incubator_id,
            'set_date' => CarbonImmutable::createFromFormat('!Y-m-d', $this->set_date) ?: CarbonImmutable::today(),
            'eggs_set' => (int) $this->eggs_set,
            'notes' => $notes === '' ? null : $notes,
        ];
    }
}
