<?php

namespace Database\Factories;

use App\Enums\Surprise\LedgerType;
use App\Enums\Surprise\PaymentNetwork;
use App\Models\SurpriseLedgerEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SurpriseLedgerEntry>
 */
class SurpriseLedgerEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => LedgerType::CardPayment,
            'amount' => 500,
            'phone' => '+2289'.fake()->numerify('#######'),
            'network' => PaymentNetwork::Flooz,
            'transaction_id' => strtoupper(fake()->bothify('CI######.####')),
            'status' => 'validated',
        ];
    }
}
