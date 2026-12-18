<?php

namespace App\Http\Controllers\Surprise;

use App\Http\Controllers\Controller;
use App\Models\SurprisePromoCode;
use App\Support\Surprise\Pricing;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Page de présentation des cartes surprises. Le lien /surprise?code=XXXX
 * applique le code promo : il est gardé 30 jours dans un cookie et
 * appliqué à la carte créée ensuite.
 */
class LandingController extends Controller
{
    public const PROMO_COOKIE = 'ouiday_surprise_code';

    private const PROMO_COOKIE_MINUTES = 60 * 24 * 30;

    public function __invoke(Request $request): Response
    {
        $typedCode = $request->query('code');
        $promoCode = SurprisePromoCode::findForInput($typedCode ?? $request->cookie(self::PROMO_COOKIE));

        $response = response()->view('surprise.landing', [
            'promoCode' => $promoCode,
            'invalidCode' => $typedCode !== null && $promoCode === null ? $typedCode : null,
            'listPrice' => Pricing::listPrice(),
            'price' => Pricing::priceFor($promoCode),
            'codePrice' => Pricing::priceFor(SurprisePromoCode::findForInput('LANCEMENT')),
            'isLaunch' => Pricing::isLaunch(),
            'launchEndsAt' => Pricing::launchEndsAt(),
        ]);

        return $promoCode && $typedCode !== null
            ? $response->withCookie(cookie(self::PROMO_COOKIE, $promoCode->code, self::PROMO_COOKIE_MINUTES))
            : $response;
    }
}
