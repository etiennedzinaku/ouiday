<?php

namespace Database\Factories;

use App\Models\SeatingTable;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SeatingTable>
 */
class SeatingTableFactory extends Factory
{
    public function definition(): array
    {
        return [
            'wedding_id' => Wedding::factory(),
            'name' => fake()->unique()->randomElement(['Baobab', 'Iroko', 'Fromager', 'Néré', 'Karité', 'Teck', 'Palmier', 'Flamboyant']),
            'capacity' => 10,
            'shape' => 'round',
            'pos_x' => fake()->numberBetween(100, 900),
            'pos_y' => fake()->numberBetween(100, 900),
        ];
    }
}
