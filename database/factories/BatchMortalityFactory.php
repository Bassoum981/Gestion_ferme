<?php

namespace Database\Factories;

use App\Models\BatchMortality;
use App\Models\PoultryBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BatchMortality>
 */
class BatchMortalityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'poultry_batch_id' => PoultryBatch::factory(),
            'date' => now()->toDateString(),
            'quantity' => 1,
            'cause' => null,
            'notes' => null,
        ];
    }
}
