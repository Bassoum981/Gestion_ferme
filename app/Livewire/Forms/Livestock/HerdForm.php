<?php

namespace App\Livewire\Forms\Livestock;

use App\Enums\SpeciesCategory;
use App\Models\Herd;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Cheptel : nom, espèce de ruminant, bâtiment / parc, notes.
 */
class HerdForm extends Form
{
    public string $name = '';

    public int|string|null $species_id = null;

    public int|string|null $building_id = null;

    public string $notes = '';

    public function fillFrom(Herd $herd): void
    {
        $this->name = $herd->name;
        $this->species_id = $herd->species_id;
        $this->building_id = $herd->building_id;
        $this->notes = $herd->notes ?? '';
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'species_id' => [
                'required', 'integer',
                Rule::exists('species', 'id')
                    ->where('category', SpeciesCategory::Livestock->value)
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
            'building_id' => ['required', 'integer', Rule::exists('buildings', 'id')->whereNull('deleted_at')],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return ['name' => 'nom', 'species_id' => 'espèce', 'building_id' => 'bâtiment', 'notes' => 'notes'];
    }

    /**
     * @return array{name: string, species_id: int, building_id: int, notes: ?string}
     */
    public function toData(): array
    {
        $notes = trim($this->notes);

        return [
            'name' => $this->name,
            'species_id' => (int) $this->species_id,
            'building_id' => (int) $this->building_id,
            'notes' => $notes === '' ? null : $notes,
        ];
    }
}
