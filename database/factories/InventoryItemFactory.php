<?php

namespace Database\Factories;

use App\Models\ExpenseCategory;
use App\Models\InventoryItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryItem>
 */
class InventoryItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Intrant '.fake()->unique()->numerify('####'),
            'unit' => 'kg',
            'alert_threshold' => null,
            'expense_category_id' => ExpenseCategory::factory(),
            'is_active' => true,
        ];
    }
}
