<?php

namespace App\Support;

use App\Enums\QuizPhase;
use App\Models\Guest;
use App\Models\QuizAnswer;
use App\Models\QuizQuestion;
use App\Models\Wedding;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Le jeu des mariés : un quiz sur le couple, projeté dans la salle pendant
 * que les invités attendent, et joué depuis le téléphone (leur invitation).
 *
 * L'écran avance d'étape en étape (accueil → question → réponse →
 * classement → question suivante... → fin) ; les invités répondent pendant
 * le chrono. Plus on répond vite et juste, plus on gagne de points.
 */
class QuizGame
{
    /** Durée d'une question, en secondes. */
    public const QUESTION_SECONDS = 20;

    /** Marge accordée aux réponses parties juste avant la fin (réseau lent). */
    private const GRACE_SECONDS = 2;

    /** Points d'une bonne réponse : la moitié d'office, l'autre selon la rapidité. */
    private const MAX_POINTS = 1000;

    /**
     * Passe à l'étape suivante. L'écran envoie l'étape qu'il affiche : si
     * elle a déjà changé (deux écrans ouverts, double clic), rien ne bouge.
     */
    public static function advance(Wedding $wedding, string $fromPhase, ?int $fromQuestionId): void
    {
        if ($wedding->quiz_phase->value !== $fromPhase || $wedding->quiz_question_id !== $fromQuestionId) {
            return;
        }

        match ($wedding->quiz_phase) {
            QuizPhase::Accueil, QuizPhase::Classement => self::askNextQuestion($wedding),
            QuizPhase::Question => self::moveTo($wedding, QuizPhase::Reponse),
            QuizPhase::Reponse => self::moveTo($wedding, QuizPhase::Classement),
            QuizPhase::Fin => null,
        };
    }

    /** Remet la partie à zéro (essai avant le jour J, ou pour rejouer). */
    public static function reset(Wedding $wedding): void
    {
        QuizAnswer::whereIn('quiz_question_id', $wedding->quizQuestions()->select('id'))->delete();

        $wedding->forceFill(['quiz_question_id' => null, 'quiz_phase' => QuizPhase::Accueil, 'quiz_phase_at' => now()])->save();
    }

    /**
     * Réponse d'un invité à la question en cours. Refusée hors du chrono, et
     * une seule réponse par question (la première compte).
     */
    public static function answer(Guest $guest, int $questionId, int $choice): bool
    {
        $wedding = $guest->wedding;
        $question = $wedding->quizQuestion;

        if ($wedding->quiz_phase !== QuizPhase::Question || ! $question || $question->id !== $questionId) {
            return false;
        }

        $elapsed = $wedding->quiz_phase_at->diffInMilliseconds(now()) / 1000;

        if ($elapsed > self::QUESTION_SECONDS + self::GRACE_SECONDS || ! array_key_exists($choice, $question->choices)) {
            return false;
        }

        $isCorrect = $choice === $question->correct_choice;
        $speed = max(0, 1 - $elapsed / self::QUESTION_SECONDS);

        $answer = QuizAnswer::firstOrCreate(
            ['quiz_question_id' => $question->id, 'guest_id' => $guest->id],
            [
                'choice' => $choice,
                'is_correct' => $isCorrect,
                'points' => $isCorrect ? (int) round(self::MAX_POINTS / 2 + self::MAX_POINTS / 2 * $speed) : 0,
            ],
        );

        return $answer->wasRecentlyCreated;
    }

    /**
     * Ce qu'affiche l'écran de la salle.
     *
     * @return array<string, mixed>
     */
    public static function screenState(Wedding $wedding): array
    {
        $question = $wedding->quizQuestion;
        $showsQuestion = $question && in_array($wedding->quiz_phase, [QuizPhase::Question, QuizPhase::Reponse], true);

        return [
            'phase' => $wedding->quiz_phase->value,
            'question_id' => $wedding->quiz_question_id,
            'question' => $showsQuestion ? self::questionPayload($wedding, $question, revealed: $wedding->quiz_phase === QuizPhase::Reponse) : null,
            'answers_count' => $question ? $question->answers()->count() : 0,
            'distribution' => $wedding->quiz_phase === QuizPhase::Reponse ? self::distribution($question) : null,
            'players' => self::players($wedding)->count(),
            'leaderboard' => in_array($wedding->quiz_phase, [QuizPhase::Classement, QuizPhase::Fin], true) ? self::leaderboard($wedding) : null,
            'has_next' => self::nextQuestion($wedding) !== null,
            'total' => $wedding->quizQuestions()->count(),
        ];
    }

