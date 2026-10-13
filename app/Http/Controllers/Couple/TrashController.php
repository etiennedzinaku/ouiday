<?php

namespace App\Http\Controllers\Couple;

use App\Models\Guest;
use App\Models\Wedding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Corbeille des invités : une suppression par erreur se rattrape pendant
 * 30 jours (ensuite, suppression définitive automatique).
 */
class TrashController extends CoupleController
{
    public function index(Request $request): View
    {
        $wedding = $this->wedding($request);

        return view('couple.guests.trash', [
            'wedding' => $wedding,
            'guests' => $wedding->guests()->onlyTrashed()->latest('deleted_at')->get(),
            'days' => (int) config('ouiday.trash_days'),
        ]);
    }

    public function restore(Request $request, int $guestId): RedirectResponse
    {
        $wedding = $this->wedding($request);
        $guest = $this->trashedGuest($wedding, $guestId);

        if ($wedding->remainingGuestSlots() === 0) {
            return back()->with('status', 'Votre formule est complète : impossible de restaurer cet invité sans changer de formule.');
        }

        $guest->restore();

        return redirect()->route('couple.guests.index')->with('status', "{$guest->display_name} est de retour dans votre liste.");
    }

    /** Suppression définitive, sans attendre les 30 jours. */
    public function destroy(Request $request, int $guestId): RedirectResponse
    {
        $wedding = $this->wedding($request);
        $guest = $this->trashedGuest($wedding, $guestId);

        $name = $guest->display_name;
        $guest->forceDelete();

        return back()->with('status', "{$name} a été supprimé(e) définitivement.");
    }

    private function trashedGuest(Wedding $wedding, int $guestId): Guest
    {
        return $wedding->guests()->onlyTrashed()->findOrFail($guestId);
    }
}
