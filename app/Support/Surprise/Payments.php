<?php

namespace App\Support\Surprise;

use App\Enums\Surprise\BlockReason;
use App\Enums\Surprise\CardStatus;
use App\Enums\Surprise\LedgerType;
use App\Enums\Surprise\PaymentNetwork;
use App\Enums\Surprise\PaymentStatus;
use App\Enums\Surprise\RejectionReason;
use App\Models\SurpriseBlockedPhone;
use App\Models\SurpriseCard;
use App\Models\SurpriseLedgerEntry;
use App\Models\SurprisePayment;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Paiements Flooz / T-Money des cartes surprises, sans agrégateur : le
 * client envoie l'argent puis déclare son ID de transaction ; l'admin
 * vérifie sur son téléphone, puis valide ou refuse.
 *
 * Règles : un ID ne sert qu'une fois (refus automatique), 3 refus pour un
 * même numéro le bloquent, un second paiement d'une carte déjà active
 * passe « à rembourser ». Chaque mouvement d'argent est écrit dans
 * l'historique financier.
 */
class Payments
{
    /** État affiché au client sur la page d'attente. */
    public const STATE_NONE = 'none';

    public const STATE_PENDING = 'pending';

    public const STATE_REJECTED = 'rejected';

    public const STATE_BLOCKED = 'blocked';

    public const STATE_ACTIVE = 'active';

    /**
     * Le client déclare son paiement.
     *
     * @param  array{network: string, transaction_id: string, payer_phone: string}  $data
     *
     * @throws ValidationException
     */
    public static function declare(SurpriseCard $card, array $data, ?UploadedFile $screenshot = null): SurprisePayment
    {
        $phone = PhoneNumber::normalize($data['payer_phone']);

        if (SurpriseBlockedPhone::isBlocked($phone)) {
            throw ValidationException::withMessages(['payer_phone' => 'Ce numéro est bloqué après plusieurs paiements refusés. Contacte-nous sur WhatsApp.']);
        }

        $card->price ??= Pricing::priceFor($card->promoCode);

        $ambassador = $card->promoCode?->ambassador;
        if ($ambassador && $ambassador->phone === $phone) {
            throw ValidationException::withMessages(['payer_phone' => 'Tu ne peux pas utiliser ton propre code. Retire-le pour continuer.']);
        }

        $attributes = [
            'card_id' => $card->id,
            'network' => PaymentNetwork::from($data['network']),
            'transaction_id' => trim($data['transaction_id']),
            'payer_phone' => $phone,
            'amount_expected' => $card->amountDue(),
        ];

        if (SurprisePayment::where('transaction_ref', SurprisePayment::normalizeTransactionId($attributes['transaction_id']))->exists()) {
            static::refuseDuplicate($attributes);
        }

        try {
            $payment = SurprisePayment::create($attributes);
        } catch (UniqueConstraintViolationException) {
            static::refuseDuplicate($attributes);
        }

        if ($screenshot) {
            $payment->forceFill([
                'screenshot_path' => $screenshot->storeAs("surprises/{$card->id}/paiements", Str::random(24).'.'.($screenshot->extension() ?: 'jpg'), 'local'),
            ])->save();
        }

        $card->forceFill([
            'status' => CardStatus::PendingVerification,
            'sender_phone' => $phone,
        ])->save();

        return $payment;
    }

    /**
     * ID déjà utilisé : refus automatique, gardé dans l'historique des
     * tentatives (il compte pour le blocage du numéro).
     *
     * @throws ValidationException
     */
    private static function refuseDuplicate(array $attributes): never
    {
        $payment = new SurprisePayment($attributes);
        $payment->forceFill([
            'status' => PaymentStatus::Rejected,
            'rejection_reason' => RejectionReason::DuplicateId,
            'reviewed_at' => now(),
        ])->save();

        $blocked = static::blockIfTooManyRejections($payment->payer_phone);

        throw ValidationException::withMessages(['transaction_id' => $blocked
            ? 'Ce numéro est bloqué après plusieurs paiements refusés. Contacte-nous sur WhatsApp.'
            : 'Cet ID de transaction a déjà été utilisé. Vérifie le SMS de ton paiement.']);
    }

