<?php

namespace App\Models;

use App\Enums\WeddingPlan;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Paiement d'une formule pour un mariage (Mobile Money ou encaissement manuel).
 */
#[Fillable(['wedding_id', 'user_id', 'plan', 'amount', 'currency', 'provider', 'provider_reference', 'status', 'paid_at', 'payload'])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    public const PENDING = 'pending';

    public const PAID = 'paid';

    public const FAILED = 'failed';

    protected function casts(): array
    {
        return [
            'plan' => WeddingPlan::class,
            'amount' => 'integer',
            'paid_at' => 'datetime',
            'payload' => 'array',
        ];
    }

    public function wedding(): BelongsTo
    {
        return $this->belongsTo(Wedding::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isPaid(): bool
    {
        return $this->status === self::PAID;
    }

    /**
     * Valide le paiement et active la formule du mariage, une seule fois,
     * même si le prestataire confirme plusieurs fois.
     */
    public function markAsPaid(array $payload = []): void
    {
        if ($this->isPaid()) {
            return;
        }

        $this->forceFill([
            'status' => self::PAID,
            'paid_at' => now(),
            'payload' => $payload ?: $this->payload,
        ])->save();

        $this->wedding->forceFill(['plan' => $this->plan, 'paid_at' => now()])->save();
    }

    public function markAsFailed(array $payload = []): void
    {
        if (! $this->isPaid()) {
            $this->forceFill(['status' => self::FAILED, 'payload' => $payload ?: $this->payload])->save();
        }
    }
}
