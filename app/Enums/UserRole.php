<?php

namespace App\Enums;

/**
 * Rôles des comptes utilisateurs.
 *
 * Les invités n'ont pas de compte : ils accèdent à leur invitation
 * uniquement via leur lien unique (/i/{token}).
 */
enum UserRole: string
{
    /** Gérant de la plateforme : crée les mariages et les comptes couples. */
    case Admin = 'admin';

    /** Les mariés : gèrent leurs invités et suivent les réponses. */
    case Couple = 'couple';

    /** Organisateur de mariages (wedding planner) : gère plusieurs mariages. */
    case Organisateur = 'organisateur';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::Couple => 'Couple',
            self::Organisateur => 'Organisateur',
        };
    }
}
