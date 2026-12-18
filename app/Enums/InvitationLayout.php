<?php

namespace App\Enums;

/**
 * Façon dont l'invitation se déroule sous les yeux de l'invité.
 *
 * Indépendant du thème (couleurs, polices, ornements) : chaque style
 * fonctionne avec chaque thème, et affiche exactement le même contenu.
 */
enum InvitationLayout: string
{
    /** Une longue page qui défile, chaque section entre en scène. */
    case Defile = 'defile';

    /** Plein écran, page après page, comme les statuts WhatsApp. */
    case Stories = 'stories';

    /** Un faire-part qui s'ouvre en deux volets, puis des pages qui se tournent. */
    case Livret = 'livret';

    /**
     * Une carte simple avec le billet QR tout de suite, sans enveloppe ni
     * réponse à donner : idéal pour une réception à part. Les invités sont
     * attendus d'office avec toutes leurs places.
     */
    case Carte = 'carte';

    public function label(): string
    {
        return match ($this) {
            self::Defile => 'Défilement',
            self::Stories => 'Stories',
            self::Livret => 'Livret',
            self::Carte => 'Carte et billet',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Defile => 'Une page qui défile, chaque section entre en scène.',
            self::Stories => 'Plein écran, l\'invité touche pour passer à la suite, comme les statuts.',
            self::Livret => 'Un faire-part qui s\'ouvre en deux volets, puis des pages qui se tournent.',
            self::Carte => 'Une carte simple avec le QR code d\'entrée tout de suite, sans réponse à donner. Idéal pour une réception.',
        };
    }
}
