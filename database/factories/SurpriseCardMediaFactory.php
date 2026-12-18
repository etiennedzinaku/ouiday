<?php

namespace Database\Factories;

use App\Enums\Surprise\MediaKind;
use App\Models\SurpriseCard;
use App\Models\SurpriseCardMedia;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SurpriseCardMedia>
 */
class SurpriseCardMediaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'card_id' => SurpriseCard::factory(),
            'kind' => MediaKind::Photo,
            'path' => 'surprises/'.Str::random(40).'.jpg',
            'mime_type' => 'image/jpeg',
            'position' => 0,
        ];
    }
}
