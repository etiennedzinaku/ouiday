<?php

namespace App\Http\Controllers\Couple;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * La cagnotte : les invités qui ont indiqué avoir participé (Mobile Money),
 * pour vérifier les réceptions et savoir qui remercier.
 */
class GiftController extends CoupleController
{
    public function __invoke(Request $request): View
    {
        $wedding = $this->wedding($request);

        $gifts = $wedding->guests()
            ->whereNotNull('gift_declared_at')
            ->latest('gift_declared_at')
            ->get();

        return view('couple.gifts', [
            'wedding' => $wedding,
            'gifts' => $gifts,
            'total' => (int) $gifts->sum('gift_amount'),
            'accounts' => $wedding->mobileMoneyAccounts(),
        ]);
    }
}
