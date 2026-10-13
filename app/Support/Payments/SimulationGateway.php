<?php

namespace App\Support\Payments;

use App\Models\Payment;
use Illuminate\Support\Str;

/**
 * Paiement simulé, tant que le site n'est pas en ligne : tout le parcours
 * fonctionne (choix de la formule, écran de paiement, activation), mais
 * aucun argent n'est débité.
 */
class SimulationGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'simulation';
    }

    public function checkout(Payment $payment): string
    {
        $payment->update(['provider_reference' => 'SIM-'.Str::upper(Str::random(10))]);

        return route('couple.plan.simulation', $payment);
    }

    /** Le statut est fixé par l'écran de simulation lui-même. */
    public function verify(Payment $payment): string
    {
        return $payment->status;
    }
}
