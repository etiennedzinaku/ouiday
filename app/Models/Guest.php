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
#[Hidden(['token', 'checkin_code'])]
class Guest extends Model
{
    /** @use HasFactory<GuestFactory> */
    use HasFactory;

    /** Longueur du jeton du lien d'invitation. */
    public const TOKEN_LENGTH = 32;

    /**
     * Alphabet du code d'entrée : sans 0/O ni 1/I, pour pouvoir le saisir
     * à la main sans confusion si le QR code ne passe pas (32^12 combinaisons).
     */
    public const CHECKIN_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public const CHECKIN_LENGTH = 12;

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
            'checked_in_at' => 'datetime',
            'checked_in_people' => 'integer',
            'invitation_sent_at' => 'datetime',
        ];
    }

    /**
     * Attribue automatiquement un jeton et un code d'entrée à la création.
     */
    protected static function booted(): void
    {
        static::creating(function (Guest $guest) {
            $guest->token ??= static::generateUniqueToken();
            $guest->checkin_code ??= static::generateCheckinCode();
        });
    }

    /**
     * Code d'entrée aléatoire (contenu du QR code), tiré d'un générateur
     * cryptographique.
     */
    public static function generateCheckinCode(): string
    {
        $alphabet = self::CHECKIN_ALPHABET;

        do {
            $code = '';
            for ($i = 0; $i < self::CHECKIN_LENGTH; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (static::where('checkin_code', $code)->exists());

        return $code;
    }

    /**
     * Normalise un code saisi à la main (« abcd-efgh jklm » → « ABCDEFGHJKLM »)
     * ou extrait le code d'une URL de billet scannée.
     */
    public static function normalizeCheckinCode(?string $input): string
    {
        $input = (string) $input;

        if (preg_match('#/billet/([A-Za-z0-9-]+)#', $input, $m)) {
            $input = $m[1];
        }

        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $input));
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

    /** Contenu du QR code : une adresse de billet (lisible par n'importe quel appareil photo). */
    protected function ticketUrl(): Attribute
    {
        return Attribute::get(fn () => url('/billet/'.$this->checkin_code));
    }

    /** Code d'entrée lisible : « ABCD-EFGH-JKLM ». */
    protected function checkinCodeFormatted(): Attribute
    {
        return Attribute::get(fn () => implode('-', str_split((string) $this->checkin_code, 4)));
    }

    /** Le billet d'entrée n'est délivré qu'aux invités ayant confirmé leur présence. */
    public function hasTicket(): bool
    {
        return $this->rsvp_status === RsvpStatus::Confirme;
    }

    /**
     * Enregistre l'arrivée à l'entrée. Renvoie false si l'invité était déjà
     * entré (le QR code ne sert qu'une fois).
     */
    public function checkIn(?int $people = null): bool
    {
        // Mise à jour conditionnelle : deux scans simultanés ne peuvent pas passer tous les deux.
        $updated = static::whereKey($this->id)->whereNull('checked_in_at')->update([
            'checked_in_at' => now(),
            'checked_in_people' => $people ?? $this->expected_people,
        ]);

        $this->refresh();

        return $updated === 1;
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

    /** Filtres de la liste des invités du couple (clé d'URL => libellé). */
    public const FILTERS = [
        'confirme' => 'Confirmés',
        'en_attente' => 'En attente',
        'decline' => 'Déclinés',
        'non_envoye' => 'Pas encore envoyées',
        'non_ouvert' => 'Pas encore ouvertes',
        'arrive' => 'Arrivés',
    ];

    /** Applique un filtre de la liste (voir FILTERS) ; une valeur inconnue est ignorée. */
    public function scopeFilter(Builder $query, ?string $filter): void
    {
        match ($filter) {
            'confirme', 'en_attente', 'decline' => $query->where('rsvp_status', $filter),
            'non_envoye' => $query->whereNull('invitation_sent_at'),
            'non_ouvert' => $query->whereNull('invitation_opened_at'),
            'arrive' => $query->whereNotNull('checked_in_at'),
            default => null,
        };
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
                ->orWhere('display_name', 'like', $like);

            // Recherche par numéro seulement si le texte contient des chiffres
            // (sinon « %% » correspondrait à tous les invités ayant un téléphone).
            $digits = preg_replace('/\D+/', '', $term);
            if (strlen($digits) >= 3) {
                $q->orWhere('phone', 'like', '%'.$digits.'%');
            }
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
