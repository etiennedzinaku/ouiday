<?php

namespace Database\Factories;

use App\Models\Host;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Host>
 */
class HostFactory extends Factory
{
    public function definition(): array
    {
        return [
            'wedding_id' => Wedding::factory(),
            'name' => fake()->randomElement(['Afi, sœur du marié', 'Parents de la mariée', 'Maman Akossiwa', 'Tonton Kodjo']),
        ];
    }
}
