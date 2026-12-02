<?php

namespace App\Livewire\Forms\Settings;

use App\Enums\BuildingType;
use App\Models\Building;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Formulaire bâtiment : validation centralisée.
 */
class BuildingForm extends Form
{
    public string $name = '';

    public string $type = 'poultry_house';

    public int|string|null $capacity = null;

    /** Identifiant à ignorer pour l'unicité (édition). Non public : jamais envoyé au client. */
    protected ?int $ignoreId = null;

    public function ignoring(?int $id): static
    {
        $this->ignoreId = $id;

        return $this;
    }

    public function fillFrom(Building $building): void
    {
        $this->name = $building->name;
        $this->type = $building->type->value;
        $this->capacity = $building->capacity;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('buildings', 'name')->ignore($this->ignoreId)],
            'type' => ['required', Rule::enum(BuildingType::class)],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'name' => 'nom',
            'type' => 'type',
            'capacity' => 'capacité',
        ];
    }

    /**
     * @return array{name: string, type: BuildingType, capacity: ?int}
     */
    public function toData(): array
    {
        return [
            'name' => $this->name,
            'type' => BuildingType::from($this->type),
            'capacity' => ($this->capacity === null || $this->capacity === '') ? null : (int) $this->capacity,
        ];
    }
}
