<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Surprise\PaymentStatus;
use App\Enums\Surprise\RejectionReason;
use App\Http\Controllers\Controller;
use App\Models\SurprisePayment;
use App\Support\Surprise\Payments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Cartes surprises, côté admin : paiements Flooz / T-Money en attente, à
 * vérifier sur le téléphone puis valider ou refuser avec un motif.
 */
class SurprisePaymentController extends Controller
{
    public function index(): View
    {
        $relations = ['card.promoCode', 'reviewer'];

        return view('admin.surprise.payments', [
            'pending' => SurprisePayment::with($relations)->where('status', PaymentStatus::Pending)->oldest()->get(),
            'reviewed' => SurprisePayment::with($relations)->where('status', '!=', PaymentStatus::Pending)->latest('reviewed_at')->limit(30)->get(),
            'reasons' => array_filter(RejectionReason::cases(), fn (RejectionReason $reason) => $reason !== RejectionReason::DuplicateId),
        ]);
    }

    public function validatePayment(Request $request, SurprisePayment $payment): RedirectResponse
    {
        Payments::validate($payment, $request->user());

        return back()->with('status', $payment->fresh()->status === PaymentStatus::RefundDue
            ? 'Double paiement : il passe « à rembourser ».'
            : 'Paiement validé : la carte pour '.$payment->card->recipient_name.' est active.');
    }

    public function reject(Request $request, SurprisePayment $payment): RedirectResponse
    {
        $valid = $request->validate([
            'reason' => ['required', Rule::enum(RejectionReason::class)->except([RejectionReason::DuplicateId])],
            'note' => ['nullable', 'string', 'max:200'],
            'amount_received' => ['exclude_unless:reason,wrong_amount', 'required', 'integer', 'min:0', 'lt:'.$payment->amount_expected],
        ], [], ['amount_received' => 'montant reçu']);

        Payments::reject($payment, RejectionReason::from($valid['reason']), $valid['note'] ?? null, $valid['amount_received'] ?? null, $request->user());

        return back()->with('status', 'Paiement refusé : le client voit le motif.');
    }

    public function screenshot(SurprisePayment $payment): BinaryFileResponse
    {
        abort_unless($payment->screenshot_path && Storage::disk('local')->exists($payment->screenshot_path), 404);

        return response()->file(Storage::disk('local')->path($payment->screenshot_path));
    }
}
