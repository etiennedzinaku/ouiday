<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Support\Payments\PaymentGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Retour du prestataire de paiement après le paiement Mobile Money.
 * Le statut est toujours redemandé au prestataire : les paramètres de
 * l'adresse de retour ne suffisent jamais à activer une formule.
 */
class PaymentController extends Controller
{
    public function callback(Payment $payment, PaymentGateway $gateway): RedirectResponse
    {
        if (! $payment->isPaid() && $payment->provider === $gateway->name()) {
            try {
                match ($gateway->verify($payment)) {
                    Payment::PAID => $payment->markAsPaid(),
                    Payment::FAILED => $payment->markAsFailed(),
                    default => null,
                };
            } catch (Throwable $e) {
                Log::error('Vérification du paiement impossible : '.$e->getMessage(), ['payment' => $payment->id]);
            }
        }

        $redirect = redirect()->route('couple.plan');

        return match (true) {
            $payment->isPaid() => $redirect->with('paid', $payment->plan->label()),
            $payment->status === Payment::FAILED => $redirect->with('status', 'Le paiement n\'a pas abouti. Aucun montant n\'a été débité ; vous pouvez réessayer.'),
            default => $redirect->with('status', 'Paiement en cours de confirmation. Actualisez la page dans une minute.'),
        };
    }
}
