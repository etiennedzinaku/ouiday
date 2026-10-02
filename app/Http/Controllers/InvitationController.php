<?php

namespace App\Http\Controllers;

use App\Enums\RsvpStatus;
use App\Http\Requests\RsvpRequest;
use App\Models\Event;
use App\Models\Guest;
use App\Support\LinkPreviewBot;
use App\Support\OgImage;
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
    public function show(Request $request, Guest $guest): Response
    {
        $wedding = $guest->wedding;

        // Mariage désactivé par l'admin : l'invitation n'est plus accessible.
        abort_unless($wedding->is_active, 404);

        // WhatsApp charge la page pour fabriquer l'aperçu du lien : ce n'est pas l'invité.
        if (! LinkPreviewBot::is($request)) {
            $guest->markAsOpened();
        }

        // Uniquement les événements auxquels CET invité est convié.
        $events = $guest->events;

        // Compte à rebours vers le premier moment auquel l'invité est attendu.
        $countdownTarget = $events->first()?->starts_at ?? $wedding->wedding_date->copy()->setTime(10, 0);

        $html = view('invitation.show', [
            'guest' => $guest,
            'wedding' => $wedding,
            'events' => $events,
            'theme' => $wedding->theme,
            'countdownTarget' => $countdownTarget,
            'rsvpOpen' => $wedding->isRsvpOpen(),
            'justAnswered' => session('rsvp_saved', false),
            'guestbook' => $wedding->guestbookMessages(),
            // Couleurs personnalisées éventuelles, par-dessus le thème.
            'palette' => ThemePalette::build($wedding->theme, $wedding->custom_colors),
            // Image de l'aperçu du lien sur WhatsApp (prénoms, date, thème).
            'ogImage' => OgImage::forWedding($wedding),
            // Billet d'entrée affiché sur la page, uniquement pour les confirmés.
            'ticketQr' => $guest->hasTicket() ? TicketQr::svg($guest) : null,
        ])->render();

        // Page personnelle : jamais mise en cache par un intermédiaire.
        return response($html)->header('Cache-Control', 'private, no-cache');
    }

    public function respond(RsvpRequest $request, Guest $guest): RedirectResponse
    {
        $wedding = $guest->wedding;

        abort_unless($wedding->is_active, 404);

        $redirect = redirect()->to(route('invitation.show', $guest->token).'#reponse');

        if (! $wedding->isRsvpOpen()) {
            return $redirect->withErrors(['rsvp_status' => 'La date limite de réponse est dépassée.']);
        }

        $guest->respond(
            RsvpStatus::from($request->validated('rsvp_status')),
            (int) $request->validated('companions_count', 0),
            $request->validated('message_to_couple'),
            $request->boolean('message_is_public'),
        );

        return $redirect->with('rsvp_saved', true);
    }

    /**
     * Invitation PDF avec billet d'entrée (QR code), réservée aux invités
     * qui ont confirmé leur présence.
     */
    public function ticket(Guest $guest): SymfonyResponse
    {
        abort_unless($guest->wedding->is_active, 404);

        if (! $guest->hasTicket()) {
            return redirect()->to(route('invitation.show', $guest->token).'#reponse')
                ->withErrors(['rsvp_status' => 'Votre billet d\'entrée sera disponible dès que vous aurez confirmé votre présence.']);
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
