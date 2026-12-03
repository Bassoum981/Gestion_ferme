<?php

namespace Database\Factories;

use App\Enums\RevenueKind;
use App\Models\Revenue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Recette « autre » sans effet de bord. Les recettes produit / animal se créent par
 * RevenueService dans les tests (stock d'œufs, statut de l'animal).
 *
 * @extends Factory<Revenue>
 */
class RevenueFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => 'REC-'.now()->year.'-'.fake()->unique()->numerify('9####'),
            'date' => today(),
            'customer_id' => null,
            'kind' => RevenueKind::Other,
            'label' => 'Vente diverse',
            'amount' => 10000,
            'paid_amount' => 0,
        ];
    }
}
