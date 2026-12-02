<?php

namespace Database\Factories;

use App\Models\Incubator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Incubator>
 */
class IncubatorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Couveuse '.fake()->unique()->numerify('###'),
            'capacity_eggs' => 500,
        ];
    }
}
