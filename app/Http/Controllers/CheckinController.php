<?php

namespace App\Http\Controllers;

use App\Enums\RsvpStatus;
use App\Models\CheckinArrival;
use App\Models\Guest;
use App\Models\Wedding;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

/**
 * Accueil des invités le jour J : /accueil/{clé secrète}.
 *
 * La personne à l'entrée (protocole, cousin...) n'a pas de compte : elle
 * déverrouille la page avec le code PIN du mariage, puis scanne les QR codes.
 * Plusieurs téléphones peuvent scanner en même temps.
 *
 * - L'accès reste mémorisé sur le téléphone 36 heures (entre l'église et la
 *   soirée, inutile de retaper le PIN).
 * - Mode hors ligne : la liste des invités est gardée sur le téléphone ; sans
 *   réseau, les entrées sont vérifiées et notées sur place, puis envoyées
 *   dès que la connexion revient.
 */
class CheckinController extends Controller
{
    public function show(Request $request, Wedding $wedding): View|Response
    {
        abort_unless($wedding->is_active, 404);

        if (! $this->unlocked($request, $wedding)) {
            return view('checkin.pin', compact('wedding'));
        }

        // L'en-tête signale au service worker que cette page (le scanner) peut être gardée hors ligne.
        return response()->view('checkin.scanner', [
            'wedding' => $wedding,
            'stats' => $wedding->checkinStats(),
        ])->header('X-Ouiday-Accueil', 'scanner');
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

        // Accès mémorisé sur ce téléphone, même si la session expire.
        $hours = (int) config('ouiday.checkin_remember_hours');
        Cookie::queue($this->cookieName($wedding), $this->rememberToken($wedding, now()->addHours($hours)), $hours * 60);

        return redirect()->route('checkin.show', $wedding->checkin_key);
    }

    public function lock(Request $request, Wedding $wedding): RedirectResponse
    {
        $request->session()->forget($this->sessionKey($wedding));
        Cookie::queue(Cookie::forget($this->cookieName($wedding)));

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
        $guest = $code === '' ? null : $wedding->guests()->with(['events', 'arrivals'])->where('checkin_code', $code)->first();

        // Un code d'un autre mariage est traité comme inconnu.
        if (! $guest) {
            return $this->result('inconnu', null, $wedding, 'QR code inconnu pour ce mariage.');
        }

        return $this->admit($guest, $wedding, $this->arrivalInput($request));
    }

    /** Arrivée enregistrée à la main, depuis la recherche par nom. */
    public function admitGuest(Request $request, Wedding $wedding, Guest $guest): JsonResponse
    {
        $this->authorizeStaff($request, $wedding);
        abort_unless($guest->wedding_id === $wedding->id, 404);

        return $this->admit($guest->load(['events', 'arrivals']), $wedding, $this->arrivalInput($request));
    }

    /**
     * Nombre de personnes qui entrent à ce passage, et leurs prénoms
     * (facultatif), saisis par l'accueil.
     *
     * @return array{people: ?int, names: ?string}
     */
    private function arrivalInput(Request $request): array
    {
        $valid = $request->validate([
            'people' => ['nullable', 'integer', 'min:1', 'max:50'],
            'names' => ['nullable', 'string', 'max:200'],
        ]);

        return ['people' => $valid['people'] ?? null, 'names' => $valid['names'] ?? null];
    }

    /** Recherche par nom (invité qui a oublié son téléphone). */
    public function search(Request $request, Wedding $wedding): JsonResponse
    {
        $this->authorizeStaff($request, $wedding);

        $term = trim((string) $request->query('q'));

        $guests = strlen($term) < 2 ? collect() : $wedding->guests()
            ->with(['events', 'arrivals'])
            ->search($term)
            ->orderBy('display_name')
            ->limit(12)
            ->get()
            ->map(fn (Guest $g) => $this->guestPayload($g));

        return response()->json(['guests' => $guests]);
    }

