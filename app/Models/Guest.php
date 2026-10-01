<?php

namespace App\Models;

use App\Enums\RsvpStatus;
use App\Support\PhoneNumber;
use Database\Factories\GuestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/**
 * Un invité (une personne ou une famille). Pas de compte : il accède à
 * son invitation via /i/{token}.
 *
 * Le jeton, le statut et les dates de réponse/ouverture ne sont pas
 * « fillable » : ils ne doivent jamais venir directement d'un formulaire.
 */
#[Fillable(['wedding_id', 'full_name', 'display_name', 'phone', 'max_companions', 'table_name'])]
#[Hidden(['token'])]
class Guest extends Model
{
    /** @use HasFactory<GuestFactory> */
    use HasFactory;

    /** Longueur du jeton du lien d'invitation. */
    public const TOKEN_LENGTH = 32;

    protected $attributes = [
        'rsvp_status' => 'en_attente',
        'companions_count' => 0,
        'max_companions' => 0,
    ];

    protected function casts(): array
    {
        return [
            'rsvp_status' => RsvpStatus::class,
            'max_companions' => 'integer',
            'companions_count' => 'integer',
            'responded_at' => 'datetime',
            'invitation_opened_at' => 'datetime',
            'message_is_public' => 'boolean',
        ];
    }

    /**
     * Attribue automatiquement un jeton unique à la création.
     */
    protected static function booted(): void
    {
        static::creating(function (Guest $guest) {
            $guest->token ??= static::generateUniqueToken();
        });
    }

    /**
     * Jeton aléatoire de 32 caractères alphanumériques (62^32 combinaisons),
     * issu d'un générateur cryptographique : impossible à deviner.
     */
    public static function generateUniqueToken(): string
    {
        do {
            $token = Str::random(self::TOKEN_LENGTH);
        } while (static::where('token', $token)->exists());

        return $token;
    }

    /* ----------------------------------------------------------------
     | Relations
     | ---------------------------------------------------------------- */

    public function wedding(): BelongsTo
    {
        return $this->belongsTo(Wedding::class);
    }

    /** Événements auxquels l'invité est convié, dans l'ordre chronologique. */
    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class)->orderBy('starts_at');
    }

    /* ----------------------------------------------------------------
     | Accesseurs, portées et règles métier
     | ---------------------------------------------------------------- */

    protected function phone(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => PhoneNumber::normalize($value),
        );
    }

    /** Lien unique à envoyer à l'invité. */
    protected function invitationUrl(): Attribute
    {
        return Attribute::get(fn () => url('/i/'.$this->token));
    }

    /** Nombre de personnes attendues pour cet invité (lui + accompagnants). */
    protected function expectedPeople(): Attribute
    {
        return Attribute::get(fn () => $this->rsvp_status === RsvpStatus::Confirme ? 1 + $this->companions_count : 0);
    }

    public function scopeWithStatus(Builder $query, RsvpStatus|string|null $status): void
    {
        if ($status) {
            $query->where('rsvp_status', $status instanceof RsvpStatus ? $status->value : $status);
        }
    }

    /** Recherche par nom, nom affiché ou téléphone. */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $q) use ($term) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
            $q->where('full_name', 'like', $like)
                ->orWhere('display_name', 'like', $like)
                ->orWhere('phone', 'like', '%'.preg_replace('/\D+/', '', $term).'%');
        });
    }

    /**
     * Enregistre la première ouverture de l'invitation (les suivantes
     * ne modifient pas la date).
     */
    public function markAsOpened(): void
    {
        if ($this->invitation_opened_at === null) {
            $this->forceFill(['invitation_opened_at' => now()])->saveQuietly();
        }
    }

    /**
     * Enregistre la réponse de l'invité. Le nombre d'accompagnants est
     * toujours borné par max_companions, et remis à 0 en cas de refus.
     */
    public function respond(RsvpStatus $status, int $companions = 0, ?string $message = null, bool $messageIsPublic = false): void
    {
        $companions = $status === RsvpStatus::Confirme
            ? max(0, min($companions, $this->max_companions))
            : 0;

        $message = filled($message) ? trim($message) : null;

        $this->forceFill([
            'rsvp_status' => $status,
            'companions_count' => $companions,
            'message_to_couple' => $message,
            // Le livre d'or n'affiche un mot qu'avec l'accord explicite de l'invité.
            'message_is_public' => $message !== null && $messageIsPublic,
            'responded_at' => now(),
        ])->save();
    }
}
