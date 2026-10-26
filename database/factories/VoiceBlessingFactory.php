<?php

namespace Database\Factories;

use App\Models\VoiceBlessing;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VoiceBlessing>
 */
class VoiceBlessingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'wedding_id' => Wedding::factory(),
            'path' => 'benedictions/test/'.fake()->uuid().'.webm',
            'mime_type' => 'audio/webm',
            'duration' => fake()->numberBetween(5, 60),
            'is_favorite' => false,
        ];
    }
}
