<?php

namespace App\Models;

use App\Enums\Surprise\PaymentNetwork;
use App\Enums\Surprise\WithdrawalStatus;
use Database\Factories\SurpriseWithdrawalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Retrait demandé par un ambassadeur, payé à la main par l'admin. */
#[Fillable(['ambassador_id', 'amount', 'network', 'phone'])]
class SurpriseWithdrawal extends Model
{
    /** @use HasFactory<SurpriseWithdrawalFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'requested',
    ];

    protected function casts(): array
    {
        return [
            'network' => PaymentNetwork::class,
            'status' => WithdrawalStatus::class,
            'amount' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function ambassador(): BelongsTo
    {
        return $this->belongsTo(SurpriseAmbassador::class, 'ambassador_id');
    }
}
