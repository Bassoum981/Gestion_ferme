<?php

namespace Database\Factories;

use App\Enums\SpeciesCategory;
use App\Models\Species;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Species>
 */
class SpeciesFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Volaille '.fake()->unique()->numerify('####'),
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'category' => SpeciesCategory::Poultry,
            'incubation_days' => 21,
            'laying_start_weeks' => 20,
            'is_active' => true,
        ];
    }

    public function livestock(): static
    {
        return $this->state(fn () => [
            'name' => 'Ruminant '.fake()->unique()->numerify('####'),
            'code' => null,
            'category' => SpeciesCategory::Livestock,
            'incubation_days' => null,
            'laying_start_weeks' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
