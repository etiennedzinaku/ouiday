<?php

namespace App\Support\Surprise;

use App\Models\SurprisePromoCode;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Prix d'une carte surprise et commission de l'ambassadeur.
 *
 * | Période    | Sans code | Avec code |
 * | Lancement  | 500       | 250       |
 * | Ensuite    | 500       | 400       |
 *
 * La commission (100 F) ne revient qu'à un code d'ambassadeur, jamais à un
 * code maison comme LANCEMENT.
 */
class Pricing
{
    /** Prix normal, affiché barré quand un code s'applique. */
    public static function listPrice(): int
    {
        return (int) config('surprise.price');
    }

    public static function launchEndsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse(config('surprise.launch.ends_at'), config('app.timezone'));
    }

    public static function isLaunch(?CarbonInterface $at = null): bool
    {
        return ($at ?? now())->lte(static::launchEndsAt());
    }

    /** Prix à payer avec ce code (ou sans code), au moment donné. */
    public static function priceFor(?SurprisePromoCode $promoCode, ?CarbonInterface $at = null): int
    {
        if ($promoCode === null || ! $promoCode->is_active) {
            return static::listPrice();
        }

        return (int) (static::isLaunch($at) ? config('surprise.launch.price_with_code') : config('surprise.price_with_code'));
    }

    /** Commission due à l'ambassadeur du code, une fois le paiement validé. */
    public static function commissionFor(?SurprisePromoCode $promoCode): int
    {
        return $promoCode?->hasCommission() ? (int) config('surprise.commission') : 0;
    }
}
