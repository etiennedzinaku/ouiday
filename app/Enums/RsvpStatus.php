<?php

namespace App\Enums;

/**
 * Réponse d'un invité à l'invitation.
 */
enum RsvpStatus: string
{
    case EnAttente = 'en_attente';
    case Confirme = 'confirme';
    case Decline = 'decline';

    public function label(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente',
            self::Confirme => 'Confirmé',
            self::Decline => 'Décliné',
        };
    }
}
