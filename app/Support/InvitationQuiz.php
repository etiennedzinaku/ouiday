<?php

namespace App\Support;

use App\Enums\QuizMode;
use App\Models\Guest;
use App\Models\QuizAnswer;
use App\Models\QuizQuestion;
use App\Models\Wedding;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Le quiz « Connaissez-vous les mariés ? » en bas de l'invitation, avant le
 * mariage. Les invités répondent une seule fois, sans jamais voir les bonnes
 * réponses ni leur score (ils pourraient se les passer) : seul le couple
 * découvre qui le connaît le mieux.
 */
class InvitationQuiz
{
    /** Le quiz est proposé sur l'invitation : activé, en mode invitation, préparé, et avant la fin du mariage. */
    public static function isOpen(Wedding $wedding): bool
    {
        return $wedding->quiz_enabled
            && $wedding->quiz_mode === QuizMode::Invitation
            && ! $wedding->isOver()
            && $wedding->quizQuestions()->exists();
    }

    public static function hasPlayed(Guest $guest): bool
    {
        return QuizAnswer::where('guest_id', $guest->id)
            ->whereIn('quiz_question_id', $guest->wedding->quizQuestions()->select('id'))
            ->exists();
    }

    /**
     * Enregistre les réponses de l'invité (une seule participation).
     *
     * @param  array<int, int>  $choices  Choix de l'invité, indexés par identifiant de question.
     */
    public static function submit(Guest $guest, array $choices): void
    {
        $questions = $guest->wedding->quizQuestions()->get();

        DB::transaction(function () use ($guest, $questions, $choices) {
            foreach ($questions as $question) {
                $choice = (int) $choices[$question->id];
                $isCorrect = $choice === $question->correct_choice;

                QuizAnswer::firstOrCreate(
                    ['quiz_question_id' => $question->id, 'guest_id' => $guest->id],
                    ['choice' => $choice, 'is_correct' => $isCorrect, 'points' => $isCorrect ? 1 : 0],
                );
            }
        });
    }

    /**
     * Résultats pour le couple : le classement des invités et, pour chaque
     * question, combien ont choisi chaque réponse. Les scores se comparent à la
     * bonne réponse actuelle : si le couple la corrige après coup, tout suit.
     *
     * @return array{total: int, players: Collection<int, array{name: string, table: ?string, score: int, answered_at: Carbon}>, questions: Collection<int, array{question: string, correct: int, choices: array<int, array{label: string, count: int}>, answers: int}>}
     */
    public static function results(Wedding $wedding): array
    {
        $questions = $wedding->quizQuestions()->get();
        $correctChoices = $questions->pluck('correct_choice', 'id');
        $answers = QuizAnswer::whereIn('quiz_question_id', $questions->pluck('id'))
            ->whereHas('guest', fn ($guest) => $guest->real())
            ->with('guest')
            ->get();

        $players = $answers->groupBy('guest_id')
            ->map(fn (Collection $rows) => [
                'name' => $rows->first()->guest->display_name,
                'table' => $rows->first()->guest->table_label,
                'score' => $rows->filter(fn (QuizAnswer $answer) => $answer->choice === $correctChoices[$answer->quiz_question_id])->count(),
                'answered_at' => $rows->max('created_at'),
            ])
            ->sortBy([['score', 'desc'], ['answered_at', 'asc']])
            ->values();

        $perQuestion = $questions->map(function (QuizQuestion $question) use ($answers) {
            $rows = $answers->where('quiz_question_id', $question->id);

            return [
                'question' => $question->question,
                'correct' => $question->correct_choice,
                'choices' => collect($question->choices)
                    ->map(fn (string $label, int $index) => ['label' => $label, 'count' => $rows->where('choice', $index)->count()])
                    ->all(),
                'answers' => $rows->count(),
            ];
        });

        return ['total' => $questions->count(), 'players' => $players, 'questions' => $perQuestion];
    }
}
