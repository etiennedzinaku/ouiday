<?php

namespace App\Http\Controllers\Couple;

use App\Enums\WeddingPlan;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Formules et prix. Pas de paiement en ligne : le couple règle directement
 * l'équipe OuiDay (contact WhatsApp), puis l'admin active la formule.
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
        ]);
    }
}
