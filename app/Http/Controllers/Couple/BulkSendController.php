<?php

namespace App\Http\Controllers\Couple;

use App\Models\Guest;
use App\Support\PhoneNumber;
use App\Support\WhatsAppMessage;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Envoi en série des invitations sur WhatsApp.
 *
 * WhatsApp ne permet pas d'envoyer des messages personnalisés à plusieurs
 * personnes d'un coup depuis un lien (il faudrait l'API payante de Meta).
 * On enchaîne donc les invités : le couple touche « Envoyer », WhatsApp
 * s'ouvre avec le message prêt, et à son retour sur la page l'invité
 * suivant est déjà affiché. Aucune recherche de contact, aucun copier-coller.
 */
class BulkSendController extends CoupleController
{
    /** Groupes proposés : clé => [titre, description]. */
    public const SEGMENTS = [
        'non_envoye' => ['Pas encore envoyées', 'Ceux qui n\'ont pas encore reçu leur invitation.'],
        'en_attente' => ['Sans réponse', 'Relancer ceux qui n\'ont pas encore répondu.'],
        'non_ouvert' => ['Pas encore ouvertes', 'Ceux qui n\'ont pas encore ouvert leur lien.'],
        'tous' => ['Tout le monde', 'Toute votre liste, du premier au dernier.'],
    ];

    public function __invoke(Request $request): View
    {
        $wedding = $this->wedding($request);
        $segment = array_key_exists($request->query('groupe'), self::SEGMENTS) ? $request->query('groupe') : null;

        $counts = collect(self::SEGMENTS)->map(fn ($s, $key) => $wedding->guests()->filter($key === 'tous' ? null : $key)->count());

        $queue = $segment === null ? collect() : $wedding->guests()
            ->filter($segment === 'tous' ? null : $segment)
            ->orderBy('display_name')
            ->get()
            ->map(fn (Guest $guest) => [
                'id' => $guest->id,
                'name' => $guest->display_name,
                'fullName' => $guest->full_name,
                'phoneLabel' => $guest->phone ? PhoneNumber::format($guest->phone) : null,
                'phone' => PhoneNumber::forWhatsApp($guest->phone),
                'text' => WhatsAppMessage::render($guest, $wedding),
                'markUrl' => route('couple.guests.sent', $guest),
                'alreadySent' => $guest->invitation_sent_at !== null,
            ])
            ->values();

        return view('couple.guests.send', [
            'wedding' => $wedding,
            'segment' => $segment,
            'counts' => $counts,
            'queue' => $queue,
        ]);
    }
}
