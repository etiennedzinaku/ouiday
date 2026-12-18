<?php

namespace App\Enums\Surprise;

/** Nature d'un mouvement d'argent dans l'historique financier. */
enum LedgerType: string
{
    /** Paiement d'une carte validé. */
    case CardPayment = 'card_payment';

    /** Commission gagnée par un ambassadeur (dette envers lui). */
    case CommissionEarned = 'commission_earned';

    /** Commission versée à un ambassadeur (retrait payé). */
    case CommissionPaid = 'commission_paid';

    /** Double paiement à rendre. */
    case RefundDue = 'refund_due';

    case RefundPaid = 'refund_paid';

    /** Correction d'une ligne précédente. */
    case Correction = 'correction';

    public function label(): string
    {
        return match ($this) {
            self::CardPayment => 'Paiement de carte',
            self::CommissionEarned => 'Commission gagnée',
            self::CommissionPaid => 'Commission versée',
            self::RefundDue => 'À rembourser',
            self::RefundPaid => 'Remboursement',
            self::Correction => 'Correction',
        };
    }
}
