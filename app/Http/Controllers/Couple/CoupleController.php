<?php

namespace App\Http\Controllers\Couple;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\Wedding;
use Illuminate\Http\Request;

/**
 * Base des contrôleurs de l'espace couple : chaque action porte sur le
 * mariage du couple connecté, jamais sur celui d'un autre.
 */
abstract class CoupleController extends Controller
{
    protected function wedding(Request $request): Wedding
    {
        $wedding = $request->user()->wedding;

        abort_unless($wedding, 404, 'Votre mariage n\'est pas encore configuré.');
        $this->authorize('manageGuests', $wedding);

        return $wedding;
    }

    /** Un invité de CE mariage (sinon 404, même si l'identifiant existe ailleurs). */
    protected function guestOf(Wedding $wedding, Guest $guest): Guest
    {
        abort_unless($guest->wedding_id === $wedding->id, 404);

        return $guest;
    }
}
