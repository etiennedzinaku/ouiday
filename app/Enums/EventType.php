<?php

namespace App\Enums;

/**
 * Types d'événements d'un mariage au Togo.
 */
enum EventType: string
{
    /** Cérémonie traditionnelle de la dot. */
    case Dot = 'dot';
    case Mairie = 'mairie';
    case Religieux = 'religieux';
    case Reception = 'reception';
    case Autre = 'autre';

    public function label(): string
    {
        return match ($this) {
            self::Dot => 'Dot',
            self::Mairie => 'Mariage civil',
            self::Religieux => 'Cérémonie religieuse',
            self::Reception => 'Réception',
            self::Autre => 'Autre',
        };
    }
}
