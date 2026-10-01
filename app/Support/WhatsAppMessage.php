<?php

namespace App\Support;

use App\Models\Guest;
use App\Models\Wedding;

/**
 * Message WhatsApp d'envoi de l'invitation.
 *
 * Le couple peut personnaliser le texte avec des repères remplacés pour
 * chaque invité : {nom}, {couple}, {date}, {date_limite}, {lien}.
 */
class WhatsAppMessage
{
    public const PLACEHOLDERS = [
        '{nom}' => 'Nom affiché de l\'invité (ex : Tante Yawa)',
        '{couple}' => 'Vos prénoms (ex : Kossi & Ella)',
        '{date}' => 'Date du mariage',
        '{date_limite}' => 'Date limite de réponse',
        '{lien}' => 'Lien personnel de l\'invitation (indispensable)',
    ];

    public static function defaultTemplate(): string
    {
        return "Bonjour {nom} 😊\n\n"
            ."{couple} ont la joie de vous inviter à leur mariage, le {date}.\n\n"
            ."Votre invitation personnelle est ici 👇\n{lien}\n\n"
            .'Merci de nous répondre avant le {date_limite}. À très bientôt ! 💍';
    }

    public static function template(Wedding $wedding): string
    {
        return filled($wedding->whatsapp_template) ? $wedding->whatsapp_template : self::defaultTemplate();
    }

    /** Texte final pour un invité. Le lien est ajouté s'il a été oublié du modèle. */
    public static function render(Guest $guest, ?Wedding $wedding = null): string
    {
        $wedding ??= $guest->wedding;
        $template = self::template($wedding);

        if (! str_contains($template, '{lien}')) {
            $template .= "\n\n{lien}";
        }

        return strtr($template, [
            '{nom}' => $guest->display_name,
            '{couple}' => $wedding->couple_names,
            '{date}' => $wedding->wedding_date->translatedFormat('l j F Y'),
            '{date_limite}' => $wedding->rsvp_deadline?->translatedFormat('j F') ?? 'dès que possible',
            '{lien}' => $guest->invitation_url,
        ]);
    }

    /**
     * Lien wa.me : vers le numéro de l'invité s'il est connu, sinon WhatsApp
     * propose de choisir le contact.
     */
    public static function url(Guest $guest, ?Wedding $wedding = null): string
    {
        $number = PhoneNumber::forWhatsApp($guest->phone);

        return 'https://wa.me/'.($number ?? '').'?text='.rawurlencode(self::render($guest, $wedding));
    }
}
