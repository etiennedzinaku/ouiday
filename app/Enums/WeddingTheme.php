<?php

namespace App\Enums;

/**
 * Thèmes visuels disponibles pour la page invité.
 *
 * Chaque thème correspond à un jeu de variables (couleurs, polices,
 * ornements) appliqué à l'un des gabarits (InvitationStructure). Ajouter
 * un thème = ajouter un cas ici + son gabarit + son fichier de variables
 * + ses polices dans public/fonts/{thème}.css (hébergées sur OuiDay) et
 * son style PDF (App\Support\TicketPdf::style).
 */
enum WeddingTheme: string
{
    case RoyalKente = 'royal_kente';
    case EleganceOr = 'elegance_or';
    case JardinFloral = 'jardin_floral';
    case MokaChampagne = 'moka_champagne';
    case WaxAnkara = 'wax_ankara';
    case NuitRoyale = 'nuit_royale';
    case Baraka = 'baraka';
    case Portrait = 'portrait';
    case Bogolan = 'bogolan';
    case Adinkra = 'adinkra';
    case Epure = 'epure';
    case LomeTropical = 'lome_tropical';

    public function label(): string
    {
        return match ($this) {
            self::RoyalKente => 'Royal Kente',
            self::EleganceOr => 'Élégance Or',
            self::JardinFloral => 'Jardin Floral',
            self::MokaChampagne => 'Moka Champagne',
            self::WaxAnkara => 'Wax Ankara',
            self::NuitRoyale => 'Nuit Royale',
            self::Baraka => 'Baraka',
            self::Portrait => 'Portrait',
            self::Bogolan => 'Bogolan',
            self::Adinkra => 'Adinkra',
            self::Epure => 'Épure',
            self::LomeTropical => 'Lomé Tropical',
        };
    }

    /** Le thème est-il sur fond sombre ? (contraste des couleurs personnalisées) */
    public function isDark(): bool
    {
        return in_array($this, [self::RoyalKente, self::NuitRoyale, self::Portrait, self::Bogolan], true);
    }

    /**
     * Thème « photo » : la photo de couverture du couple occupe tout l'écran
     * d'accueil de l'invitation (à défaut, un dégradé).
     */
    public function usesPhotoHero(): bool
    {
        return $this === self::Portrait;
    }