    /**
     * L'admin a bien reçu l'argent : la carte est activée et son lien
     * cadeau créé. Si la carte était déjà active, c'est un double
     * paiement : il passe « à rembourser ».
     */
    public static function validate(SurprisePayment $payment, ?User $admin = null): void
    {
        DB::transaction(function () use ($payment, $admin) {
            $payment = SurprisePayment::lockForUpdate()->findOrFail($payment->id);

            if (! $payment->isPending()) {
                return;
            }

            $card = SurpriseCard::lockForUpdate()->findOrFail($payment->card_id);
            $isDouble = $card->isActive();

            $payment->forceFill([
                'status' => $isDouble ? PaymentStatus::RefundDue : PaymentStatus::Validated,
                'reviewed_by' => $admin?->id,
                'reviewed_at' => now(),
            ])->save();

            static::record($payment, LedgerType::CardPayment, $payment->amount_expected, $admin);

            if ($isDouble) {
                static::record($payment, LedgerType::RefundDue, $payment->amount_expected, $admin, 'Double paiement');

                return;
            }

            $card->forceFill([
                'status' => CardStatus::Active,
                'gift_token' => $card->gift_token ?? SurpriseCard::generateUniqueToken('gift_token'),
                'activated_at' => now(),
            ])->save();

            // Commission de l'ambassadeur, jamais sur son propre achat.
            $promoCode = $card->promoCode;
            $commission = Pricing::commissionFor($promoCode);
            if ($commission > 0 && $promoCode->ambassador->phone !== $payment->payer_phone) {
                static::record($payment, LedgerType::CommissionEarned, $commission, $admin, 'Code '.$promoCode->code, $promoCode->ambassador_id);
            }
        });
    }

    /**
     * L'admin refuse le paiement. Montant incorrect : il indique ce qu'il a
     * reçu (gardé dans l'historique) et le client paie ce qui manque.
     */
    public static function reject(SurprisePayment $payment, RejectionReason $reason, ?string $note = null, ?int $amountReceived = null, ?User $admin = null): void
    {
        if ($reason === RejectionReason::WrongAmount && ($amountReceived === null || $amountReceived < 0 || $amountReceived >= $payment->amount_expected)) {
            throw new InvalidArgumentException('Montant reçu manquant ou incohérent.');
        }

        DB::transaction(function () use ($payment, $reason, $note, $amountReceived, $admin) {
            $payment = SurprisePayment::lockForUpdate()->findOrFail($payment->id);

            if (! $payment->isPending()) {
                return;
            }

            $payment->forceFill([
                'status' => PaymentStatus::Rejected,
                'rejection_reason' => $reason,
                'rejection_note' => $note,
                'amount_received' => $reason === RejectionReason::WrongAmount ? $amountReceived : null,
                'reviewed_by' => $admin?->id,
                'reviewed_at' => now(),
            ])->save();

            if ($reason === RejectionReason::WrongAmount && $amountReceived > 0) {
                static::record($payment, LedgerType::CardPayment, $amountReceived, $admin, 'Montant incomplet', status: 'partial');
            }

            $card = $payment->card;
            if (! $card->isActive()) {
                $card->forceFill(['status' => CardStatus::AwaitingPayment])->save();
            }

            static::blockIfTooManyRejections($payment->payer_phone);
        });
    }

    /** 3 refus pour un même numéro (depuis son dernier déblocage) : il est bloqué. */
    public static function blockIfTooManyRejections(string $phone): bool
    {
        $block = SurpriseBlockedPhone::firstWhere('phone', $phone);

        $rejections = SurprisePayment::where('payer_phone', $phone)
            ->where('status', PaymentStatus::Rejected)
            ->when($block?->unblocked_at, fn ($query, $since) => $query->where('updated_at', '>', $since))
            ->count();

        if ($rejections < (int) config('surprise.max_rejections')) {
            return false;
        }

        SurpriseBlockedPhone::updateOrCreate(['phone' => $phone], [
            'reason' => BlockReason::TooManyRejections,
            'blocked_at' => now(),
            'unblocked_at' => null,
            'unblocked_by' => null,
        ]);

        return true;
    }

    /** Où en est le paiement de la carte, pour la page d'attente. */
    public static function stateOf(SurpriseCard $card): string
    {
        if ($card->isActive()) {
            return self::STATE_ACTIVE;
        }

        $payment = $card->latestPayment;

        return match (true) {
            $payment === null => self::STATE_NONE,
            SurpriseBlockedPhone::isBlocked($payment->payer_phone) => self::STATE_BLOCKED,
            $payment->isPending() => self::STATE_PENDING,
            default => self::STATE_REJECTED,
        };
    }

    private static function record(SurprisePayment $payment, LedgerType $type, int $amount, ?User $admin, ?string $note = null, ?int $ambassadorId = null, ?string $status = null): void
    {
        SurpriseLedgerEntry::create([
            'type' => $type,
            'amount' => $amount,
            'phone' => $payment->payer_phone,
            'network' => $payment->network,
            'transaction_id' => $payment->transaction_id,
            'status' => $status ?? $payment->status->value,
            'card_id' => $payment->card_id,
            'payment_id' => $payment->id,
            'ambassador_id' => $ambassadorId,
            'note' => $note,
            'created_by' => $admin?->id,
        ]);
    }
}