    /**
     * Liste complète pour le mode hors ligne : codes d'entrée, noms, tables
     * et arrivées déjà enregistrées. Rafraîchie régulièrement par chaque
     * téléphone tant qu'il y a du réseau.
     */
    public function offlineData(Request $request, Wedding $wedding): JsonResponse
    {
        $this->authorizeStaff($request, $wedding);

        $guests = $wedding->guests()->with(['events', 'arrivals'])->orderBy('display_name')->get()
            ->map(fn (Guest $g) => $this->guestPayload($g) + ['code' => $g->checkin_code]);

        return response()->json([
            'guests' => $guests,
            'stats' => $wedding->checkinStats(),
            'generated_at' => now()->toIso8601String(),
        ])->header('Cache-Control', 'no-store');
    }

    /**
     * Entrées notées sans réseau, envoyées au retour de la connexion.
     * Chaque entrée garde l'heure où elle a eu lieu. Si deux téléphones ont
     * laissé entrer le même invité, la première arrivée est conservée et
     * le conflit est signalé.
     */
    public function sync(Request $request, Wedding $wedding): JsonResponse
    {
        $this->authorizeStaff($request, $wedding);

        $data = $request->validate([
            'entries' => ['required', 'array', 'max:500'],
            'entries.*.id' => ['required', 'string', 'max:40'],
            'entries.*.code' => ['required', 'string', 'max:40'],
            'entries.*.people' => ['nullable', 'integer', 'min:1', 'max:50'],
            'entries.*.names' => ['nullable', 'string', 'max:200'],
            'entries.*.at' => ['required', 'date'],
        ]);

        $results = collect($data['entries'])->map(function (array $entry) use ($wedding) {
            $guest = $wedding->guests()->where('checkin_code', Guest::normalizeCheckinCode($entry['code']))->first();

            if (! $guest || $guest->rsvp_status !== RsvpStatus::Confirme) {
                return ['id' => $entry['id'], 'status' => 'refuse', 'name' => $guest?->display_name];
            }

            // Heure réelle de l'entrée, jamais dans le futur.
            $at = Carbon::parse($entry['at'])->min(now());
            $people = isset($entry['people']) ? max(1, (int) $entry['people']) : null;
            $admitted = $guest->checkIn($people, $at, $entry['names'] ?? null);

            // Toutes les places étaient déjà prises (autre téléphone, billet transféré...).
            if ($admitted === 0) {
                return ['id' => $entry['id'], 'status' => 'deja', 'name' => $guest->display_name, 'checked_in_at' => $guest->checked_in_at->format('H\hi')];
            }

            return ['id' => $entry['id'], 'status' => 'ok', 'name' => $guest->display_name, 'admitted' => $admitted];
        });

        return response()->json(['results' => $results, 'stats' => $wedding->checkinStats()]);
    }

    /**
     * Service worker de la page Accueil : garde la page et ses fichiers sur
     * le téléphone pour qu'elle s'ouvre même sans réseau.
     */
    public function serviceWorker(Wedding $wedding): Response
    {
        abort_unless($wedding->is_active, 404);

        return response()
            ->view('checkin.sw', ['wedding' => $wedding])
            ->header('Content-Type', 'application/javascript; charset=utf-8')
            ->header('Service-Worker-Allowed', '/accueil/'.$wedding->checkin_key)
            ->header('Cache-Control', 'no-cache');
    }

