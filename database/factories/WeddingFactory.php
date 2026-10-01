<?php

namespace Database\Factories;

use App\Enums\WeddingTheme;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Wedding>
 */
class WeddingFactory extends Factory
{
    public function definition(): array
    {
        $date = fake()->dateTimeBetween('+2 months', '+8 months');

        return [
            'user_id' => User::factory(),
            'bride_name' => fake()->randomElement(['Ella', 'Afi', 'Yawa', 'Akossiwa', 'Sena', 'Dela', 'Esi']),
            'groom_name' => fake()->randomElement(['Kossi', 'Kodjo', 'Komla', 'Edem', 'Mawuli', 'Elom', 'Yao']),
            'wedding_date' => $date,
            'theme' => fake()->randomElement(WeddingTheme::cases()),
            'welcome_message' => 'Nous avons la joie de vous convier à notre mariage.',
            'love_story' => null,
            'rsvp_deadline' => (clone $date)->modify('-14 days'),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    /** Date limite de réponse dépassée. */
    public function rsvpClosed(): static
    {
        return $this->state(fn () => ['rsvp_deadline' => now()->subDay()]);
    }
}
