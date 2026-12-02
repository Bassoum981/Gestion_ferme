<?php

namespace Database\Factories;

use App\Models\Building;
use App\Models\Herd;
use App\Models\Species;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Herd>
 */
class HerdFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Cheptel '.fake()->unique()->numerify('###'),
            'species_id' => Species::factory()->livestock(),
            'building_id' => Building::factory(),
            'notes' => null,
        ];
    }
}
