<?php

namespace App\Support\Payments;

use App\Models\Payment;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Paiement réel via FedaPay (T-Money, Flooz / Moov Money, cartes), en
 * francs CFA. Clés à renseigner dans .env (FEDAPAY_SECRET_KEY,
 * FEDAPAY_ENVIRONMENT=sandbox pour tester, live pour encaisser).
 *
 * Parcours : création de la transaction → page de paiement FedaPay →
 * retour sur /paiement/{id}/retour → vérification du statut auprès de FedaPay.
 */
class FedaPayGateway implements PaymentGateway
{
    public function __construct(private string $secretKey, private string $environment = 'sandbox') {}

    public function name(): string
    {
        return 'fedapay';
    }

    public function checkout(Payment $payment): string
    {
        $user = $payment->user;
        [$firstname, $lastname] = array_pad(explode(' ', trim((string) $user?->name), 2), 2, '');

        $transaction = $this->client()->post('/transactions', [
            'description' => "OuiDay · formule {$payment->plan->label()} · mariage {$payment->wedding->couple_names}",
            'amount' => $payment->amount,
            'currency' => ['iso' => $payment->currency],
            'callback_url' => route('payment.callback', $payment),
            'customer' => array_filter([
                'firstname' => $firstname ?: 'Client',
                'lastname' => $lastname ?: 'OuiDay',
                'email' => $user?->email,
            ]),
        ])->throw()->json('v1/transaction');

        if (! isset($transaction['id'])) {
            throw new RuntimeException('Réponse FedaPay inattendue.');
        }

        $payment->update(['provider_reference' => (string) $transaction['id']]);

        $url = $this->client()->post("/transactions/{$transaction['id']}/token")->throw()->json('url');

        if (! $url) {
            throw new RuntimeException('FedaPay n\'a pas renvoyé de page de paiement.');
        }

        return $url;
    }

    public function verify(Payment $payment): string
    {
        if (! $payment->provider_reference) {
            return Payment::PENDING;
        }

        $status = $this->client()->get("/transactions/{$payment->provider_reference}")->throw()->json('v1/transaction.status');

        return match ($status) {
            'approved', 'transferred' => Payment::PAID,
            'declined', 'canceled', 'refunded', 'expired' => Payment::FAILED,
            default => Payment::PENDING,
        };
    }

    private function client(): PendingRequest
    {
        $base = $this->environment === 'live' ? 'https://api.fedapay.com/v1' : 'https://sandbox-api.fedapay.com/v1';

        return Http::baseUrl($base)->withToken($this->secretKey)->acceptJson()->asJson()->timeout(20);
    }
}
