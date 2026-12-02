<?php

namespace Database\Factories;

use App\Models\EggCollection;
use App\Models\PoultryBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Collecte brute (sans mouvement de stock) : pour les tests d'affichage et d'autorisation.
 * Les tests de stock passent par EggStockService.
 *
 * @extends Factory<EggCollection>
 */
class EggCollectionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'poultry_batch_id' => PoultryBatch::factory(),
            'date' => now()->toDateString(),
            'collected' => 80,
            'broken' => 2,
            'notes' => null,
        ];
    }
}
