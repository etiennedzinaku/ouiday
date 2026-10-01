<?php

namespace App\Http\Controllers;

use App\Enums\RsvpStatus;
use App\Http\Requests\RsvpRequest;
use App\Models\Guest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/**
 * Page invité publique : /i/{token}.
 *
 * Aucun compte : le jeton secret de 32 caractères identifie l'invité.
 * Un même gabarit sert tous les mariages ; seul le thème change.
 */
class InvitationController extends Controller
{
    public function show(Guest $guest): Response
    {
        $wedding = $guest->wedding;

        // Mariage désactivé par l'admin : l'invitation n'est plus accessible.
        abort_unless($wedding->is_active, 404);

        $guest->markAsOpened();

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
        );

        return $redirect->with('rsvp_saved', true);
    }
}
