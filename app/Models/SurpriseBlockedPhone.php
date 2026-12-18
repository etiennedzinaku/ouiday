<?php

namespace App\Models;

use App\Enums\Surprise\BlockReason;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Numéro bloqué pour les paiements de cartes surprises (3 refus, ou
 * décision de l'admin). Un déblocage garde la ligne pour l'historique.
 */
#[Fillable(['phone', 'reason', 'blocked_at'])]
class SurpriseBlockedPhone extends Model
{
    protected function casts(): array
    {
        return [
            'reason' => BlockReason::class,
            'blocked_at' => 'datetime',
            'unblocked_at' => 'datetime',
        ];
    }

    public function scopeCurrentlyBlocked(Builder $query): void
    {
        $query->whereNull('unblocked_at');
    }

    public static function isBlocked(string $phone): bool
    {
        return static::currentlyBlocked()->where('phone', $phone)->exists();
    }
}
