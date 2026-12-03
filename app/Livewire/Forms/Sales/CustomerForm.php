<?php

namespace App\Livewire\Forms\Sales;

use App\Enums\CustomerType;
use App\Models\Customer;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Fiche client : validation centralisée.
 */
class CustomerForm extends Form
{
    public string $name = '';

    public string $phone = '';

    public string $type = 'individual';

    public string $address = '';

    public string $notes = '';

    public function fillFrom(Customer $customer): void
    {
        $this->name = $customer->name;
        $this->phone = (string) $customer->phone;
        $this->type = $customer->type->value;
        $this->address = (string) $customer->address;
        $this->notes = (string) $customer->notes;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+ ().-]*$/'],
            'type' => ['required', Rule::enum(CustomerType::class)],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return ['name' => 'nom', 'phone' => 'téléphone', 'type' => 'type', 'address' => 'adresse', 'notes' => 'notes'];
    }

    /**
     * @return array{name: string, phone: ?string, type: CustomerType, address: ?string, notes: ?string}
     */
    public function toData(): array
    {
        return [
            'name' => $this->name,
            'phone' => $this->phone,
            'type' => CustomerType::from($this->type),
            'address' => $this->address,
            'notes' => $this->notes,
        ];
    }
}
