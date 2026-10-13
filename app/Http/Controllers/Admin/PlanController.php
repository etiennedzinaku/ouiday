<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WeddingPlan;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Wedding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Formule activée à la main par l'admin : paiement reçu en espèces ou par
 * transfert direct, ou formule offerte. Le paiement est enregistré pour
 * garder une trace dans la comptabilité.
 */
class PlanController extends Controller
{
    public function __invoke(Request $request, Wedding $wedding): RedirectResponse
    {
        $this->authorize('administer', $wedding);

        $data = $request->validate([
            'plan' => ['required', Rule::enum(WeddingPlan::class)],
            'amount' => ['nullable', 'integer', 'min:0', 'max:10000000'],
        ], [], ['plan' => 'formule', 'amount' => 'montant reçu']);

        $plan = WeddingPlan::from($data['plan']);

        $payment = Payment::create([
            'wedding_id' => $wedding->id,
            'user_id' => $request->user()->id,
            'plan' => $plan,
            'amount' => $data['amount'] ?? $plan->price(),
            'provider' => 'manuel',
            'status' => Payment::PENDING,
        ]);
        $payment->markAsPaid(['recorded_by' => $request->user()->email]);

        return back()->with('status', "Formule {$plan->label()} activée pour {$wedding->couple_names}.");
    }
}
