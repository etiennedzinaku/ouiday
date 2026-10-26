<?php

namespace App\Http\Controllers;

use App\Models\Wedding;
use App\Support\PublicLocale;
use App\Support\QuizGame;
use App\Support\ThemePalette;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Écran du jeu des mariés, projeté dans la salle : /jeu/{clé}.
 *
 * Le lien secret est confié à l'animateur (ou au DJ) : depuis l'ordinateur
 * branché au projecteur, il fait avancer la partie avec « Suivant ».
 */
class QuizScreenController extends Controller
{
    public function show(Request $request, Wedding $wedding): Response
    {
        $this->ensureOpen($wedding);
        PublicLocale::apply($request, $wedding->locale ?? 'fr');

        $html = view('quiz.screen', [
            'wedding' => $wedding,
            'theme' => $wedding->theme,
            'palette' => ThemePalette::build($wedding->theme, $wedding->custom_colors),
            'initial' => QuizGame::screenState($wedding),
        ])->render();

        return response($html)->header('Cache-Control', 'private, no-cache');
    }

    public function state(Wedding $wedding): JsonResponse
    {
        $this->ensureOpen($wedding);

        return response()->json(QuizGame::screenState($wedding))->header('Cache-Control', 'no-store');
    }

    /** « Suivant » : question, réponse, classement, question suivante... */
    public function advance(Request $request, Wedding $wedding): JsonResponse
    {
        $this->ensureOpen($wedding);

        $data = $request->validate([
            'phase' => ['required', 'string', 'max:12'],
            'question_id' => ['nullable', 'integer'],
        ]);

        QuizGame::advance($wedding, $data['phase'], $data['question_id'] ?? null);

        return response()->json(QuizGame::screenState($wedding->fresh()))->header('Cache-Control', 'no-store');
    }

    private function ensureOpen(Wedding $wedding): void
    {
        abort_unless($wedding->is_active && $wedding->quiz_enabled, 404);
    }
}
