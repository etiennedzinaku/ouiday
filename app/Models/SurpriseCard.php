<?php

namespace App\Models;

use App\Enums\Surprise\CardStatus;
use App\Enums\Surprise\Occasion;
use App\Enums\Surprise\PaymentStatus;
use App\Enums\Surprise\RejectionReason;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\SurpriseCardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * Carte surprise (anniversaire ou nouvel an) créée sans compte par un
 * expéditeur pour un destinataire. Deux liens secrets : le lien privé de
 * l'expéditeur (owner_token) et le lien cadeau (gift_token), créé à la
 * validation du paiement.
 *
 * L'heure d'ouverture est choisie dans le fuseau du destinataire, puis
 * stockée comme un instant en heure du serveur.
 */
#[Fillable(['occasion', 'theme', 'recipient_name', 'age', 'timezone', 'content', 'skipped_steps', 'sender_name', 'sender_phone'])]
class SurpriseCard extends Model
{
    /** @use HasFactory<SurpriseCardFactory> */
    use HasFactory;

    public const TOKEN_LENGTH = 32;

    public const DEFAULT_TIMEZONE = 'Africa/Lome';

    protected $attributes = [
        'status' => 'draft',
        'timezone' => self::DEFAULT_TIMEZONE,
    ];

    protected function casts(): array
    {
        return [
            'occasion' => Occasion::class,
            'status' => CardStatus::class,
            'age' => 'integer',
            'content' => 'array',
            'skipped_steps' => 'array',
            'price' => 'integer',
            'quiz_score' => 'integer',
            'opens_at' => 'datetime',
            'opened_at' => 'datetime',
            'candles_blown_at' => 'datetime',
            'gift_accepted_at' => 'datetime',
            'finished_at' => 'datetime',
            'activated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Couleurs et détails dérivés du prénom et de la date : la graine suit leurs changements.
        // Le jeton entre dans la graine pour que deux cartes ne se ressemblent jamais.
        static::saving(function (SurpriseCard $card) {
            $card->owner_token ??= static::generateUniqueToken('owner_token');

            if (! $card->seed || $card->isDirty(['recipient_name', 'opens_at'])) {
                $card->seed = hash('sha256', Str::lower((string) $card->recipient_name).'|'.$card->opens_at?->toIso8601String().'|'.$card->owner_token);
            }
        });
    }

    /** Jeton aléatoire libre pour la colonne donnée (owner_token ou gift_token). */
    public static function generateUniqueToken(string $column): string
    {
        do {
            $token = Str::random(self::TOKEN_LENGTH);
        } while (static::where($column, $token)->exists());

        return $token;
    }

    /** Fuseaux proposés au client, ou celui par défaut si la valeur est inconnue. */
    public static function normalizeTimezone(?string $timezone): string
    {
        return array_key_exists((string) $timezone, config('surprise.timezones')) ? $timezone : self::DEFAULT_TIMEZONE;
    }

    /**
     * Règle l'ouverture à une date et heure locales du destinataire
     * (ex : « 2027-03-14 00:00 » au Canada).
     */
    public function opensAtLocal(string $localDateTime): static
    {
        $this->opens_at = CarbonImmutable::parse($localDateTime, $this->timezone)->setTimezone(config('app.timezone'));

        return $this;
    }

    /** Nouvel an : ouverture au premier minuit de l'année, chez le destinataire. */
    public function opensAtNewYear(int $year): static
    {
        return $this->opensAtLocal("{$year}-01-01 00:00:00");
    }

    /** Heure d'ouverture affichée dans le fuseau du destinataire. */
    public function localOpeningTime(): ?CarbonInterface
    {
        return $this->opens_at?->copy()->setTimezone($this->timezone);
    }

    /** Avant l'heure d'ouverture, le contenu n'est pas envoyé au téléphone. */
    public function isLocked(): bool
    {
        return $this->opens_at === null || now()->lt($this->opens_at);
    }

    public function isActive(): bool
    {
        return $this->status === CardStatus::Active;
    }

    /** L'expéditeur peut modifier sa carte tant qu'elle n'a pas été ouverte. */
    public function isEditable(): bool
    {
        return $this->opened_at === null && $this->status !== CardStatus::Blocked;
    }

    /**
     * Réponses obligatoires encore vides, dans l'ordre des écrans.
     *
     * @return list<string>
     */
    public function missingAnswers(): array
    {
        return array_keys(array_filter([
            'recipient' => blank($this->recipient_name),
            'age' => $this->occasion === Occasion::Birthday && ! $this->age,
            'opening' => $this->opens_at === null,
            'sender' => blank($this->sender_name),
        ]));
    }

    /** Déjà reçu sur des paiements au montant incorrect (l'argent est là). */
    public function amountAlreadyReceived(): int
    {
        return (int) $this->payments()
            ->where('status', PaymentStatus::Rejected)
            ->where('rejection_reason', RejectionReason::WrongAmount)
            ->sum('amount_received');
    }

    /** Reste à payer pour activer la carte. */
    public function amountDue(): int
    {
        return max(0, (int) $this->price - $this->amountAlreadyReceived());
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(SurprisePayment::class, 'card_id')->latestOfMany();
    }

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(SurprisePromoCode::class, 'promo_code_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(SurpriseCardMedia::class, 'card_id')->orderBy('position');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SurprisePayment::class, 'card_id');
    }
}
