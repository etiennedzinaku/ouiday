<?php

namespace App\Http\Controllers;

use App\Enums\RsvpStatus;
use App\Models\Guest;
use App\Models\Wedding;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Accueil des invités le jour J : /accueil/{clé secrète}.
 *
 * La personne à l'entrée (protocole, cousin...) n'a pas de compte : elle
 * déverrouille la page avec le code PIN du mariage, puis scanne les QR codes.
 * Plusieurs téléphones peuvent scanner en même temps.
 */
class CheckinController extends Controller
{
    public function show(Request $request, Wedding $wedding): View
    {
        abort_unless($wedding->is_active, 404);

        if (! $this->unlocked($request, $wedding)) {
            return view('checkin.pin', compact('wedding'));
        }

        return view('checkin.scanner', [
            'wedding' => $wedding,
            'stats' => $wedding->checkinStats(),
        ]);
    }

    /** Vérifie le code PIN (tentatives limitées par le middleware throttle). */
    public function unlock(Request $request, Wedding $wedding): RedirectResponse
    {
        abort_unless($wedding->is_active, 404);

        $request->validate(['pin' => ['required', 'digits:6']], [
            'pin.required' => 'Saisissez le code PIN à 6 chiffres.',
            'pin.digits' => 'Le code PIN comporte 6 chiffres.',
        ]);

        if (! hash_equals((string) $wedding->checkin_pin, (string) $request->input('pin'))) {
            return back()->withErrors(['pin' => 'Code PIN incorrect.']);
        }

        $request->session()->regenerate();
        $request->session()->put($this->sessionKey($wedding), true);

        return redirect()->route('checkin.show', $wedding->checkin_key);
    }

    public function lock(Request $request, Wedding $wedding): RedirectResponse
    {
        $request->session()->forget($this->sessionKey($wedding));

        return redirect()->route('checkin.show', $wedding->checkin_key);
    }

    /**
     * Scan d'un QR code (ou saisie manuelle du code) : enregistre l'arrivée.
     * Réponses : ok (vert), deja (déjà entré), refuse (non confirmé), inconnu.
     */
    public function scan(Request $request, Wedding $wedding): JsonResponse
    {
        $this->authorizeStaff($request, $wedding);

        $code = Guest::normalizeCheckinCode($request->input('code'));
        $guest = $code === '' ? null : $wedding->guests()->where('checkin_code', $code)->first();

        // Un code d'un autre mariage est traité comme inconnu.
        if (! $guest) {
            return $this->result('inconnu', null, $wedding, 'QR code inconnu pour ce mariage.');
        }

        return $this->admit($guest, $wedding, $request->integer('people') ?: null);
    }

    /** Arrivée enregistrée à la main, depuis la recherche par nom. */
    public function admitGuest(Request $request, Wedding $wedding, Guest $guest): JsonResponse
    {
        $this->authorizeStaff($request, $wedding);
        abort_unless($guest->wedding_id === $wedding->id, 404);

        return $this->admit($guest, $wedding, $request->integer('people') ?: null);
    }

    /** Recherche par nom (invité qui a oublié son téléphone). */
    public function search(Request $request, Wedding $wedding): JsonResponse
    {
        $this->authorizeStaff($request, $wedding);

        $term = trim((string) $request->query('q'));

        $guests = strlen($term) < 2 ? collect() : $wedding->guests()
            ->search($term)
            ->orderBy('display_name')
            ->limit(12)
            ->get()
            ->map(fn (Guest $g) => $this->guestPayload($g));

        return response()->json(['guests' => $guests]);
    }

    private function admit(Guest $guest, Wedding $wedding, ?int $people): JsonResponse
    {
        if ($guest->rsvp_status !== RsvpStatus::Confirme) {
            $reason = $guest->rsvp_status === RsvpStatus::Decline
                ? 'Cet invité avait décliné l\'invitation.'
                : 'Cet invité n\'a pas confirmé sa présence.';

            return $this->result('refuse', $guest, $wedding, $reason);
        }

        if ($people !== null) {
            $people = max(1, min($people, 1 + $guest->max_companions));
        }

        if (! $guest->checkIn($people)) {
            return $this->result('deja', $guest, $wedding, 'Déjà entré à '.$guest->checked_in_at->format('H\hi').'.');
        }

        return $this->result('ok', $guest, $wedding, 'Bienvenue !');
    }

    private function result(string $status, ?Guest $guest, Wedding $wedding, string $message): JsonResponse
    {
        return response()->json([
            'status' => $status,
            'message' => $message,
            'guest' => $guest ? $this->guestPayload($guest) : null,
            'stats' => $wedding->checkinStats(),
        ]);
    }

    private function guestPayload(Guest $guest): array
    {
        return [
            'id' => $guest->id,
            'name' => $guest->display_name,
            'full_name' => $guest->full_name,
            'people' => $guest->checked_in_people ?? $guest->expected_people,
            'max_people' => 1 + $guest->max_companions,
            'table' => $guest->table_name,
            'status' => $guest->rsvp_status->value,
            'checked_in_at' => $guest->checked_in_at?->format('H\hi'),
        ];
    }

    private function unlocked(Request $request, Wedding $wedding): bool
    {
        return $request->session()->get($this->sessionKey($wedding)) === true;
    }

    private function authorizeStaff(Request $request, Wedding $wedding): void
    {
        abort_unless($wedding->is_active && $this->unlocked($request, $wedding), 403, 'Accès réservé.');
    }

    private function sessionKey(Wedding $wedding): string
    {
        return 'checkin.'.$wedding->id;
    }
}
