<?php

namespace Database\Factories;

use App\Enums\Surprise\PaymentNetwork;
use App\Models\SurpriseAmbassador;
use App\Models\SurpriseWithdrawal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SurpriseWithdrawal>
 */
class SurpriseWithdrawalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ambassador_id' => SurpriseAmbassador::factory(),
            'amount' => 1000,
            'network' => PaymentNetwork::Flooz,
            'phone' => '+2289'.fake()->numerify('#######'),
        ];
    }
}
