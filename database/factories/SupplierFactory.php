<?php

namespace Database\Factories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Fournisseur '.fake()->unique()->numerify('####'),
            'phone' => fake()->numerify('7# ## ## ##'),
            'notes' => null,
        ];
    }
}
