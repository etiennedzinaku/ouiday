<?php

namespace App\Http\Controllers\Couple;

use App\Models\Guest;
use App\Support\PhoneNumber;
use App\Support\WhatsAppMessage;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Envoi en série sur WhatsApp : invitations, relances et remerciements.
 *
 * WhatsApp ne permet pas d'envoyer des messages personnalisés à plusieurs
 * personnes d'un coup depuis un lien (il faudrait l'API payante de Meta).
 * On enchaîne donc les invités : le couple touche « Envoyer », WhatsApp
 * s'ouvre avec le message prêt, et à son retour sur la page l'invité
 * suivant est déjà affiché. Aucune recherche de contact, aucun copier-coller.
 */
class BulkSendController extends CoupleController
{
    /**
     * Groupes proposés : clé => [titre, description, filtre de la liste, type de message].
     */
    public const SEGMENTS = [
        'non_envoye' => ['Pas encore envoyées', 'Ceux qui n\'ont pas encore reçu leur invitation.', 'non_envoye', WhatsAppMessage::INVITATION],
        'en_attente' => ['Relance des retardataires', 'Un petit rappel à ceux qui ont reçu l\'invitation mais n\'ont pas répondu.', 'relance', WhatsAppMessage::RELANCE],
        'non_ouvert' => ['Pas encore ouvertes', 'Ceux qui n\'ont pas encore ouvert leur lien.', 'non_ouvert', WhatsAppMessage::INVITATION],
        'tous' => ['Tout le monde', 'Toute votre liste, du premier au dernier.', null, WhatsAppMessage::INVITATION],
        'merci' => ['Remerciements', 'Après le mariage : un merci aux invités venus, avec le lien de l\'album photo.', 'arrive', WhatsAppMessage::MERCI],
    ];

    public function __invoke(Request $request): View
    {
        $wedding = $this->wedding($request);
        $segment = array_key_exists($request->query('groupe'), self::SEGMENTS) ? $request->query('groupe') : null;
        $side = $this->side($request, $wedding);

        $counts = collect(self::SEGMENTS)->map(fn ($s) => $wedding->guests()->real()->side($side)->filter($s[2])->count());

        $kind = $segment ? self::SEGMENTS[$segment][3] : WhatsAppMessage::INVITATION;
        $sentColumn = WhatsAppMessage::sentColumn($kind);

        $queue = $segment === null ? collect() : $wedding->guests()
            ->real()
            ->side($side)
            ->filter(self::SEGMENTS[$segment][2])
            ->orderBy('display_name')
            ->get()
            ->map(fn (Guest $guest) => [
                'id' => $guest->id,
                'name' => $guest->display_name,
                'fullName' => $guest->full_name,
                'phoneLabel' => $guest->phone ? PhoneNumber::format($guest->phone) : null,
                'phone' => PhoneNumber::forWhatsApp($guest->phone),
                'text' => WhatsAppMessage::render($guest, $wedding, $kind),
                'markUrl' => route('couple.guests.sent', [$guest, 'type' => $kind]),
                'alreadySent' => $guest->{$sentColumn} !== null,
            ])
            ->values();

        return view('couple.guests.send', [
            'wedding' => $wedding,
            'segment' => $segment,
            'side' => $side,
            'sideCounts' => $this->sideCounts($wedding),
            'counts' => $counts,
            'queue' => $queue,
            'kind' => $kind,
            'isOver' => $wedding->isOver(),
        ]);
    }
}
