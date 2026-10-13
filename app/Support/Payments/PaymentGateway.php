<?php

namespace App\Support\Payments;

use App\Models\Payment;

/**
 * Prestataire de paiement Mobile Money.
 */
interface PaymentGateway
{
    /** Nom enregistré sur le paiement (simulation, fedapay...). */
    public function name(): string;

    /** Prépare le paiement et renvoie l'adresse où envoyer le client pour payer. */
    public function checkout(Payment $payment): string;

    /**
     * Demande au prestataire le statut réel du paiement : on ne se fie
     * jamais aux paramètres de l'adresse de retour.
     *
     * @return string Payment::PAID, Payment::FAILED ou Payment::PENDING
     */
    public function verify(Payment $payment): string;
}
