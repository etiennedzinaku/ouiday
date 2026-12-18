<?php

namespace App\Models;

use App\Support\Surprise\AmbassadorCode;
use Database\Factories\SurprisePromoCodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Code promo : celui d'un ambassadeur (qui touche une commission) ou un
 * code maison comme LANCEMENT (sans commission).
 */
#[Fillable(['code', 'ambassador_id', 'is_active'])]
class SurprisePromoCode extends Model
{
    /** @use HasFactory<SurprisePromoCodeFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** Code actif correspondant à la saisie du client (« kof147 », « K0FI47 »...), ou null. */
    public static function findForInput(?string $input): ?self
    {
        $code = AmbassadorCode::normalize($input);

        return $code === '' ? null : static::active()->where('code', $code)->first();
    }

    public function hasCommission(): bool
    {
        return $this->ambassador_id !== null;
    }

    public function ambassador(): BelongsTo
    {
        return $this->belongsTo(SurpriseAmbassador::class, 'ambassador_id');
    }
}
