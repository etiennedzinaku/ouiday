<?php

namespace App\Enums;

/**
 * Thèmes visuels disponibles pour la page invité.
 *
 * Chaque thème correspond à un jeu de variables (couleurs, polices,
 * ornements) appliqué au même gabarit Blade. Ajouter un thème = ajouter
 * un cas ici + son fichier de variables, sans toucher au gabarit.
 */
enum WeddingTheme: string
{
    case RoyalKente = 'royal_kente';
    case EleganceOr = 'elegance_or';
    case JardinFloral = 'jardin_floral';

    public function label(): string
    {
        return match ($this) {
            self::RoyalKente => 'Royal Kente',
            self::EleganceOr => 'Élégance Or',
            self::JardinFloral => 'Jardin Floral',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::RoyalKente => 'Or, vert profond et terre, motifs inspirés des pagnes kente.',
            self::EleganceOr => 'Ivoire, blanc cassé et doré, typographie raffinée.',
            self::JardinFloral => 'Pastels et fleurs, ambiance douce et romantique.',
        };
    }
}
