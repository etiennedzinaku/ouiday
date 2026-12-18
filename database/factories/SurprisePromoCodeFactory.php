<?php

namespace Database\Factories;

use App\Models\SurpriseAmbassador;
use App\Models\SurprisePromoCode;
use App\Support\Surprise\AmbassadorCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SurprisePromoCode>
 */
class SurprisePromoCodeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fn (array $attributes) => AmbassadorCode::generate('Kofi'),
            'ambassador_id' => SurpriseAmbassador::factory(),
            'is_active' => true,
        ];
    }

    /** Code maison, sans ambassadeur ni commission. */
    public function house(string $code = 'NOEL'): static
    {
        return $this->state(fn () => ['code' => $code, 'ambassador_id' => null]);
    }
}
