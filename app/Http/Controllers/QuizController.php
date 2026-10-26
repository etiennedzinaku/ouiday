<?php

namespace App\Http\Controllers;

use App\Models\Guest;
use App\Support\QuizGame;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Le jeu des mariés, côté invité : son téléphone suit l'écran de la salle
 * (question en cours, chrono) et il y répond d'un toucher.
 */
class QuizController extends Controller
{
    public function state(Guest $guest): JsonResponse
    {
        $this->ensureOpen($guest);

        return response()->json(QuizGame::guestState($guest))->header('Cache-Control', 'no-store');
    }

    public function answer(Request $request, Guest $guest): JsonResponse
    {
        $this->ensureOpen($guest);

        $data = $request->validate([
            'question_id' => ['required', 'integer'],
            'choice' => ['required', 'integer', 'min:0', 'max:3'],
        ]);

        $accepted = QuizGame::answer($guest, (int) $data['question_id'], (int) $data['choice']);

        return response()->json(['accepted' => $accepted] + QuizGame::guestState($guest->fresh()))
            ->header('Cache-Control', 'no-store');
    }

    private function ensureOpen(Guest $guest): void
    {
        $wedding = $guest->wedding;

        abort_unless($wedding->is_active && $wedding->quiz_enabled, 404);
    }
}
