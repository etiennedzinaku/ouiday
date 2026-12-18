<?php

namespace App\Support;

use App\Models\Wedding;
use Illuminate\Http\Request;

/**
 * Le mariage sur lequel travaille le compte connecté dans l'espace de gestion
 * (/mon-mariage) :
 * - pour un couple, son mariage ;
 * - pour un organisateur, celui qu'il a choisi dans sa liste (gardé en session) ;
 * - pour l'admin, celui qu'il gère à la place du couple (gardé en session).
 */
class CurrentWedding
{
    public const SESSION_KEY = 'current_wedding_id';

    public static function for(Request $request): ?Wedding
    {
        $user = $request->user();

        if (! $user) {
            return null;
        }

        if ($request->attributes->has('current_wedding')) {
            return $request->attributes->get('current_wedding');
        }

        $wedding = match (true) {
            // Un couple peut avoir plusieurs événements (mariage, réception à part) : celui choisi, sinon le premier.
            $user->isCouple() => (($id = $request->session()->get(self::SESSION_KEY))
                ? $user->weddings()->find($id)
                : null) ?? $user->wedding,
            $user->isOrganizer() => ($id = $request->session()->get(self::SESSION_KEY))
                ? $user->organizedWeddings()->find($id)
                : null,
            $user->isAdmin() => ($id = $request->session()->get(self::SESSION_KEY))
                ? Wedding::find($id)
                : null,
            default => null,
        };

        $request->attributes->set('current_wedding', $wedding);

        return $wedding;
    }

    /** L'organisateur ou l'admin choisit le mariage sur lequel il travaille. */
    public static function select(Request $request, Wedding $wedding): void
    {
        $request->session()->put(self::SESSION_KEY, $wedding->id);
        $request->attributes->remove('current_wedding');
    }
}
