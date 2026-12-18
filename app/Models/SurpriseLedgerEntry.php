<?php

namespace App\Models;

use App\Enums\Surprise\LedgerType;
use App\Enums\Surprise\PaymentNetwork;
use Database\Factories\SurpriseLedgerEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Ligne de l'historique financier des cartes surprises. Une ligne n'est
 * jamais modifiée ni supprimée : une erreur se corrige en ajoutant une
 * ligne de correction qui pointe vers elle.
 */
#[Fillable(['occurred_at', 'type', 'amount', 'phone', 'network', 'transaction_id', 'status', 'card_id', 'payment_id', 'ambassador_id', 'withdrawal_id', 'corrects_id', 'note', 'created_by'])]
class SurpriseLedgerEntry extends Model
{
    /** @use HasFactory<SurpriseLedgerEntryFactory> */
    use HasFactory;

    protected $table = 'surprise_ledger';

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'type' => LedgerType::class,
            'network' => PaymentNetwork::class,
            'amount' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SurpriseLedgerEntry $entry) {
            $entry->occurred_at ??= now();
        });

        static::updating(fn () => throw new LogicException('Une ligne de l\'historique financier ne se modifie pas : ajoutez une correction.'));
        static::deleting(fn () => throw new LogicException('Une ligne de l\'historique financier ne se supprime pas : ajoutez une correction.'));
    }

    /**
     * Corrige cette ligne : ajoute une ligne « correction » du montant
     * donné (signé), rattachée aux mêmes carte et ambassadeur.
     */
    public function correct(int $amount, string $note, ?User $by = null): self
    {
        return static::create([
            'type' => LedgerType::Correction,
            'amount' => $amount,
            'phone' => $this->phone,
            'network' => $this->network,
            'transaction_id' => $this->transaction_id,
            'card_id' => $this->card_id,
            'payment_id' => $this->payment_id,
            'ambassador_id' => $this->ambassador_id,
            'withdrawal_id' => $this->withdrawal_id,
            'corrects_id' => $this->id,
            'note' => $note,
            'created_by' => $by?->id,
        ]);
    }

    public function corrected(): BelongsTo
    {
        return $this->belongsTo(self::class, 'corrects_id');
    }
}
