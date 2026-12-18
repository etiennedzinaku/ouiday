<?php

namespace Database\Factories;

use App\Models\SurpriseAmbassador;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SurpriseAmbassador>
 */
class SurpriseAmbassadorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'phone' => '+2289'.fake()->unique()->numerify('#######'),
            'name' => fake()->randomElement(['Kofi', 'Afi', 'Yawa', 'Edem', 'Sena']),
        ];
    }
}
