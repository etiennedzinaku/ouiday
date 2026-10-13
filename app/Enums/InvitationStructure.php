<?php

namespace App\Enums;

/**
 * Gabarit de l'invitation : sa construction, au-delà des couleurs.
 *
 * Chaque thème choisit un gabarit (WeddingTheme::structure). Le gabarit
 * fixe l'ouverture, la page d'annonce, la forme des cartes, du compte à
 * rebours et du programme, l'ambiance du fond et l'effet de fête.
 * Fichiers : resources/views/invitation/structures/{gabarit}/
 * (style, hero, opening).
 */
enum InvitationStructure: string
{
    case Papeterie = 'papeterie';
    case Arche = 'arche';
    case Affiche = 'affiche';
    case Tissage = 'tissage';
    case Ciel = 'ciel';
    case Arcade = 'arcade';
    case Editorial = 'editorial';

    public function label(): string
    {
        return match ($this) {
            self::Papeterie => 'Papeterie',
            self::Arche => 'Arche classique',
            self::Affiche => 'Affiche',
            self::Tissage => 'Tissage',
            self::Ciel => 'Ciel',
            self::Arcade => 'Arcade',
            self::Editorial => 'Éditorial',
        };
    }

    /**
     * Effet de fête à l'ouverture et à la confirmation :
     * pétales, confettis, étoiles, carrés tissés ou étoiles à huit branches.
     */
    public function effect(): string
    {
        return match ($this) {
            self::Papeterie, self::Arche, self::Editorial => 'petals',
            self::Affiche => 'confetti',
            self::Tissage => 'squares',
            self::Ciel => 'stars',
            self::Arcade => 'star8',
        };
    }

    /** Nombre d'éléments de l'effet, en proportion (l'éditorial reste discret). */
    public function effectAmount(): float
    {
        return match ($this) {
            self::Editorial => 0.35,
            self::Papeterie => 0.5,
            default => 1.0,
        };
    }

    /** Ambiance du fond : poussière d'or, ciel étoilé ou rien. */
    public function ambient(): string
    {
        return match ($this) {
            self::Arche, self::Tissage, self::Arcade => 'dust',
            self::Ciel => 'stars',
            self::Papeterie, self::Affiche, self::Editorial => 'none',
        };
    }

    /** Durée de l'animation d'ouverture avant l'annonce, en millisecondes. */
    public function openingDuration(): int
    {
        return match ($this) {
            self::Papeterie => 2500,
            self::Arche => 2100,
            self::Affiche => 1300,
            self::Tissage, self::Arcade => 1500,
            self::Ciel => 1400,
            self::Editorial => 700,
        };
    }
}
