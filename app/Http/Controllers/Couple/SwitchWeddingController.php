<?php

namespace App\Http\Controllers\Couple;

use App\Http\Controllers\Controller;
use App\Models\Wedding;
use App\Support\CurrentWedding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Un couple qui a plusieurs événements sur OuiDay (le mariage, et une
 * réception envoyée à part) passe de l'un à l'autre avec le même compte.
 */
class SwitchWeddingController extends Controller
{
    public function __invoke(Request $request, Wedding $wedding): RedirectResponse
    {
        abort_unless($request->user()->isCouple() && $wedding->user_id === $request->user()->id, 403);

        CurrentWedding::select($request, $wedding);

        return redirect()->route('couple.guests.index');
    }
}