    /**
     * Gabarit de l'invitation : ouverture, page d'annonce, cartes et effets.
     * Les thèmes d'un même gabarit partagent la construction, pas les couleurs.
     */
    public function structure(): InvitationStructure
    {
        return match ($this) {
            self::EleganceOr, self::JardinFloral, self::MokaChampagne => InvitationStructure::Arche,
            self::WaxAnkara => InvitationStructure::Papeterie,
            self::LomeTropical => InvitationStructure::Affiche,
            self::RoyalKente, self::Bogolan, self::Adinkra => InvitationStructure::Tissage,
            self::NuitRoyale => InvitationStructure::Ciel,
            self::Baraka => InvitationStructure::Arcade,
            self::Portrait, self::Epure => InvitationStructure::Editorial,
        };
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
            self::WaxAnkara => '#EFE8DB',
            self::NuitRoyale => '#070F21',
            self::Baraka => '#FAF6EC',
            self::Portrait => '#0E0D0C',
            self::Bogolan => '#24150C',
            self::Adinkra => '#F4ECDC',
            self::Epure => '#FFFFFF',
            self::LomeTropical => '#FCF6EC',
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

    /**
     * Aperçu miniature du thème (choix du thème, admin, page d'accueil) :
     * fond, couleur des prénoms, bande décorative et police calligraphique.
     *
     * @return array{bg: string, fg: string, band: string, font: string}
     */
    public function preview(): array
    {
        return match ($this) {
            self::RoyalKente => ['bg' => '#0B2E24', 'fg' => '#F0D27E', 'band' => 'repeating-linear-gradient(90deg,#D9AE45 0 10px,#1A1208 10px 13px,#1E6B47 13px 22px,#1A1208 22px 25px,#B5532A 25px 35px)', 'font' => "'Great Vibes', cursive"],
            self::EleganceOr => ['bg' => '#FBF8F2', 'fg' => '#8A6B30', 'band' => 'linear-gradient(#B08D4A,#B08D4A) top/100% 1px no-repeat, linear-gradient(#B08D4A,#B08D4A) bottom/100% 1px no-repeat', 'font' => "'Pinyon Script', cursive"],
            self::JardinFloral => ['bg' => '#FBF3F1', 'fg' => '#A0606C', 'band' => 'radial-gradient(circle,#C88A94 2.5px,transparent 3px) 0 50%/14px 100% repeat-x', 'font' => "'Parisienne', cursive"],
            self::MokaChampagne => ['bg' => '#F7F2EB', 'fg' => '#6F4E3D', 'band' => 'linear-gradient(90deg,#C9A97C,#A47864,#C9A97C)', 'font' => "'Allura', cursive"],
            self::WaxAnkara => ['bg' => '#FBF8F1', 'fg' => '#1E2547', 'band' => 'repeating-linear-gradient(90deg,#1C2C66 0 9px,#C24F1F 9px 15px,#EDB13F 15px 19px,#1C2C66 19px 26px,#1D7350 26px 31px)', 'font' => "'Pinyon Script', cursive"],
            self::NuitRoyale => ['bg' => '#0E1B33', 'fg' => '#F1DA9C', 'band' => 'radial-gradient(circle,#D4B26A 1.6px,transparent 2px) 0 50%/12px 100% repeat-x,#142546', 'font' => "'Pinyon Script', cursive"],
            self::Baraka => ['bg' => '#FAF6EC', 'fg' => '#0F5C45', 'band' => 'repeating-linear-gradient(90deg,#0F5C45 0 10px,#D9BE7E 10px 13px)', 'font' => "'Great Vibes', cursive"],
            self::Portrait => ['bg' => 'linear-gradient(160deg,#6B5848 0%,#2A2420 55%,#0E0D0C 100%)', 'fg' => '#FFFFFF', 'band' => 'linear-gradient(90deg,transparent,#C8A46E,transparent)', 'font' => "'Great Vibes', cursive"],
            self::Bogolan => ['bg' => '#3B2416', 'fg' => '#EDBE7C', 'band' => 'repeating-linear-gradient(135deg,#1F1209 0 6px,#F3E6CF 6px 8px,#1F1209 8px 14px,#D08A3E 14px 16px)', 'font' => "'Allura', cursive"],
            self::Adinkra => ['bg' => '#F4ECDC', 'fg' => '#7A2213', 'band' => 'repeating-linear-gradient(90deg,#1E1A15 0 14px,#D8A642 14px 17px,#A3301C 17px 22px,#D8A642 22px 25px)', 'font' => "'Great Vibes', cursive"],
            self::Epure => ['bg' => '#FFFFFF', 'fg' => '#1A1A1A', 'band' => 'linear-gradient(#1A1A1A,#1A1A1A) bottom/100% 1px no-repeat', 'font' => "'Cormorant Garamond', serif; font-style: italic"],
            self::LomeTropical => ['bg' => '#FCF6EC', 'fg' => '#145763', 'band' => 'repeating-linear-gradient(90deg,#1F7A8C 0 14px,#7FC8C9 14px 20px,#F28C6B 20px 26px,#F3E5CC 26px 30px)', 'font' => "'Sacramento', cursive"],
        };
    }

    /** Lien de l'invitation de démonstration du thème (null si aucune). */
    public function demoUrl(): ?string
    {
        $token = config("ouiday.demo_tokens.{$this->value}");

        return $token ? route('invitation.show', $token) : null;
    }

    public function description(): string
    {
        return match ($this) {
            self::RoyalKente => 'Or, vert profond et terre, motifs inspirés des pagnes kente.',
            self::EleganceOr => 'Ivoire, blanc cassé et doré, typographie raffinée.',
            self::JardinFloral => 'Pastels et fleurs, ambiance douce et romantique.',
            self::MokaChampagne => 'Blanc nuage, moka et champagne : la palette tendance.',
            self::WaxAnkara => 'Papier ivoire, encre indigo et or, doublure en pagne wax : la couture africaine.',
            self::NuitRoyale => 'Bleu nuit étoilé et or : le chic des mariages du soir.',
            self::Baraka => 'Arabesques émeraude et or, bénédiction en arabe : le mariage musulman.',
            self::Portrait => 'Votre plus belle photo en plein écran, texte élégant par-dessus.',
            self::Bogolan => 'Terre, ocre et motifs du bogolan malien : chaleureux et authentique.',
            self::Adinkra => 'Symboles adinkra de l\'amour et de l\'union, noir, rouge et or.',
            self::Epure => 'Blanc pur, lignes fines, typographie sobre : le minimalisme moderne.',
            self::LomeTropical => 'Océan, sable et palmiers : un mariage en bord de mer.',
        };
    }
}
