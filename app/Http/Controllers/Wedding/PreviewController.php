<?php

namespace App\Http\Controllers\Wedding;

use App\Enums\InvitationLayout;
use App\Enums\RsvpStatus;
use App\Enums\WeddingTheme;
use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\Wedding;
use App\Support\InvitationQuiz;
use App\Support\ThemePalette;
use App\Support\TicketQr;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Aperçu d'une invitation pour l'admin, avec un invité fictif.
 *
 * Le style, le thème et les couleurs peuvent être passés dans l'URL (?layout=&theme=&accent=
 * &background=) : la fiche admin affiche ainsi l'aperçu en direct pendant
 * le choix des couleurs, sans rien enregistrer.
 */
class PreviewController extends Controller
{
    /** Jeton fictif (32 caractères) : les liens générés restent valides mais ne mènent à rien. */
    private const FAKE_TOKEN = 'APERCUouidayAPERCUouidayAPERCU00';

    public function __invoke(Request $request, Wedding $wedding): Response
    {
        $this->authorize('update', $wedding);

        $preview = clone $wedding;
        if ($theme = WeddingTheme::tryFrom((string) $request->query('theme'))) {
            $preview->theme = $theme;
        }
        if ($layout = InvitationLayout::tryFrom((string) $request->query('layout'))) {
            $preview->layout = $layout;
        }
        if ($request->hasAny(['accent', 'background'])) {
            $preview->custom_colors = array_filter([
                'accent' => ThemePalette::hex($request->query('accent')),
                'background' => ThemePalette::hex($request->query('background')),
            ]);
        }

        $guest = new Guest(['display_name' => 'Famille Mensah', 'full_name' => 'Famille Mensah', 'max_companions' => 2]);
        $guest->token = self::FAKE_TOKEN;
        $guest->setRelation('wedding', $preview);
        $guest->setRelation('events', $wedding->events);

        $events = $wedding->events;

        // Carte et billet (réception à part) : la carte telle que l'invité la verra.
        if ($preview->layout === InvitationLayout::Carte) {
            $guest->forceFill(['rsvp_status' => RsvpStatus::Confirme, 'companions_count' => 2, 'checkin_code' => 'APERCU000000']);

            return response(view('invitation.card', [
                'guest' => $guest,
                'wedding' => $preview,
                'isOver' => false,
                'ticketQr' => TicketQr::svgFor(url('/')),
                'ogImage' => null,
                'justAnswered' => false,
                'preview' => true,
            ])->render())->header('Cache-Control', 'no-store');
        }

        $html = view('invitation.show', [
            'guest' => $guest,
            'wedding' => $preview,
            'events' => $events,
            'theme' => $preview->theme,
            'countdownTarget' => $events->first()?->starts_at ?? $preview->wedding_date->copy()->setTime(10, 0),
            'rsvpOpen' => true,
            'justAnswered' => false,
            'guestbook' => $wedding->guestbookMessages(),
            'palette' => ThemePalette::build($preview->theme, $preview->custom_colors),
            'ticketQr' => null,
            // Le quiz s'affiche dans l'aperçu (bouton d'envoi désactivé).
            'quizQuestions' => InvitationQuiz::isOpen($wedding) ? $wedding->quizQuestions()->get() : collect(),
            'quizPlayed' => false,
            'preview' => true,
        ])->render();

        return response($html)->header('Cache-Control', 'no-store');
    }
}
