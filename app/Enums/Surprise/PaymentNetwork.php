<?php

namespace App\Enums\Surprise;

/** Réseaux de paiement mobile acceptés. */
enum PaymentNetwork: string
{
    case Flooz = 'flooz';
    case Tmoney = 'tmoney';

    public function label(): string
    {
        return match ($this) {
            self::Flooz => 'Flooz',
            self::Tmoney => 'T-Money',
        };
    }

    /** Numéro OuiDay qui reçoit l'argent sur ce réseau. */
    public function receivingNumber(): ?string
    {
        return config("surprise.payment_numbers.{$this->value}") ?: null;
    }
}
