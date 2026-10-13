<?php

namespace App\Support;

use App\Models\Guest;
use App\Models\Wedding;

/**
 * Messages WhatsApp envoyés aux invités :
 * - invitation : le premier envoi du lien ;
 * - relance : petit rappel à ceux qui n'ont pas encore répondu ;
 * - merci : après le mariage, aux invités venus.
 *
 * Le couple peut personnaliser chaque texte avec des repères remplacés pour
 * chaque invité : {nom}, {couple}, {date}, {date_limite}, {lien}. Un invité
 * réglé en anglais reçoit le texte par défaut en anglais.
 */
class WhatsAppMessage
{
    public const INVITATION = 'invitation';

    public const RELANCE = 'relance';

    public const MERCI = 'merci';

    public const KINDS = [self::INVITATION, self::RELANCE, self::MERCI];

    /** Colonne du mariage où est gardé le texte personnalisé de chaque type. */
    private const COLUMNS = [
        self::INVITATION => 'whatsapp_template',
        self::RELANCE => 'whatsapp_reminder_template',
        self::MERCI => 'whatsapp_thanks_template',
    ];

    public const PLACEHOLDERS = [
        '{nom}' => 'Nom affiché de l\'invité (ex : Tante Yawa)',
        '{couple}' => 'Vos prénoms (ex : Kossi & Ella)',
        '{date}' => 'Date du mariage',
        '{date_limite}' => 'Date limite de réponse',
        '{lien}' => 'Lien personnel de l\'invitation (indispensable)',
    ];

    public static function defaultTemplate(string $kind = self::INVITATION, string $locale = 'fr'): string
    {
        if ($locale === 'en') {
            return match ($kind) {
                self::RELANCE => "Hello {nom} 😊\n\n"
                    ."Just a gentle reminder from {couple}: we would love to know if you can join us on {date}.\n\n"
                    ."You can reply in one minute here 👇\n{lien}\n\n"
                    .'Thank you for answering before {date_limite}! 💍',
                self::MERCI => "Dear {nom},\n\n"
                    ."Thank you from the bottom of our hearts for celebrating our wedding with us 💛\n\n"
                    ."Relive the day and share your photos here 👇\n{lien}\n\n"
                    .'With love, {couple}',
                default => "Hello {nom} 😊\n\n"
                    ."{couple} are delighted to invite you to their wedding on {date}.\n\n"
                    ."Your personal invitation is here 👇\n{lien}\n\n"
                    .'Please reply before {date_limite}. See you soon! 💍',
            };
        }

        return match ($kind) {
            self::RELANCE => "Bonjour {nom} 😊\n\n"
                ."Petit rappel de {couple} : nous aimerions beaucoup savoir si vous serez des nôtres le {date}.\n\n"
                ."Vous pouvez répondre en une minute ici 👇\n{lien}\n\n"
                .'Merci de répondre avant le {date_limite} ! 💍',
            self::MERCI => "Cher(e) {nom},\n\n"
                ."Merci du fond du cœur d'avoir célébré notre mariage avec nous 💛\n\n"
                ."Revivez la journée et partagez vos photos ici 👇\n{lien}\n\n"
                .'Avec tout notre amour, {couple}',
            default => "Bonjour {nom} 😊\n\n"
                ."{couple} ont la joie de vous inviter à leur mariage, le {date}.\n\n"
                ."Votre invitation personnelle est ici 👇\n{lien}\n\n"
                .'Merci de nous répondre avant le {date_limite}. À très bientôt ! 💍',
        };
    }

    /** Texte du couple s'il l'a personnalisé, sinon le texte par défaut. */
    public static function template(Wedding $wedding, string $kind = self::INVITATION): string
    {
        $custom = $wedding->{self::column($kind)};

        return filled($custom) ? $custom : self::defaultTemplate($kind);
    }

    public static function column(string $kind): string
    {
        return self::COLUMNS[$kind] ?? self::COLUMNS[self::INVITATION];
    }

    /** Texte final pour un invité. Le lien est ajouté s'il a été oublié du modèle. */
    public static function render(Guest $guest, ?Wedding $wedding = null, string $kind = self::INVITATION): string
    {
        $wedding ??= $guest->wedding;
        $locale = $guest->locale ?? $wedding->locale ?? 'fr';
        $custom = $wedding->{self::column($kind)};

        // Texte personnalisé (écrit par le couple) tel quel ; sinon le texte par défaut dans la langue de l'invité.
        $template = filled($custom) ? $custom : self::defaultTemplate($kind, $locale);

        if (! str_contains($template, '{lien}')) {
            $template .= "\n\n{lien}";
        }

        $date = $wedding->wedding_date->locale($locale);
        $deadline = $wedding->rsvp_deadline?->locale($locale);

        return strtr($template, [
            '{nom}' => $guest->display_name,
            '{couple}' => $wedding->couple_names,
            '{date}' => $locale === 'en' ? $date->translatedFormat('l, F j, Y') : $date->translatedFormat('l j F Y'),
            '{date_limite}' => $deadline
                ? ($locale === 'en' ? $deadline->translatedFormat('F j') : $deadline->translatedFormat('j F'))
                : ($locale === 'en' ? 'as soon as possible' : 'dès que possible'),
            '{lien}' => $guest->invitation_url,
        ]);
    }

    /**
     * Lien wa.me : vers le numéro de l'invité s'il est connu, sinon WhatsApp
     * propose de choisir le contact.
     */
    public static function url(Guest $guest, ?Wedding $wedding = null, string $kind = self::INVITATION): string
    {
        $number = PhoneNumber::forWhatsApp($guest->phone);

        return 'https://wa.me/'.($number ?? '').'?text='.rawurlencode(self::render($guest, $wedding, $kind));
    }

    /** Date d'envoi notée sur l'invité pour chaque type de message. */
    public static function sentColumn(string $kind): string
    {
        return match ($kind) {
            self::RELANCE => 'reminder_sent_at',
            self::MERCI => 'thank_you_sent_at',
            default => 'invitation_sent_at',
        };
    }
}
