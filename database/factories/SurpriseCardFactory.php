<?php

namespace Database\Factories;

use App\Enums\Surprise\CardStatus;
use App\Enums\Surprise\Occasion;
use App\Models\SurpriseCard;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SurpriseCard>
 */
class SurpriseCardFactory extends Factory
{
    public function definition(): array
    {
        return [
            'occasion' => Occasion::Birthday,
            'theme' => 'ciel-de-lome',
            'recipient_name' => fake()->randomElement(['Afi', 'Kofi', 'Yawa', 'Edem', 'Akossiwa', 'Sena']),
            'age' => fake()->numberBetween(18, 60),
            'timezone' => SurpriseCard::DEFAULT_TIMEZONE,
            'opens_at' => now()->addWeek()->startOfDay(),
        ];
    }

    /** Paiement validé : le lien cadeau fonctionne. */
    public function active(): static
    {
        return $this->state(fn () => [
            'status' => CardStatus::Active,
            'gift_token' => SurpriseCard::generateUniqueToken('gift_token'),
            'activated_at' => now(),
            'price' => 500,
        ]);
    }

    public function opened(?\DateTimeInterface $at = null): static
    {
        return $this->active()->state(fn () => [
            'opens_at' => ($at ?? now())->copy()->subHour(),
            'opened_at' => $at ?? now(),
        ]);
    }
}
