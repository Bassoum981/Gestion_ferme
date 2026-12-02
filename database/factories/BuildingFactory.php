<?php

namespace Database\Factories;

use App\Enums\BuildingType;
use App\Models\Building;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Building>
 */
class BuildingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Bâtiment '.fake()->unique()->numerify('####'),
            'type' => BuildingType::PoultryHouse,
            'capacity' => 500,
        ];
    }
}
