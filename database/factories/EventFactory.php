<?php

namespace Database\Factories;

use App\Enums\EventType;
use App\Models\Event;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    public function definition(): array
    {
        $type = fake()->randomElement(EventType::cases());

        return [
            'wedding_id' => Wedding::factory(),
            'type' => $type,
            'title' => $type->label(),
            'starts_at' => fake()->dateTimeBetween('+2 months', '+8 months'),
            'venue_name' => fake()->randomElement(['Salle des fêtes', 'Église Saint-Augustin', 'Mairie', 'Domicile familial']),
            'address' => fake()->streetAddress().', Lomé',
            'google_maps_url' => null,
            'dress_code' => null,
        ];
    }
}
