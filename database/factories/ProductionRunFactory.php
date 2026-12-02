<?php

namespace Database\Factories;

use App\Enums\ProductionRunType;
use App\Models\Product;
use App\Models\ProductionRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Opération brute (sans mouvement) : pour les tests d'affichage et d'autorisation.
 *
 * @extends Factory<ProductionRun>
 */
class ProductionRunFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => ProductionRunType::EggPackaging,
            'product_id' => Product::factory(),
            'species_id' => fn (array $attributes) => Product::query()->findOrFail($attributes['product_id'])->species_id,
            'date' => now()->toDateString(),
            'units' => 10,
            'unit_quantity' => 30,
        ];
    }
}
