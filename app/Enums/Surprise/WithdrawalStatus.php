<?php

namespace App\Enums\Surprise;

/** État d'une demande de retrait d'un ambassadeur. */
enum WithdrawalStatus: string
{
    case Requested = 'requested';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Demandé',
            self::Paid => 'Payé',
            self::Cancelled => 'Annulé',
        };
    }
}
