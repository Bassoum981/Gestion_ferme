<?php

namespace Database\Factories;

use App\Enums\InventoryMovementType;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pour les tests de lecture seulement : les mouvements réels passent par InventoryService.
 *
 * @extends Factory<InventoryMovement>
 */
class InventoryMovementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inventory_item_id' => InventoryItem::factory(),
            'date' => now()->toDateString(),
            'type' => InventoryMovementType::Adjustment,
            'quantity' => '10.000',
            'value' => 0,
            'reason' => 'Stock initial',
        ];
    }
}
