<?php

namespace App\Livewire\Forms\Sales;

use App\Enums\PaymentMethod;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Encaissement : le plafond (reste dû) et la date minimale sont contrôlés par RevenueService.
 */
class PaymentForm extends Form
{
    public string $date = '';

    public int|string|null $amount = null;

    public string $method = 'cash';

    public string $reference = '';

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000000'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return ['date' => 'date', 'amount' => 'montant', 'method' => 'moyen de paiement', 'reference' => 'référence'];
    }

    public function parsedDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->date) ?: CarbonImmutable::today();
    }
}
