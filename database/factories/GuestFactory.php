<?php

namespace Database\Factories;

use App\Enums\RsvpStatus;
use App\Models\Guest;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guest>
 */
class GuestFactory extends Factory
{
    public function definition(): array
    {
        $firstName = fake()->randomElement(['Afi', 'Koffi', 'Yawa', 'Kodjo', 'Ama', 'Edem', 'Sena', 'Komla', 'Elom', 'Kafui']);
        $lastName = fake()->randomElement(['Mensah', 'Agbodjan', 'Lawson', 'Amouzou', 'Kpodar', 'Ayité', 'Agbeko']);

        return [
            'wedding_id' => Wedding::factory(),
            'full_name' => "{$firstName} {$lastName}",
            'display_name' => $firstName,
            'phone' => '9'.fake()->numerify('#######'),
            'max_companions' => fake()->numberBetween(0, 3),
        ];
    }

    public function confirmed(int $companions = 0): static
    {
        return $this->state(fn () => [
            'rsvp_status' => RsvpStatus::Confirme,
            'companions_count' => $companions,
            'responded_at' => now(),
            'invitation_opened_at' => now(),
        ]);
    }

    public function declined(): static
    {
        return $this->state(fn () => [
            'rsvp_status' => RsvpStatus::Decline,
            'responded_at' => now(),
            'invitation_opened_at' => now(),
        ]);
    }

    public function opened(): static
    {
        return $this->state(fn () => ['invitation_opened_at' => now()]);
    }
}
