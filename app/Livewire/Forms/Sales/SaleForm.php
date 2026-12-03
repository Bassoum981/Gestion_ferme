<?php

namespace App\Livewire\Forms\Sales;

use App\Models\Sale;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * En-tête d'une vente (brouillon) : client (facultatif = vente comptoir), date, notes.
 */
class SaleForm extends Form
{
    public int|string|null $customer_id = null;

    public string $date = '';

    public string $notes = '';

    public function fillFrom(Sale $sale): void
    {
        $this->customer_id = $sale->customer_id;
        $this->date = $sale->date->toDateString();
        $this->notes = (string) $sale->notes;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return ['customer_id' => 'client', 'date' => 'date', 'notes' => 'notes'];
    }

    public function customerId(): ?int
    {
        return $this->customer_id === null || $this->customer_id === '' ? null : (int) $this->customer_id;
    }

    public function parsedDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->date) ?: CarbonImmutable::today();
    }
}