    /**
     * Fait entrer un invité. Une invitation de plusieurs places demande
     * d'abord combien de personnes entrent (« choisir ») : une famille peut
     * arriver en plusieurs fois, chaque passage s'ajoute.
     *
     * @param  array{people: ?int, names: ?string}  $arrival
     */
    private function admit(Guest $guest, Wedding $wedding, array $arrival): JsonResponse
    {
        if ($guest->rsvp_status !== RsvpStatus::Confirme) {
            $reason = $guest->rsvp_status === RsvpStatus::Decline
                ? 'Cet invité avait décliné l\'invitation.'
                : 'Cet invité n\'a pas confirmé sa présence.';

            return $this->result('refuse', $guest, $wedding, $reason);
        }

        if ($guest->remainingSeats() === 0) {
            $message = $guest->seats() > 1
                ? "Toute l'invitation est déjà entrée ({$guest->arrivedPeople()} personnes)."
                : 'Déjà entré à '.$guest->checked_in_at->format('H\hi').'.';

            return $this->result('deja', $guest, $wedding, $message);
        }

        // Plusieurs places libres et nombre pas encore précisé : l'accueil choisit.
        if ($arrival['people'] === null && $guest->remainingSeats() > 1) {
            return $this->result('choisir', $guest, $wedding, 'Combien de personnes entrent ?');
        }

        $admitted = $guest->checkIn($arrival['people'], names: $arrival['names']);

        if ($admitted === 0) {
            return $this->result('deja', $guest, $wedding, 'Toutes les places viennent d\'être utilisées par un autre téléphone.');
        }

        $guest->load('arrivals');
        $message = $guest->seats() > 1 && $guest->remainingSeats() > 0
            ? "Encore {$guest->remainingSeats()} place(s) pour cette invitation."
            : 'Bienvenue !';

        return $this->result('ok', $guest, $wedding, $message, $admitted);
    }

    private function result(string $status, ?Guest $guest, Wedding $wedding, string $message, ?int $admitted = null): JsonResponse
    {
        return response()->json([
            'status' => $status,
            'message' => $message,
            'admitted' => $admitted,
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
            'max_people' => $guest->seats(),
            'expected' => $guest->expected_people,
            'arrived' => $guest->arrivedPeople(),
            'remaining' => $guest->remainingSeats(),
            'arrivals' => $guest->arrivals->map(fn (CheckinArrival $arrival) => [
                'at' => $arrival->arrived_at->format('H\hi'),
                'people' => $arrival->people,
                'names' => $arrival->names,
            ])->values()->all(),
            'companions' => array_values(array_filter($guest->companion_names ?? [])),
            'table' => $guest->table_label,
            'events' => $guest->attendingEvents()->pluck('title')->all(),
            'status' => $guest->rsvp_status->value,
            'checked_in_at' => $guest->checked_in_at?->format('H\hi'),
        ];
    }

    private function unlocked(Request $request, Wedding $wedding): bool
    {
        if ($request->session()->get($this->sessionKey($wedding)) === true) {
            return true;
        }

        // Session expirée mais accès mémorisé sur le téléphone : on le reprend.
        if ($this->validRememberToken($wedding, (string) $request->cookie($this->cookieName($wedding)))) {
            $request->session()->put($this->sessionKey($wedding), true);

            return true;
        }

        return false;
    }

    private function authorizeStaff(Request $request, Wedding $wedding): void
    {
        abort_unless($wedding->is_active && $this->unlocked($request, $wedding), 403, 'Accès réservé.');
    }

    private function sessionKey(Wedding $wedding): string
    {
        return 'checkin.'.$wedding->id;
    }

    private function cookieName(Wedding $wedding): string
    {
        return 'ouiday_accueil_'.$wedding->id;
    }

    /**
     * Jeton « expiration|signature » lié au PIN actuel : changer le PIN
     * déconnecte tous les téléphones de l'accueil.
     */
    private function rememberToken(Wedding $wedding, Carbon $expiresAt): string
    {
        $expires = $expiresAt->getTimestamp();

        return $expires.'|'.$this->signature($wedding, $expires);
    }

    private function validRememberToken(Wedding $wedding, string $token): bool
    {
        [$expires, $signature] = array_pad(explode('|', $token, 2), 2, '');

        return ctype_digit($expires)
            && (int) $expires > now()->getTimestamp()
            && hash_equals($this->signature($wedding, (int) $expires), $signature);
    }

    private function signature(Wedding $wedding, int $expires): string
    {
        return hash_hmac('sha256', $wedding->id.'|'.$expires.'|'.$wedding->checkin_pin, (string) config('app.key'));
    }
}
