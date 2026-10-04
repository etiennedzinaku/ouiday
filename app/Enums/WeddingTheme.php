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
    case MokaChampagne = 'moka_champagne';

    public function label(): string
    {
        return match ($this) {
            self::RoyalKente => 'Royal Kente',
            self::EleganceOr => 'Élégance Or',
            self::JardinFloral => 'Jardin Floral',
            self::MokaChampagne => 'Moka Champagne',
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
            self::EleganceOr => 'family=Pinyon+Script&family=Cormorant+Garamond:wght@500;600;700&family=EB+Garamond:ital,wght@0,400;0,500;1,400',
            self::JardinFloral => 'family=Parisienne&family=Playfair+Display:wght@500;600;700&family=Lora:ital,wght@0,400;0,500;1,400',
            self::MokaChampagne => 'family=Allura&family=Italiana&family=EB+Garamond:ital,wght@0,400;0,500;1,400',
        };

        return "https://fonts.googleapis.com/css2?{$families}&display=swap";
    }

    /** Le thème est-il sur fond sombre ? (contraste des couleurs personnalisées) */
    public function isDark(): bool
    {
        return $this === self::RoyalKente;
    }

    /**
     * Couleur de la barre du navigateur mobile (balise theme-color).
     */
    public function browserColor(): string
    {
        return match ($this) {
            self::RoyalKente => '#061B15',
            self::EleganceOr => '#FBF8F2',
            self::JardinFloral => '#FBF3F1',
            self::MokaChampagne => '#F7F2EB',
        };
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
            self::MokaChampagne => 'Blanc nuage, moka et champagne : la palette tendance.',
        };
    }
}
