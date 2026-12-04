<?php

namespace App\Enums;

use App\Models\Wedding;

/**
 * De quel côté vient un invité : chacun des mariés envoie les invitations
 * à ses propres invités.
 */
enum GuestSide: string
{
    case Groom = 'marie';
    case Bride = 'mariee';

    /** Le prénom du marié ou de la mariée. */
    public function label(Wedding $wedding): string
    {
        return match ($this) {
            self::Groom => $wedding->groom_name,
            self::Bride => $wedding->bride_name,
        };
    }
}
