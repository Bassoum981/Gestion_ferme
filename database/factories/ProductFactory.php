<?php

namespace Database\Factories;

use App\Enums\ProductType;
use App\Models\Packaging;
use App\Models\Product;
use App\Models\Species;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'species_id' => Species::factory(),
            'type' => ProductType::Eggs,
            'packaging_id' => Packaging::factory(),
            'default_price' => 1500,
            'is_active' => true,
        ];
    }
}
