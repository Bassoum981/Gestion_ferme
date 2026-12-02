<?php

namespace Database\Factories;

use App\Enums\AnimalEventType;
use App\Models\Animal;
use App\Models\AnimalEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Événement brut (sans effet sur la fiche) : pour l'affichage et les autorisations.
 *
 * @extends Factory<AnimalEvent>
 */
class AnimalEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'animal_id' => Animal::factory(),
            'date' => now()->toDateString(),
            'type' => AnimalEventType::Weighing,
            'value' => 250.5,
            'details' => null,
        ];
    }
}
