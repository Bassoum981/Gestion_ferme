<?php

namespace App\Livewire\Forms\Production;

use Carbon\CarbonImmutable;
use Livewire\Form;

/**
 * Opération de production : conditionnement (produit œufs, barquettes) ou mise en boîtes
 * (lot, produit viande, boîtes). Type de produit, espèce, stock et effectif : ProductStockService.
 */
class ProductionRunForm extends Form
{
    public int|string|null $product_id = null;

    public int|string|null $poultry_batch_id = null;

    public string $date = '';

    public int|string|null $units = null;

    /** 'packaging' ou 'boxing'. Non public : fixé par le composant avant validation. */
    protected string $kind = 'packaging';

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
            'units' => ['required', 'integer', 'min:1', 'max:100000'],
        ];

        if ($this->kind === 'boxing') {
            $rules['poultry_batch_id'] = ['required', 'integer'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'product_id' => 'produit',
            'poultry_batch_id' => 'lot',
            'date' => 'date',
            'units' => $this->kind === 'boxing' ? 'nombre de boîtes' : 'nombre de barquettes',
        ];
    }

    public function parsedDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->date) ?: CarbonImmutable::today();
    }
}
