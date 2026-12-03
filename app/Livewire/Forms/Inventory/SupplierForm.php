<?php

namespace App\Livewire\Forms\Inventory;

use App\Models\Supplier;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Fiche fournisseur : validation centralisée.
 */
class SupplierForm extends Form
{
    public string $name = '';

    public string $phone = '';

    public string $notes = '';

    /** Identifiant à ignorer pour l'unicité (édition). Non public : jamais envoyé au client. */
    protected ?int $ignoreId = null;

    public function ignoring(?int $id): static
    {
        $this->ignoreId = $id;

        return $this;
    }

    public function fillFrom(Supplier $supplier): void
    {
        $this->name = $supplier->name;
        $this->phone = (string) $supplier->phone;
        $this->notes = (string) $supplier->notes;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('suppliers', 'name')->ignore($this->ignoreId)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+ ().-]*$/'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return ['name' => 'nom', 'phone' => 'téléphone', 'notes' => 'notes'];
    }

    /**
     * @return array{name: string, phone: ?string, notes: ?string}
     */
    public function toData(): array
    {
        return ['name' => $this->name, 'phone' => $this->phone, 'notes' => $this->notes];
    }
}
