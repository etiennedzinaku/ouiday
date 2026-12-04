<?php

namespace App\Http\Controllers\Couple;

use App\Enums\QuizMode;
use App\Models\QuizQuestion;
use App\Models\Wedding;
use App\Support\InvitationQuiz;
use App\Support\QuizGame;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Le jeu des mariés, côté couple : activer l'option, écrire les questions,
 * donner le lien de l'écran à l'animateur, voir le classement.
 */
class QuizController extends CoupleController
{
    /** Au-delà, le jeu devient plus long que l'attente. */
    private const MAX_QUESTIONS = 30;

    public function index(Request $request): View
    {
        $wedding = $this->wedding($request);

        return view('couple.quiz', [
            'wedding' => $wedding,
            'questions' => $wedding->quizQuestions()->withCount('answers')->get(),
            'leaderboard' => QuizGame::leaderboard($wedding, 10),
            'maxQuestions' => self::MAX_QUESTIONS,
        ]);
    }

    /** Activer ou désactiver le jeu (sur l'invitation et l'écran de la salle). */
    public function toggle(Request $request): RedirectResponse
    {
        $wedding = $this->wedding($request);
        $wedding->update(['quiz_enabled' => $request->boolean('enabled')]);

        return back()->with('status', $wedding->quiz_enabled
            ? 'Le jeu des mariés est activé. Le jour J, vos invités y joueront depuis leur invitation.'
            : 'Le jeu des mariés est désactivé.');
    }

    /** Jouer le jour J sur grand écran, ou avant le mariage en bas de l'invitation. */
    public function mode(Request $request): RedirectResponse
    {
        $wedding = $this->wedding($request);
        $data = $request->validate(['mode' => ['required', Rule::enum(QuizMode::class)]]);

        $wedding->update(['quiz_mode' => $data['mode']]);

        return back()->with('status', $wedding->quiz_mode === QuizMode::Invitation
            ? 'Le quiz s\'affiche en bas de l\'invitation. Les invités répondent sans voir les bonnes réponses.'
            : 'Le jeu se jouera le jour J, sur grand écran.');
    }

    /** Qui connaît le mieux les mariés : classement et réponses, pour le couple et l'équipe. */
    public function results(Request $request): View
    {
        $wedding = $this->wedding($request);

        return view('couple.quiz-results', [
            'wedding' => $wedding,
            'results' => InvitationQuiz::results($wedding),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $wedding = $this->wedding($request);

        if ($wedding->quizQuestions()->count() >= self::MAX_QUESTIONS) {
            return back()->withErrors(['question' => self::MAX_QUESTIONS.' questions au maximum.']);
        }

        $wedding->quizQuestions()->create($this->validated($request) + [
            'position' => (int) $wedding->quizQuestions()->max('position') + 1,
        ]);

        return back()->with('status', 'Question ajoutée.');
    }

    public function update(Request $request, QuizQuestion $question): RedirectResponse
    {
        $wedding = $this->wedding($request);
        $this->questionOf($wedding, $question);

        $question->update($this->validated($request));

        return back()->with('status', 'Question modifiée.');
    }

    public function destroy(Request $request, QuizQuestion $question): RedirectResponse
    {
        $wedding = $this->wedding($request);
        $this->questionOf($wedding, $question);

        $question->delete();

        return back()->with('status', 'Question supprimée.');
    }

    /** Remonter ou descendre une question dans l'ordre du jeu. */
    public function move(Request $request, QuizQuestion $question): RedirectResponse
    {
        $wedding = $this->wedding($request);
        $this->questionOf($wedding, $question);

        $questions = $wedding->quizQuestions()->get()->values();
        $from = $questions->search(fn (QuizQuestion $q) => $q->is($question));
        $to = $request->input('direction') === 'up' ? $from - 1 : $from + 1;

        if ($to >= 0 && $to < $questions->count()) {
            $moved = $questions->splice($from, 1)->first();
            $questions->splice($to, 0, [$moved]);
            $questions->each(fn (QuizQuestion $q, int $i) => $q->update(['position' => $i + 1]));
        }

        return back();
    }

    /** Effacer les réponses et revenir au début (après un essai, par exemple). */
    public function reset(Request $request): RedirectResponse
    {
        QuizGame::reset($this->wedding($request));

        return back()->with('status', 'La partie est remise à zéro : l\'écran revient à l\'accueil.');
    }

    /**
     * Question et réponses saisies : les cases vides sont ignorées et la
     * bonne réponse suit sa case.
     *
     * @return array{question: string, choices: list<string>, correct_choice: int}
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:200'],
            'choices' => ['required', 'array', 'size:4'],
            'choices.*' => ['nullable', 'string', 'max:80'],
            'correct_choice' => ['required', 'integer', 'min:0', 'max:3'],
        ], [
            'question.required' => 'Écrivez la question.',
            'correct_choice.required' => 'Indiquez la bonne réponse.',
        ]);

        $choices = [];
        $correctIndex = null;

        foreach (array_values($data['choices']) as $i => $choice) {
            if (filled($choice)) {
                if ($i === (int) $data['correct_choice']) {
                    $correctIndex = count($choices);
                }
                $choices[] = trim($choice);
            }
        }

        if (count($choices) < 2) {
            throw ValidationException::withMessages(['choices' => 'Proposez au moins deux réponses.']);
        }

        if ($correctIndex === null) {
            throw ValidationException::withMessages(['correct_choice' => 'La bonne réponse doit être une des réponses remplies.']);
        }

        return ['question' => trim($data['question']), 'choices' => $choices, 'correct_choice' => $correctIndex];
    }

    private function questionOf(Wedding $wedding, QuizQuestion $question): void
    {
        abort_unless($question->wedding_id === $wedding->id, 404);
    }
}
