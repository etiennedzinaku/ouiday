<?php

namespace App\Http\Controllers\Surprise;

use App\Http\Controllers\Controller;
use App\Models\SurprisePayment;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * « J'ai déjà payé » : on retrouve sa carte avec le numéro qui a payé ET
 * l'ID de transaction (le numéro seul ne suffit pas : quelqu'un d'autre
 * pourrait le connaître).
 */
class RecoverController extends Controller
{
    public function show(): View
    {
        return view('surprise.recover');
    }

    public function find(Request $request): RedirectResponse
    {
        $valid = $request->validate([
            'payer_phone' => ['required', 'string', 'max:20'],
            'transaction_id' => ['required', 'string', 'max:60'],
        ], [
            'payer_phone.*' => 'Indique le numéro qui a payé.',
            'transaction_id.*' => 'Indique l\'ID de transaction reçu par SMS.',
        ]);

        $reference = SurprisePayment::normalizeTransactionId($valid['transaction_id']);

        $payment = SurprisePayment::with('card')
            ->where('payer_phone', PhoneNumber::normalize($valid['payer_phone']))
            ->latest('id')
            ->get()
            ->first(fn (SurprisePayment $payment) => SurprisePayment::normalizeTransactionId($payment->transaction_id) === $reference);

        if ($payment === null) {
            return back()->withErrors(['transaction_id' => 'Aucun paiement trouvé avec ce numéro et cet ID. Vérifie les deux.'])->withInput();
        }

        return redirect()->route('surprise.payment.waiting', $payment->card->owner_token);
    }
}
