<?php

namespace App\Http\Controllers\Surprise;

use App\Enums\Surprise\PaymentNetwork;
use App\Http\Controllers\Controller;
use App\Models\SurpriseCard;
use App\Models\SurprisePromoCode;
use App\Support\Surprise\Payments;
use App\Support\Surprise\Pricing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Paiement d'une carte par Flooz ou T-Money, sur le lien privé de
 * l'expéditeur : prix (avec ou sans code), numéros où envoyer l'argent,
 * déclaration de l'ID de transaction, puis page d'attente.
 */
class PaymentController extends Controller
{
    public function show(SurpriseCard $card): View|RedirectResponse
    {
        if ($missing = $card->missingAnswers()) {
            return redirect()->route('surprise.builder.edit', $card->owner_token)
                ->with('surprise_missing', $missing[0]);
        }

        if (in_array(Payments::stateOf($card), [Payments::STATE_ACTIVE, Payments::STATE_PENDING, Payments::STATE_BLOCKED], true)) {
            return redirect()->route('surprise.payment.waiting', $card->owner_token);
        }

        $card->load('promoCode', 'latestPayment');
        $price = $card->price ?? Pricing::priceFor($card->promoCode);

        return view('surprise.payment', [
            'card' => $card,
            'listPrice' => Pricing::listPrice(),
            'price' => $price,
            'due' => max(0, $price - $card->amountAlreadyReceived()),
            'alreadyReceived' => $card->amountAlreadyReceived(),
            'canChangeCode' => ! $card->payments()->exists(),
            'isLaunch' => Pricing::isLaunch(),
            'launchEndsAt' => Pricing::launchEndsAt(),
            'networks' => PaymentNetwork::cases(),
            'lastPayment' => $card->latestPayment,
        ]);
    }

    /** Ajoute un code promo, tant qu'aucun paiement n'a été déclaré. */
    public function applyCode(Request $request, SurpriseCard $card): RedirectResponse
    {
        abort_if($card->payments()->exists(), 403);

        $promoCode = SurprisePromoCode::findForInput($request->input('code'));

        if ($promoCode === null) {
            return back()->withErrors(['code' => 'Ce code n\'existe pas. Vérifie l\'orthographe.'])->withInput();
        }

        $card->forceFill(['promo_code_id' => $promoCode->id, 'price' => null])->save();

        return back()->with('status', 'Code '.$promoCode->code.' appliqué.');
    }

    public function removeCode(SurpriseCard $card): RedirectResponse
    {
        abort_if($card->payments()->exists(), 403);
        $card->forceFill(['promo_code_id' => null, 'price' => null])->save();

        return back();
    }

    public function store(Request $request, SurpriseCard $card): RedirectResponse
    {
        App::setLocale('fr');
        abort_if($card->missingAnswers() !== [] || $card->isActive(), 403);

        $valid = $request->validate([
            'network' => ['required', Rule::enum(PaymentNetwork::class)],
            'transaction_id' => ['required', 'string', 'min:4', 'max:60'],
            'payer_phone' => ['required', 'string', 'max:20', fn (string $attribute, mixed $value, \Closure $fail) => strlen(preg_replace('/\D/', '', (string) $value)) >= 8 || $fail('Indique le numéro qui a envoyé l\'argent.')],
            'screenshot' => ['nullable', 'image', 'max:8192'],
        ], [
            'network.*' => 'Choisis Flooz ou T-Money.',
            'transaction_id.*' => 'Recopie l\'ID de transaction reçu par SMS.',
            'payer_phone.*' => 'Indique le numéro qui a envoyé l\'argent.',
            'screenshot.*' => 'La capture doit être une image de 8 Mo au plus.',
        ]);

        Payments::declare($card, $valid, $request->file('screenshot'));

        return redirect()->route('surprise.payment.waiting', $card->owner_token);
    }

    /** Page d'attente : vérification en cours, refus avec motif, ou carte prête. */
    public function waiting(SurpriseCard $card): View|RedirectResponse
    {
        $state = Payments::stateOf($card);

        if ($state === Payments::STATE_NONE) {
            return redirect()->route('surprise.payment.show', $card->owner_token);
        }

        $payment = $card->latestPayment;
        $contactAfter = $payment?->created_at->copy()->addMinutes((int) config('surprise.contact_after_minutes'));

        return view('surprise.waiting', [
            'card' => $card,
            'state' => $state,
            'payment' => $payment,
            'canContact' => $state === Payments::STATE_BLOCKED || ($state === Payments::STATE_PENDING && $contactAfter?->isPast()),
            'contactAt' => $contactAfter,
            'whatsappUrl' => $this->contactUrl($card, $state),
        ]);
    }

    /** Interrogé toutes les 20 secondes par la page d'attente. */
    public function status(SurpriseCard $card): JsonResponse
    {
        return response()->json(['state' => Payments::stateOf($card)]);
    }

    private function contactUrl(SurpriseCard $card, string $state): string
    {
        $payment = $card->latestPayment;
        $text = $state === Payments::STATE_BLOCKED
            ? "Bonjour OuiDay, mon numéro est bloqué pour les cartes surprises (carte n° {$card->id} pour {$card->recipient_name})."
            : "Bonjour OuiDay, j'ai payé ma carte surprise n° {$card->id} pour {$card->recipient_name} ({$payment?->network->label()}, ID {$payment?->transaction_id}). Elle est toujours en vérification.";

        return 'https://wa.me/'.config('surprise.whatsapp_business').'?text='.rawurlencode($text);
    }
}
