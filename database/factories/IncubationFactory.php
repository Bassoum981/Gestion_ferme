<?php

namespace Database\Factories;

use App\Enums\IncubationStatus;
use App\Models\Incubation;
use App\Models\Incubator;
use App\Models\Species;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Incubation brute (sans mouvement de stock) : pour les tests d'affichage et d'autorisation.
 * Les tests de stock et de flux passent par IncubationService.
 *
 * @extends Factory<Incubation>
 */
class IncubationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'species_id' => Species::factory(),
            'incubator_id' => Incubator::factory(),
            'set_date' => now()->subDays(5)->toDateString(),
            'eggs_set' => 100,
            'expected_hatch_date' => now()->addDays(16)->toDateString(),
            'status' => IncubationStatus::Incubating,
            'notes' => null,
        ];
    }
}
