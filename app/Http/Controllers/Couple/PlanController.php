<?php

namespace App\Http\Controllers\Couple;

use App\Enums\WeddingPlan;
use App\Models\Payment;
use App\Models\Wedding;
use App\Support\Payments\PaymentGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/**
 * Choix et paiement de la formule (Mobile Money).
 *
 * Passer à une formule supérieure ne coûte que la différence de prix.
 */
class PlanController extends CoupleController
{
    public function show(Request $request): View
    {
        $wedding = $this->wedding($request);

        return view('couple.plan', [
            'wedding' => $wedding,
            'plans' => WeddingPlan::cases(),
            'guestCount' => $wedding->guests()->count(),
            'payments' => $wedding->payments()->where('status', Payment::PAID)->get(),
            'simulation' => app(PaymentGateway::class)->name() === 'simulation',
        ]);
    }

    public function checkout(Request $request, PaymentGateway $gateway): RedirectResponse
    {
        $wedding = $this->wedding($request);

        $data = $request->validate(['plan' => ['required', Rule::enum(WeddingPlan::class)]]);
        $plan = WeddingPlan::from($data['plan']);
        $amount = $this->priceFor($wedding, $plan);

        if ($amount === null) {
            return back()->with('status', 'Vous avez déjà cette formule (ou une formule supérieure).');
        }

        if ($plan->maxGuests() !== null && $wedding->guests()->count() > $plan->maxGuests()) {
            return back()->with('status', "Vous avez déjà plus de {$plan->maxGuests()} invitations : choisissez une formule supérieure.");
        }

        $payment = Payment::create([
            'wedding_id' => $wedding->id,
            'user_id' => $request->user()->id,
            'plan' => $plan,
            'amount' => $amount,
            'provider' => $gateway->name(),
            'status' => Payment::PENDING,
        ]);

        try {
            return redirect()->away($gateway->checkout($payment));
        } catch (Throwable $e) {
            Log::error('Paiement impossible à lancer : '.$e->getMessage(), ['payment' => $payment->id]);
            $payment->markAsFailed(['error' => $e->getMessage()]);

            return back()->with('status', 'Le paiement n\'a pas pu être lancé. Réessayez dans quelques minutes, ou contactez-nous sur WhatsApp.');
        }
    }

    /** Écran de paiement simulé (aucun argent débité), tant que le site n'est pas en ligne. */
    public function simulation(Request $request, Payment $payment): View
    {
        $wedding = $this->wedding($request);
        $this->simulatedPaymentOf($wedding, $payment);

        return view('couple.plan-simulation', ['wedding' => $wedding, 'payment' => $payment]);
    }

    public function confirmSimulation(Request $request, Payment $payment): RedirectResponse
    {
        $wedding = $this->wedding($request);
        $this->simulatedPaymentOf($wedding, $payment);

        if ($request->input('result') === 'paid') {
            $payment->markAsPaid(['simulated' => true, 'operator' => $request->input('operator')]);

            return redirect()->route('couple.plan')->with('paid', $payment->plan->label());
        }

        $payment->markAsFailed(['simulated' => true]);

        return redirect()->route('couple.plan')->with('status', 'Paiement annulé. Aucun montant n\'a été débité.');
    }

    /**
     * Prix à payer pour passer à cette formule : la différence avec la
     * formule actuelle. null si la formule n'est pas supérieure.
     */
    private function priceFor(Wedding $wedding, WeddingPlan $plan): ?int
    {
        if (! $wedding->isPaid()) {
            return $plan->price();
        }

        $difference = $plan->price() - $wedding->plan->price();

        return $difference > 0 ? $difference : null;
    }

    private function simulatedPaymentOf(Wedding $wedding, Payment $payment): void
    {
        abort_unless($payment->wedding_id === $wedding->id && $payment->provider === 'simulation' && $payment->status === Payment::PENDING, 404);
    }
}
