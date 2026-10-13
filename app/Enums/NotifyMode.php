<?php

namespace App\Enums;

/**
 * Fréquence des e-mails envoyés aux mariés quand leurs invités répondent.
 * Les notifications dans l'espace (cloche) sont toujours enregistrées.
 */
enum NotifyMode: string
{
    /** Un e-mail à chaque réponse. */
    case Instant = 'instant';

    /** Un récapitulatif par jour, le soir. */
    case Daily = 'daily';

    /** Aucun e-mail. */
    case None = 'none';

    public function label(): string
    {
        return match ($this) {
            self::Instant => 'À chaque réponse',
            self::Daily => 'Un récapitulatif chaque soir',
            self::None => 'Pas d\'e-mail',
        };
    }
}
