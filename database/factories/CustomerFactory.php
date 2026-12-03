<?php

namespace Database\Factories;

use App\Enums\CustomerType;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Client '.fake()->unique()->numerify('####'),
            'phone' => fake()->numerify('7# ## ## ##'),
            'type' => CustomerType::Individual,
            'address' => null,
            'notes' => null,
        ];
    }
}
