<?php

namespace Database\Factories;

use App\Enums\Surprise\PaymentNetwork;
use App\Models\SurpriseCard;
use App\Models\SurprisePayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SurprisePayment>
 */
class SurprisePaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'card_id' => SurpriseCard::factory(),
            'network' => fake()->randomElement(PaymentNetwork::cases()),
            'transaction_id' => strtoupper(fake()->unique()->bothify('CI######.####.??####')),
            'payer_phone' => '+2289'.fake()->numerify('#######'),
            'amount_expected' => 500,
        ];
    }
}