    /**
     * Ce qu'affiche le téléphone d'un invité.
     *
     * @return array<string, mixed>
     */
    public static function guestState(Guest $guest): array
    {
        $wedding = $guest->wedding;
        $question = $wedding->quizQuestion;
        $showsQuestion = $question && in_array($wedding->quiz_phase, [QuizPhase::Question, QuizPhase::Reponse], true);
        $revealed = $wedding->quiz_phase === QuizPhase::Reponse;

        $myAnswer = $showsQuestion ? $question->answers()->where('guest_id', $guest->id)->first() : null;
        $myPoints = (int) self::players($wedding)->where('guest_id', $guest->id)->value('total');

        return [
            'phase' => $wedding->quiz_phase->value,
            'question' => $showsQuestion ? self::questionPayload($wedding, $question, $revealed) : null,
            'my_choice' => $myAnswer?->choice,
            'my_correct' => $revealed && $myAnswer ? $myAnswer->is_correct : null,
            'my_points' => $myPoints,
            'my_rank' => $myPoints > 0 && in_array($wedding->quiz_phase, [QuizPhase::Classement, QuizPhase::Fin], true)
                ? self::players($wedding)->where('total', '>', $myPoints)->count() + 1
                : null,
        ];
    }

    /**
     * Meilleurs joueurs, et tables classées à la moyenne de leurs joueurs
     * (une grande table n'est pas avantagée).
     *
     * @return array{players: list<array{name: string, points: int, table: ?string}>, tables: list<array{name: string, points: int, players: int}>}
     */
    public static function leaderboard(Wedding $wedding, int $limit = 5): array
    {
        $players = self::players($wedding)
            ->join('guests', 'guests.id', '=', 'scores.guest_id')
            ->select('guests.display_name', 'guests.table_name', 'scores.total')
            ->orderByDesc('scores.total')
            ->orderBy('guests.display_name')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => ['name' => $row->display_name, 'points' => (int) $row->total, 'table' => $row->table_name])
            ->all();

        $tables = self::players($wedding)
            ->join('guests', 'guests.id', '=', 'scores.guest_id')
            ->whereNotNull('guests.table_name')
            ->groupBy('guests.table_name')
            ->select('guests.table_name')
            ->selectRaw('ROUND(AVG(scores.total)) as average')
            ->selectRaw('COUNT(*) as players')
            ->orderByDesc('average')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => ['name' => $row->table_name, 'points' => (int) $row->average, 'players' => (int) $row->players])
            ->all();

        return ['players' => $players, 'tables' => $tables];
    }

    /** Total des points de chaque invité qui a joué (sous-requête « scores »). */
    private static function players(Wedding $wedding): Builder
    {
        $totals = DB::table('quiz_answers')
            ->join('quiz_questions', 'quiz_questions.id', '=', 'quiz_answers.quiz_question_id')
            ->where('quiz_questions.wedding_id', $wedding->id)
            ->groupBy('quiz_answers.guest_id')
            ->select('quiz_answers.guest_id')
            ->selectRaw('SUM(quiz_answers.points) as total');

        return DB::query()->fromSub($totals, 'scores');
    }

    private static function askNextQuestion(Wedding $wedding): void
    {
        $next = self::nextQuestion($wedding);

        $wedding->forceFill([
            'quiz_question_id' => $next?->id ?? $wedding->quiz_question_id,
            'quiz_phase' => $next ? QuizPhase::Question : QuizPhase::Fin,
            'quiz_phase_at' => now(),
        ])->save();
    }

    private static function moveTo(Wedding $wedding, QuizPhase $phase): void
    {
        $wedding->forceFill(['quiz_phase' => $phase, 'quiz_phase_at' => now()])->save();
    }

    /** La question qui suit celle en cours (la première au départ). */
    private static function nextQuestion(Wedding $wedding): ?QuizQuestion
    {
        $questions = $wedding->quizQuestions()->get();

        if (! $wedding->quiz_question_id || $wedding->quiz_phase === QuizPhase::Accueil) {
            return $questions->first();
        }

        $index = $questions->search(fn (QuizQuestion $q) => $q->id === $wedding->quiz_question_id);

        return $index === false ? null : $questions->get($index + 1);
    }

    /**
     * @return array<string, mixed>
     */
    private static function questionPayload(Wedding $wedding, QuizQuestion $question, bool $revealed): array
    {
        $ids = $wedding->quizQuestions()->pluck('id');
        $remaining = $wedding->quiz_phase === QuizPhase::Question
            ? max(0, self::QUESTION_SECONDS - $wedding->quiz_phase_at->diffInMilliseconds(now()) / 1000)
            : 0;

        return [
            'id' => $question->id,
            'number' => $ids->search($question->id) + 1,
            'total' => $ids->count(),
            'text' => $question->question,
            'choices' => array_values($question->choices),
            'correct' => $revealed ? $question->correct_choice : null,
            'seconds' => self::QUESTION_SECONDS,
            'remaining' => round($remaining, 1),
        ];
    }

    /** @return list<int> Nombre de réponses pour chaque choix proposé. */
    private static function distribution(QuizQuestion $question): array
    {
        $counts = $question->answers()->toBase()->groupBy('choice')->selectRaw('choice, COUNT(*) as total')->pluck('total', 'choice');

        return array_map(fn (int $i) => (int) ($counts[$i] ?? 0), array_keys($question->choices));
    }
}
