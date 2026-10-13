<?php

namespace App\Support;

use App\Models\Guest;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * QR code du billet d'entrée d'un invité.
 *
 * Il encode l'adresse /billet/{code d'entrée} : scanné avec n'importe quel
 * appareil photo, il ouvre une page « billet » ; scanné depuis la page
 * Accueil, il enregistre l'arrivée. Il ne donne jamais accès à l'invitation.
 */
class TicketQr
{
    /** SVG léger pour la page invité (les modules prennent la couleur CSS courante). */
    public static function svg(Guest $guest): string
    {
        return self::svgFor($guest->ticket_url);
    }

    /** QR code SVG d'une adresse quelconque (ex : l'album photo posé sur les tables). */
    public static function svgFor(string $url): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => false,
            'svgAddXmlHeader' => false,
            'eccLevel' => 'M',
            'quietzoneSize' => 2,
            'drawLightModules' => false,
            'connectPaths' => true,
        ]);

        $svg = (new QRCode($options))->render($url);

        // Couleur héritée du CSS (thème) plutôt qu'un noir figé.
        return str_replace('fill="#000"', 'fill="currentColor"', $svg);
    }

    /** PNG (data URI) pour le PDF, en noir sur blanc pour une lecture fiable. */
    public static function pngDataUri(Guest $guest): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'eccLevel' => 'M',
            'scale' => 10,
            'quietzoneSize' => 2,
        ]);

        return (new QRCode($options))->render($guest->ticket_url);
    }
}
