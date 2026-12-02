<?php

namespace Database\Factories;

use App\Enums\ProductMovementType;
use App\Models\Product;
use App\Models\ProductStockMovement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Mouvement brut : pour les tests d'affichage. Les tests de stock passent par ProductStockService.
 *
 * @extends Factory<ProductStockMovement>
 */
class ProductStockMovementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'date' => now()->toDateString(),
            'type' => ProductMovementType::Adjustment,
            'quantity' => 10,
            'reason' => 'Stock initial',
        ];
    }
}
