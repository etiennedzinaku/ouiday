<?php

namespace App\Http\Controllers;

use App\Enums\RsvpStatus;
use App\Http\Requests\RsvpRequest;
use App\Models\Event;
use App\Models\Guest;
use App\Notifications\GiftDeclared;
use App\Notifications\GuestResponded;
use App\Notifications\SharedLinkSuspected;
use App\Support\CoupleNotifier;
use App\Support\LinkPreviewBot;
use App\Support\OgImage;
use App\Support\PublicLocale;
use App\Support\ThemePalette;
use App\Support\TicketPdf;
use App\Support\TicketQr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Page invité publique : /i/{token}.
 *
 * Aucun compte : le jeton secret de 32 caractères identifie l'invité.
 * Un même gabarit sert tous les mariages ; seul le thème change.
 */
class InvitationController extends Controller
{
    /** Cookie anonyme qui reconnaît un téléphone (détection des liens transférés). */
    private const DEVICE_COOKIE = 'ouiday_d';

    public function show(Request $request, Guest $guest): Response
    {
        $wedding = $guest->wedding;

        // Mariage désactivé par l'admin : l'invitation n'est plus accessible.
        abort_unless($wedding->is_active, 404);

        $locale = PublicLocale::apply($request, $guest->preferredLocale());
        $deviceId = $request->cookie(self::DEVICE_COOKIE) ?: Str::random(32);

        // WhatsApp charge la page pour fabriquer l'aperçu du lien : ce n'est pas l'invité.
        // Les mariés qui testent le lien depuis leur espace ne comptent pas non plus.
        if (! LinkPreviewBot::is($request) && ! $request->user()?->can('manageGuests', $wedding)) {
            $guest->markAsOpened();

            if ($guest->recordDevice($deviceId)) {
                CoupleNotifier::send($wedding, new SharedLinkSuspected($guest));
            }
        }

        // Uniquement les événements auxquels CET invité est convié.
        $events = $guest->events;

        // Compte à rebours vers le premier moment auquel l'invité est attendu.
        $countdownTarget = $events->first()?->starts_at ?? $wedding->wedding_date->copy()->setTime(10, 0);

        $isOver = $wedding->isOver();

        $html = view('invitation.show', [
            'guest' => $guest,
            'wedding' => $wedding,
            'events' => $events,
            'theme' => $wedding->theme,
            'countdownTarget' => $countdownTarget,
            'rsvpOpen' => $wedding->isRsvpOpen() && ! $isOver,
            'justAnswered' => session('rsvp_saved', false),
            'giftSaved' => session('gift_saved', false),
            'guestbook' => $wedding->guestbookMessages(),
            // Couleurs personnalisées éventuelles, par-dessus le thème.
            'palette' => ThemePalette::build($wedding->theme, $wedding->custom_colors),
            // Image de l'aperçu du lien sur WhatsApp (prénoms, date, thème).
            'ogImage' => OgImage::forWedding($wedding),
            // Billet d'entrée affiché sur la page, uniquement pour les confirmés.
            'ticketQr' => $guest->hasTicket() && ! $isOver ? TicketQr::svg($guest) : null,
            // Repère de la table dans la salle (plan de tables).
            'seatingTable' => $guest->table_name ? $wedding->seatingTables()->firstWhere('name', $guest->table_name) : null,
            // Après le mariage : remerciements et album photo.
            'isOver' => $isOver,
            'photos' => $wedding->album_enabled ? $wedding->photos()->visible()->limit(60)->get() : collect(),
            // Bénédiction vocale déjà laissée par l'invité (à réécouter).
            'myBlessing' => $wedding->voice_blessings_enabled ? $guest->voiceBlessing : null,
            // Jeu des mariés activé et préparé (au moins une question).
            'quizReady' => $wedding->quiz_enabled && $wedding->quizQuestions()->exists(),
            'locale' => $locale,
        ])->render();

        // Page personnelle : jamais mise en cache par un intermédiaire.
        return response($html)
            ->header('Cache-Control', 'private, no-cache')
            ->withCookie(cookie()->forever(self::DEVICE_COOKIE, $deviceId, httpOnly: true));
    }

    public function respond(RsvpRequest $request, Guest $guest): RedirectResponse
    {
        $wedding = $guest->wedding;

        abort_unless($wedding->is_active, 404);
        PublicLocale::apply($request, $guest->preferredLocale());

        $redirect = redirect()->to(route('invitation.show', $guest->token).'#reponse');

        if (! $wedding->isRsvpOpen()) {
            return $redirect->withErrors(['rsvp_status' => __('La date limite de réponse est dépassée.')]);
        }

        $guest->respond(
            RsvpStatus::from($request->validated('rsvp_status')),
            (int) $request->validated('companions_count', 0),
            $request->validated('message_to_couple'),
            $request->boolean('message_is_public'),
            // Cases « je viendrai à... » affichées : leur absence veut dire « aucun ».
            $request->has('events_shown') ? array_map('intval', (array) $request->validated('events', [])) : null,
            (array) $request->validated('companion_names', []),
        );

        CoupleNotifier::send($wedding, new GuestResponded($guest->fresh(['wedding', 'events'])));

        return $redirect->with('rsvp_saved', true);
    }

    /**
     * « J'ai participé à la cagnotte » : l'invité prévient les mariés de son
     * geste (le paiement lui-même se fait par Mobile Money, hors du site).
     */
    public function gift(Request $request, Guest $guest): RedirectResponse
    {
        abort_unless($guest->wedding->is_active, 404);
        PublicLocale::apply($request, $guest->preferredLocale());

        $data = $request->validate([
            'gift_amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'gift_note' => ['nullable', 'string', 'max:300'],
        ]);

        $alreadyDeclared = $guest->gift_declared_at !== null;
        $guest->declareGift($data['gift_amount'] ?? null, $data['gift_note'] ?? null);

        if (! $alreadyDeclared) {
            CoupleNotifier::send($guest->wedding, new GiftDeclared($guest));
        }

        return redirect()->to(route('invitation.show', $guest->token).'#cadeaux')->with('gift_saved', true);
    }

    /**
     * Invitation PDF avec billet d'entrée (QR code), réservée aux invités
     * qui ont confirmé leur présence.
     */
    public function ticket(Request $request, Guest $guest): SymfonyResponse
    {
        abort_unless($guest->wedding->is_active, 404);
        PublicLocale::apply($request, $guest->preferredLocale());

        if (! $guest->hasTicket()) {
            return redirect()->to(route('invitation.show', $guest->token).'#reponse')
                ->withErrors(['rsvp_status' => __('Votre billet d\'entrée sera disponible dès que vous aurez confirmé votre présence.')]);
        }

        return TicketPdf::download($guest);
    }

    /**
     * Fichier agenda (.ics) d'un événement, pour iPhone et autres calendriers.
     * Seulement pour un événement auquel l'invité est convié.
     */
    public function calendar(Guest $guest, Event $event): Response
    {
        abort_unless($guest->wedding->is_active, 404);
        abort_unless($guest->events()->whereKey($event->id)->exists(), 404);

        return response($event->toIcs($guest->wedding->couple_names), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.Str::slug($event->title).'.ics"',
        ]);
    }
}
