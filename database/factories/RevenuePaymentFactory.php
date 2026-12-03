<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Revenue;
use App\Models\RevenuePayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RevenuePayment>
 */
class RevenuePaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'revenue_id' => Revenue::factory(),
            'date' => today(),
            'amount' => 1000,
            'method' => PaymentMethod::Cash,
            'reference' => null,
        ];
    }
}
