<?php

namespace App\Enums\Surprise;

/** État d'une déclaration de paiement. */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Validated = 'validated';
    case Rejected = 'rejected';

    /** Double paiement : l'argent doit être rendu. */
    case RefundDue = 'refund_due';

    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::Validated => 'Validé',
            self::Rejected => 'Refusé',
            self::RefundDue => 'À rembourser',
            self::Refunded => 'Remboursé',
        };
    }

    /** L'ID de transaction reste réservé (il ne peut pas resservir) sauf après un refus. */
    public function holdsTransactionId(): bool
    {
        return $this !== self::Rejected;
    }
}
