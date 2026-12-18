<?php

namespace App\Support;

use App\Enums\EventType;
use App\Enums\InvitationLayout;
use App\Models\Wedding;
use Illuminate\Support\Facades\DB;

/**
 * Réception envoyée à part : un second « mariage » sur OuiDay, avec sa
 * propre liste d'invités, ses propres liens et billets QR et son propre
 * accueil (lien et code PIN). Il reprend le style du mariage (thème,
 * couleurs, photo, musique) et le même compte couple, qui passe de l'un
 * à l'autre. Les invités du mariage n'en voient rien.
 */
class WeddingReception
{
    public const WELCOME = "Après la cérémonie, nous serions heureux de vous retrouver pour une réception en petit comité, afin de prolonger ensemble la joie de ce jour.\n\nVotre présence nous ferait un immense plaisir.";

    public const WHATSAPP_INVITATION = "Bonjour {nom},\n\n"
        ."Après la cérémonie du {date}, {couple} vous convient à une réception en petit comité, pour prolonger la fête ensemble.\n\n"
        ."Votre invitation personnelle, avec votre billet d'entrée, est ici :\n{lien}\n\n"
        .'Merci de confirmer votre présence avant le {date_limite}. Cette invitation vous est strictement personnelle.';

    public const WHATSAPP_REMINDER = "Bonjour {nom},\n\n"
        ."Petit rappel de {couple} : nous aimerions savoir si vous serez des nôtres à la réception du {date}.\n\n"
        ."Vous pouvez répondre en une minute ici :\n{lien}\n\n"
        .'Merci de répondre avant le {date_limite}.';

    /** Colonnes du mariage reprises telles quelles par la réception. */
    private const COPIED = [
        'user_id', 'organizer_id', 'bride_name', 'groom_name', 'wedding_date', 'city', 'theme', 'layout',
        'cover_photo', 'music_file', 'rsvp_deadline', 'groom_family', 'bride_family',
        'protocol_name', 'protocol_phone', 'custom_colors', 'notify_mode', 'locale', 'local_greeting',
        'blessing_text', 'blessing_source', 'show_hijri_date', 'plan', 'paid_at', 'is_active',
    ];

    public static function createFrom(Wedding $wedding, string $label = 'Réception'): Wedding
    {
        return DB::transaction(function () use ($wedding, $label) {
            $reception = new Wedding;
            $reception->forceFill([
                ...$wedding->only(self::COPIED),
                'label' => $label,
                'parent_id' => $wedding->id,
                // Une carte simple avec le billet QR, sans enveloppe ni réponse à donner.
                'layout' => InvitationLayout::Carte,
                'welcome_message' => self::WELCOME,
                'whatsapp_template' => self::WHATSAPP_INVITATION,
                'whatsapp_reminder_template' => self::WHATSAPP_REMINDER,
                // Une seule réception : pas de livre d'or, d'album, de quiz ni de vocaux à part.
                'guestbook_enabled' => false,
                'album_enabled' => false,
                'quiz_enabled' => false,
                'voice_blessings_enabled' => false,
            ])->save();

            // Le marié et la mariée gardent leur nom de mariage : seul le libellé change.
            $wedding->label ??= 'Mariage';
            $wedding->save();

            // Autres personnes qui invitent (la sœur du marié...) : mêmes onglets.
            foreach ($wedding->hosts as $host) {
                $reception->hosts()->create(['name' => $host->name]);
            }

            // Le moment de la réception, à compléter (heure et lieu) avant l'envoi.
            $reception->events()->create([
                'type' => EventType::Reception,
                'title' => $label,
                'starts_at' => $wedding->wedding_date->copy()->setTime(19, 0),
                'venue_name' => 'Lieu à préciser',
            ]);

            return $reception;
        });
    }
}
