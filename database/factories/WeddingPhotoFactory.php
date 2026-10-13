<?php

namespace Database\Factories;

use App\Models\Wedding;
use App\Models\WeddingPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WeddingPhoto>
 */
class WeddingPhotoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'wedding_id' => Wedding::factory(),
            'uploader_name' => fake()->firstName(),
            'path' => 'albums/test/'.fake()->uuid().'.jpg',
            'width' => 1600,
            'height' => 1200,
            'is_hidden' => false,
        ];
    }
}
