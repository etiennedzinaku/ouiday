<?php

namespace Database\Factories;

use App\Enums\WeddingPlan;
use App\Models\Payment;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'wedding_id' => Wedding::factory()->unpaid(),
            'plan' => WeddingPlan::Premium,
            'amount' => WeddingPlan::Premium->price(),
            'currency' => 'XOF',
            'provider' => 'simulation',
            'provider_reference' => 'SIM-'.fake()->unique()->bothify('########'),
            'status' => Payment::PENDING,
        ];
    }
}
