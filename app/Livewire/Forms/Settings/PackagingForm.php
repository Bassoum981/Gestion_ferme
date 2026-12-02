<?php

namespace App\Livewire\Forms\Settings;

use App\Models\Packaging;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Formulaire conditionnement : validation centralisée.
 */
class PackagingForm extends Form
{
    public string $name = '';

    public int|string|null $unit_quantity = null;

    /** Identifiant à ignorer pour l'unicité (édition). Non public : jamais envoyé au client. */
    protected ?int $ignoreId = null;

    public function ignoring(?int $id): static
    {
        $this->ignoreId = $id;

        return $this;
    }

    public function fillFrom(Packaging $packaging): void
    {
        $this->name = $packaging->name;
        $this->unit_quantity = $packaging->unit_quantity;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('packagings', 'name')->ignore($this->ignoreId)],
            'unit_quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'name' => 'nom',
            'unit_quantity' => "nombre d'unités",
        ];
    }

    /**
     * @return array{name: string, unit_quantity: int}
     */
    public function toData(): array
    {
        return [
            'name' => $this->name,
            'unit_quantity' => (int) $this->unit_quantity,
        ];
    }
}
