<?php

namespace App\Livewire\Forms\Production;

use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Mouvement manuel du stock de produits finis : perte ou ajustement d'inventaire.
 * Quantité toujours positive ; le sens d'un ajustement est un choix explicite.
 */
class ProductStockEntryForm extends Form
{
    public int|string|null $product_id = null;

    public string $date = '';

    public string $direction = 'out';

    public int|string|null $quantity = null;

    public string $reason = '';

    /** 'loss' ou 'adjustment'. Non public : fixé par le composant avant validation. */
    protected string $kind = 'loss';

    public function forKind(string $kind): static
    {
        $this->kind = $kind;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $rules = [
            'product_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
        ];

        if ($this->kind === 'adjustment') {
            $rules['direction'] = ['required', Rule::in(['in', 'out'])];
            $rules['reason'] = ['required', 'string', 'max:255'];
        } else {
            $rules['reason'] = ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return ['product_id' => 'produit', 'date' => 'date', 'direction' => 'sens', 'quantity' => 'quantité', 'reason' => 'motif'];
    }

    public function parsedDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->date) ?: CarbonImmutable::today();
    }

    public function signedQuantity(): int
    {
        return $this->direction === 'in' ? (int) $this->quantity : -(int) $this->quantity;
    }
}
