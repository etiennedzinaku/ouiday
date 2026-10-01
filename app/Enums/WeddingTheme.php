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

    /**
     * Polices Google Fonts du thème (une seule requête, display=swap pour
     * afficher le texte immédiatement, même en 3G).
     */
    public function fontsUrl(): string
    {
        $families = match ($this) {
            self::RoyalKente => 'family=Cinzel:wght@500;700&family=Great+Vibes&family=Lora:ital,wght@0,400;0,500;1,400',
            // Thèmes finalisés en phase 3 : polices provisoires.
            self::EleganceOr => 'family=Cormorant+Garamond:ital,wght@0,500;1,500&family=Pinyon+Script&family=Lora:ital,wght@0,400;1,400',
            self::JardinFloral => 'family=Cormorant+Garamond:ital,wght@0,500;1,500&family=Parisienne&family=Lora:ital,wght@0,400;1,400',
        };

        return "https://fonts.googleapis.com/css2?{$families}&display=swap";
    }

    /**
     * Dossier Blade du thème (variables CSS + ornements). Tant qu'un thème
     * n'est pas construit, on retombe sur Royal Kente.
     */
    public function view(string $part): string
    {
        $view = "invitation.themes.{$this->value}.{$part}";

        return view()->exists($view) ? $view : "invitation.themes.royal_kente.{$part}";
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
