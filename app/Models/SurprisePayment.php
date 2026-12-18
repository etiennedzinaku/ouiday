<?php

namespace App\Models;

use App\Enums\Surprise\PaymentNetwork;
use App\Enums\Surprise\PaymentStatus;
use App\Enums\Surprise\RejectionReason;
use Database\Factories\SurprisePaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Déclaration de paiement Flooz / T-Money d'une carte : une ligne par
 * tentative. Tant que le paiement compte (en attente, validé, à
 * rembourser), son ID normalisé occupe transaction_ref, unique en base :
 * un même ID ne peut jamais servir deux fois.
 */
#[Fillable(['card_id', 'network', 'transaction_id', 'payer_phone', 'amount_expected', 'screenshot_path'])]
class SurprisePayment extends Model
{
    /** @use HasFactory<SurprisePaymentFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'network' => PaymentNetwork::class,
            'status' => PaymentStatus::class,
            'rejection_reason' => RejectionReason::class,
            'amount_expected' => 'integer',
            'amount_received' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // L'ID est réservé tant que le paiement compte, libéré par un refus.
        static::saving(function (SurprisePayment $payment) {
            $payment->transaction_ref = $payment->holdsTransactionId()
                ? static::normalizeTransactionId($payment->transaction_id)
                : null;
        });
    }

    /**
     * L'ID reste réservé tant que le paiement compte. Un refus le libère,
     * sauf un montant incorrect : l'argent a bien été reçu avec cet ID.
     */
    public function holdsTransactionId(): bool
    {
        return $this->status->holdsTransactionId() || $this->rejection_reason === RejectionReason::WrongAmount;
    }

    public function isPending(): bool
    {
        return $this->status === PaymentStatus::Pending;
    }

    /** Ce qui manque après un montant incorrect. */
    public function missingAmount(): int
    {
        return max(0, $this->amount_expected - (int) $this->amount_received);
    }

    /** « ci 2301.12a-b » et « CI230112AB » sont le même ID. */
    public static function normalizeTransactionId(string $transactionId): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper($transactionId));
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(SurpriseCard::class, 'card_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
