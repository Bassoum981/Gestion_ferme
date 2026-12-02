<?php

namespace Database\Factories;

use App\Enums\EggMovementType;
use App\Models\EggStockMovement;
use App\Models\Species;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EggStockMovement>
 */
class EggStockMovementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'species_id' => Species::factory(),
            'date' => now()->toDateString(),
            'type' => EggMovementType::Adjustment,
            'quantity' => 100,
            'reason' => 'Stock initial',
        ];
    }
}
