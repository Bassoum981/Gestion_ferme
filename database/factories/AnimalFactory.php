<?php

namespace Database\Factories;

use App\Enums\AnimalOrigin;
use App\Enums\AnimalStatus;
use App\Enums\Sex;
use App\Models\Animal;
use App\Models\Herd;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Animal brut : l'espèce suit celle du cheptel.
 *
 * @extends Factory<Animal>
 */
class AnimalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tag_number' => 'ML-'.fake()->unique()->numerify('######'),
            'name' => null,
            'herd_id' => Herd::factory(),
            'species_id' => fn (array $attributes) => Herd::query()->findOrFail($attributes['herd_id'])->species_id,
            'sex' => Sex::Female,
            'breed' => null,
            'birth_date' => now()->subYears(3)->toDateString(),
            'origin' => AnimalOrigin::Purchase,
            'purchase_date' => now()->subYear()->toDateString(),
            'purchase_price' => 250000,
            'status' => AnimalStatus::Active,
        ];
    }

    public function male(): static
    {
        return $this->state(fn () => ['sex' => Sex::Male]);
    }

    public function status(AnimalStatus $status): static
    {
        return $this->state(fn () => ['status' => $status, 'exit_date' => now()->toDateString()]);
    }
}
