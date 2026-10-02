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

    public function label(): string
    {
        return match ($this) {
            self::Defile => 'Défilement',
            self::Stories => 'Stories',
            self::Livret => 'Livret',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Defile => 'Une page qui défile, chaque section entre en scène.',
            self::Stories => 'Plein écran, l\'invité touche pour passer à la suite, comme les statuts.',
            self::Livret => 'Un faire-part qui s\'ouvre en deux volets, puis des pages qui se tournent.',
        };
    }
}
