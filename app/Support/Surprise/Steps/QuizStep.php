<?php

namespace App\Support\Surprise\Steps;

use App\Models\SurpriseCard;
use Closure;

/**
 * Quiz « Tu te souviens ? » : 3 questions, chacune avec la bonne réponse
 * (la première) et deux fausses, mélangées sur la carte.
 */
class QuizStep extends BaseStep
{
    public const QUESTIONS = 3;

    public function key(): string
    {
        return 'quiz';
    }

    public function label(): string
    {
        return 'Quiz';
    }

    public function question(): string
    {
        return 'Un quiz « Tu te souviens ? »';
    }

    public function rules(): array
    {
        return [
            'questions' => ['required', 'array', 'size:'.self::QUESTIONS],
            'questions.*.question' => ['required', 'string', 'max:120'],
            'questions.*.answers' => ['required', 'array', 'size:3', $this->distinctAnswers(...)],
            'questions.*.answers.*' => ['required', 'string', 'max:60'],
        ];
    }

    public function messages(): array
    {
        return [
            'questions.*' => 'Remplis les '.self::QUESTIONS.' questions, ou passe cette étape.',
            'questions.*.question.required' => 'Écris chacune des '.self::QUESTIONS.' questions.',
            'questions.*.question.max' => 'Une question ne doit pas dépasser 120 caractères.',
            'questions.*.answers.*.required' => 'Donne la bonne réponse et deux fausses pour chaque question.',
            'questions.*.answers.*.max' => 'Une réponse ne doit pas dépasser 60 caractères.',
        ];
    }

    /** Les trois réponses d'une même question sont différentes (deux questions peuvent partager une réponse). */
    private function distinctAnswers(string $attribute, mixed $answers, Closure $fail): void
    {
        $normalized = array_map(fn ($answer) => mb_strtolower(trim((string) $answer)), (array) $answers);

        if (count(array_unique($normalized)) !== count($normalized)) {
            $fail('Les trois réponses d\'une question doivent être différentes.');
        }
    }

    public function summary(SurpriseCard $card): ?string
    {
        return $this->isFilled($card) ? self::QUESTIONS.' questions' : null;
    }
}
