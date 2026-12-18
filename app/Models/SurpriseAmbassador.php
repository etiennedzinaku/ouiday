<?php

namespace App\Models;

use Database\Factories\SurpriseAmbassadorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * Ambassadeur des cartes surprises : tout acheteur le devient, avec son
 * code promo. Son solde se calcule depuis l'historique financier.
 */
#[Fillable(['phone', 'name', 'first_card_id'])]
class SurpriseAmbassador extends Model
{
    /** @use HasFactory<SurpriseAmbassadorFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (SurpriseAmbassador $ambassador) {
            do {
                $token = Str::random(32);
            } while (static::where('token', $token)->exists());

            $ambassador->token ??= $token;
        });
    }

    public function promoCode(): HasOne
    {
        return $this->hasOne(SurprisePromoCode::class, 'ambassador_id');
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(SurpriseWithdrawal::class, 'ambassador_id');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(SurpriseLedgerEntry::class, 'ambassador_id');
    }
}
