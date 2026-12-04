<?php

namespace App\Enums;

use App\Models\Wedding;

/**
 * De quel côté vient un invité : chacun des mariés envoie les invitations
 * à ses propres invités. Un ami commun apparaît chez les deux.
 */
enum GuestSide: string
{
    case Groom = 'marie';
    case Bride = 'mariee';
    case Both = 'commun';

    /** Le prénom du marié, de la mariée, ou des deux. */
    public function label(Wedding $wedding): string
    {
        return match ($this) {
            self::Groom => $wedding->groom_name,
            self::Bride => $wedding->bride_name,
            self::Both => $wedding->groom_name.' et '.$wedding->bride_name,
        };
    }

    /** Côtés dont l'onglet montre cet invité (un invité commun est chez les deux). */
    public function includes(self $side): bool
    {
        return $this === $side || $this === self::Both;
    }
}
