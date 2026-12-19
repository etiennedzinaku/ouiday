<?php

namespace App\Http\Controllers\Couple;

use App\Enums\GuestSide;
use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\Wedding;
use App\Support\CurrentWedding;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

/**
 * Base des contrôleurs de l'espace de gestion : chaque action porte sur le
 * mariage du couple connecté (ou celui choisi par l'organisateur ou l'admin),
 * jamais sur celui d'un autre.
 */
abstract class CoupleController extends Controller
{
    /**
     * Les seules pages ouvertes au couple : sa liste d'invités (et leur
     * répartition entre les mariés), l'envoi des invitations sur WhatsApp, les messages reçus, et la consultation de
     * l'album, des bénédictions vocales et des résultats du quiz de
     * l'invitation (sans rien y modifier). Tout le
     * reste est préparé par l'équipe (ou l'organisateur).
     *
     * @var list<string>
     */
    public const COUPLE_ROUTES = [
        'couple.guests.index',
        'couple.guests.send',
        'couple.guests.whatsapp',
        'couple.guests.sent',
        'couple.guests.side',
        // Les mariés complètent eux-mêmes : numéro manquant, famille à scinder.
        'couple.guests.phone',
        'couple.guests.split',
        'couple.guests.split.store',
        'couple.messages',
        'couple.album',
        'couple.album.download',
        'couple.album.qr',
        'couple.blessings',
        'couple.blessings.download',
        'couple.blessings.play',
        'couple.quiz.results',
    ];

    protected function wedding(Request $request): Wedding
    {
        $wedding = CurrentWedding::for($request);

        // Organisateur qui n'a pas encore choisi de mariage : retour à sa liste.
        if (! $wedding && $request->user()->isOrganizer()) {
            throw new HttpResponseException(redirect()->route('organizer.dashboard'));
        }

        // Admin qui n'a pas encore choisi de mariage : retour à la liste.
        if (! $wedding && $request->user()->isAdmin()) {
            throw new HttpResponseException(redirect()->route('admin.dashboard'));
        }

        abort_unless($wedding, 404, 'Votre mariage n\'est pas encore configuré.');
        $this->authorize($request->routeIs(self::COUPLE_ROUTES) ? 'sendInvitations' : 'manageGuests', $wedding);

        return $wedding;
    }

    /**
     * Onglet « invités de… » demandé : marié, mariée, une autre personne
     * de ce mariage (son identifiant), à répartir (réservé à l'admin, qui
     * fait la répartition), ou toute la liste (null).
     */
    protected function side(Request $request, Wedding $wedding): ?string
    {
        $side = (string) $request->query('cote');

        if (ctype_digit($side)) {
            return $wedding->hosts()->whereKey((int) $side)->exists() ? $side : null;
        }

        if ($side === Guest::UNASSIGNED_SIDE) {
            return $request->user()->isAdmin() ? $side : null;
        }

        return GuestSide::tryFrom($side) ? $side : null;
    }

    /**
     * Nombre d'invités de chaque côté, pour les onglets (les invités communs
     * comptent chez les deux), et de chaque autre personne (par identifiant).
     *
     * @return array<string|int, int>
     */
    protected function sideCounts(Wedding $wedding): array
    {
        $guests = fn () => $wedding->guests()->real()->toBase();
        $bySide = $guests()->selectRaw('side, count(*) as total')->groupBy('side')->pluck('total', 'side');
        $byHost = $guests()->whereNotNull('host_id')->selectRaw('host_id, count(*) as total')->groupBy('host_id')->pluck('total', 'host_id');
        $count = fn (string $side): int => (int) ($bySide[$side] ?? 0);

        return [
            'tous' => (int) $bySide->sum(),
            GuestSide::Groom->value => $count(GuestSide::Groom->value) + $count(GuestSide::Both->value),
            GuestSide::Bride->value => $count(GuestSide::Bride->value) + $count(GuestSide::Both->value),
            Guest::UNASSIGNED_SIDE => $guests()->whereNull('side')->whereNull('host_id')->count(),
        ] + $wedding->hosts->mapWithKeys(fn ($host) => [$host->id => (int) ($byHost[$host->id] ?? 0)])->all();
    }

    /** Un invité de CE mariage (sinon 404, même si l'identifiant existe ailleurs). */
    protected function guestOf(Wedding $wedding, Guest $guest): Guest
    {
        abort_unless($guest->wedding_id === $wedding->id, 404);

        return $guest;
    }
}
