<?php

namespace App\Livewire\Forms\Settings;

use App\Enums\ProductType;
use App\Enums\SpeciesCategory;
use App\Models\Product;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Formulaire produit : validation des champs. Les règles croisées (doublon, identité figée,
 * espèce volaille) sont revérifiées par ProductService.
 */
class ProductForm extends Form
{
    public int|string|null $species_id = null;

    public string $type = 'eggs';

    public int|string|null $packaging_id = null;

    public int|string|null $default_price = null;

    public bool $is_active = true;

    public function fillFrom(Product $product): void
    {
        $this->species_id = $product->species_id;
        $this->type = $product->type->value;
        $this->packaging_id = $product->packaging_id;
        $this->default_price = $product->default_price;
        $this->is_active = $product->is_active;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'species_id' => [
                'required', 'integer',
                Rule::exists('species', 'id')
                    ->where('category', SpeciesCategory::Poultry->value)
                    ->whereNull('deleted_at'),
            ],
            'type' => ['required', Rule::enum(ProductType::class)],
            'packaging_id' => ['required', 'integer', Rule::exists('packagings', 'id')->whereNull('deleted_at')],
            // FCFA entier : pas de décimales.
            'default_price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'species_id' => 'espèce',
            'type' => 'type',
            'packaging_id' => 'conditionnement',
            'default_price' => 'prix',
        ];
    }

    /**
     * @return array{species_id: int, type: ProductType, packaging_id: int, default_price: int, is_active: bool}
     */
    public function toData(): array
    {
        return [
            'species_id' => (int) $this->species_id,
            'type' => ProductType::from($this->type),
            'packaging_id' => (int) $this->packaging_id,
            'default_price' => (int) $this->default_price,
            'is_active' => $this->is_active,
        ];
    }
}
