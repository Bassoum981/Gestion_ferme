<?php

namespace Database\Factories;

use App\Models\Packaging;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Packaging>
 */
class PackagingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->randomElement([5, 12, 18, 30]);

        return [
            'name' => "Conditionnement {$quantity} · ".fake()->unique()->numerify('###'),
            'unit_quantity' => $quantity,
        ];
    }
}
