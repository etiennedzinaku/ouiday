<?php

namespace App\Enums\Surprise;

/** Avancement d'une carte surprise, du brouillon au lien cadeau. */
enum CardStatus: string
{
    /** En cours de création. */
    case Draft = 'draft';

    /** Terminée, en attente du paiement. */
    case AwaitingPayment = 'awaiting_payment';

    /** Paiement déclaré, en attente de vérification par l'admin. */
    case PendingVerification = 'pending_verification';

    /** Paiement validé : le lien cadeau fonctionne. */
    case Active = 'active';

    /** Mise hors ligne par l'admin. */
    case Blocked = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::AwaitingPayment => 'En attente de paiement',
            self::PendingVerification => 'Vérification en cours',
            self::Active => 'Active',
            self::Blocked => 'Bloquée',
        };
    }
}
