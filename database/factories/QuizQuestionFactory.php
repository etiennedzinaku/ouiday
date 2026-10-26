<?php

namespace Database\Factories;

use App\Models\QuizQuestion;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuizQuestion>
 */
class QuizQuestionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'wedding_id' => Wedding::factory(),
            'position' => 0,
            'question' => 'Où se sont-ils rencontrés ?',
            'choices' => ['À l\'église', 'À l\'université', 'Au marché', 'Chez des amis'],
            'correct_choice' => 1,
        ];
    }
}
