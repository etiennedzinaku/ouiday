<?php

namespace App\Http\Controllers;

use App\Models\Guest;
use App\Support\InvitationQuiz;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Réponses d'un invité au quiz « Connaissez-vous les mariés ? » de son invitation.
 */
class InvitationQuizController extends Controller
{
    public function store(Request $request, Guest $guest): RedirectResponse
    {
        $wedding = $guest->wedding;

        abort_unless($wedding->is_active && InvitationQuiz::isOpen($wedding), 404);

        // Une seule participation : on ne refait pas le quiz après avoir comparé avec un autre invité.
        if (InvitationQuiz::hasPlayed($guest)) {
            return $this->backToQuiz($guest);
        }

        $rules = [];
        foreach ($wedding->quizQuestions()->get() as $question) {
            $rules["answers.{$question->id}"] = ['required', 'integer', 'min:0', 'max:'.(count($question->choices) - 1)];
        }

        $data = $request->validate($rules, [
            'answers.*.required' => __('Répondez à toutes les questions avant d\'envoyer.'),
        ]);

        InvitationQuiz::submit($guest, $data['answers']);

        return $this->backToQuiz($guest)->with('quiz_saved', true);
    }

    private function backToQuiz(Guest $guest): RedirectResponse
    {
        return redirect()->to(route('invitation.show', $guest->token).'#connaissez-vous');
    }
}
