<?php

namespace App\Livewire\Forms\Settings;

use App\Models\Incubator;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Formulaire couveuse : validation centralisée.
 */
class IncubatorForm extends Form
{
    public string $name = '';

    public int|string|null $capacity_eggs = null;

    /** Identifiant à ignorer pour l'unicité (édition). Non public : jamais envoyé au client. */
    protected ?int $ignoreId = null;

    public function ignoring(?int $id): static
    {
        $this->ignoreId = $id;

        return $this;
    }

    public function fillFrom(Incubator $incubator): void
    {
        $this->name = $incubator->name;
        $this->capacity_eggs = $incubator->capacity_eggs;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('incubators', 'name')->ignore($this->ignoreId)],
            'capacity_eggs' => ['required', 'integer', 'min:1', 'max:100000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'name' => 'nom',
            'capacity_eggs' => 'capacité',
        ];
    }

    /**
     * @return array{name: string, capacity_eggs: int}
     */
    public function toData(): array
    {
        return [
            'name' => $this->name,
            'capacity_eggs' => (int) $this->capacity_eggs,
        ];
    }
}
