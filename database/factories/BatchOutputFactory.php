<?php

namespace Database\Factories;

use App\Enums\BatchOutputType;
use App\Models\BatchOutput;
use App\Models\PoultryBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BatchOutput>
 */
class BatchOutputFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'poultry_batch_id' => PoultryBatch::factory(),
            'date' => now()->toDateString(),
            'type' => BatchOutputType::LiveSale,
            'quantity' => 1,
            'notes' => null,
        ];
    }
}
