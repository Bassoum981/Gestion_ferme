<?php

namespace Database\Factories;

use App\Enums\BatchOrigin;
use App\Enums\BatchPurpose;
use App\Enums\BatchStatus;
use App\Models\Building;
use App\Models\PoultryBatch;
use App\Models\Species;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PoultryBatch>
 */
class PoultryBatchFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'TST-'.now()->year.'-'.fake()->unique()->numerify('####'),
            'species_id' => Species::factory(),
            'building_id' => Building::factory(),
            'purpose' => BatchPurpose::Laying,
            'origin' => BatchOrigin::Purchase,
            'start_date' => now()->subWeeks(10)->toDateString(),
            'initial_count' => 100,
            'status' => BatchStatus::Active,
        ];
    }

    public function status(BatchStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
