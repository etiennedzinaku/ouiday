<?php

namespace App\Models;

use App\Enums\GuestSide;
use App\Enums\RsvpStatus;
use App\Support\PhoneNumber;
use Carbon\CarbonInterface;
use Database\Factories\GuestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Un invité (une personne ou une famille). Pas de compte : il accède à
 * son invitation via /i/{token}.
 *
 * Le jeton, le statut et les dates de réponse/ouverture ne sont pas
 * « fillable » : ils ne doivent jamais venir directement d'un formulaire.
 */
#[Fillable(['wedding_id', 'full_name', 'display_name', 'phone', 'max_companions', 'table_name', 'locale'])]
#[Hidden(['token', 'checkin_code', 'open_devices'])]
class Guest extends Model
{
    /** @use HasFactory<GuestFactory> */
    use HasFactory, Prunable, SoftDeletes;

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
            'side' => GuestSide::class,
            'is_test' => 'boolean',
            'max_companions' => 'integer',
            'companions_count' => 'integer',
            'responded_at' => 'datetime',
            'invitation_opened_at' => 'datetime',
            'message_is_public' => 'boolean',
            'checked_in_at' => 'datetime',
            'checked_in_people' => 'integer',
            'invitation_sent_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'thank_you_sent_at' => 'datetime',
            'companion_names' => 'array',
            'open_devices' => 'array',
            'shared_alert_at' => 'datetime',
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
        } while (static::withTrashed()->where('checkin_code', $code)->exists());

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
        } while (static::withTrashed()->where('token', $token)->exists());

        return $token;
    }

    /** Corbeille : les invités supprimés depuis plus de 30 jours disparaissent définitivement. */
    public function prunable(): Builder
    {
        return static::onlyTrashed()->where('deleted_at', '<=', now()->subDays((int) config('ouiday.trash_days')));
    }

    /* ----------------------------------------------------------------
     | Relations
     | ---------------------------------------------------------------- */

    public function wedding(): BelongsTo
    {
        return $this->belongsTo(Wedding::class);
    }

    /** Passages à l'entrée, du premier au dernier. */
    public function arrivals(): HasMany
    {
        return $this->hasMany(CheckinArrival::class)->orderBy('arrived_at')->orderBy('id');
    }

    /** Événements auxquels l'invité est convié, dans l'ordre chronologique. */
    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class)->withPivot('rsvp_status')->orderBy('starts_at');
    }

    /** Bénédiction vocale laissée aux mariés (une seule par invité). */
    public function voiceBlessing(): HasOne
    {
        return $this->hasOne(VoiceBlessing::class);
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

    /** Places de l'invitation : l'invité et ses accompagnants. */
    public function seats(): int
    {
        return 1 + (int) $this->max_companions;
    }

    /** Personnes déjà arrivées pour cette invitation. */
    public function arrivedPeople(): int
    {
        return (int) $this->checked_in_people;
    }

    /** Places encore libres à l'entrée. */
    public function remainingSeats(): int
    {
        return max(0, $this->seats() - $this->arrivedPeople());
    }

    /**
     * Enregistre un passage à l'entrée. Une grande famille peut arriver en
     * plusieurs fois : chaque passage s'ajoute, jusqu'au nombre de places
     * de l'invitation. Renvoie le nombre de personnes réellement entrées
     * (0 si toutes les places étaient déjà utilisées).
     */
    public function checkIn(?int $people = null, ?CarbonInterface $at = null, ?string $names = null): int
    {
        $at ??= now();

        return DB::transaction(function () use ($people, $at, $names) {
            // Ligne verrouillée : deux téléphones qui scannent en même temps ne dépassent pas les places.
            $fresh = static::whereKey($this->id)->lockForUpdate()->first();
            $remaining = $fresh->remainingSeats();

            if ($remaining === 0) {
                $this->refresh();

                return 0;
            }

            // Sans nombre précisé : toutes les personnes attendues encore dehors.
            $wanted = $people ?? max(1, $fresh->expected_people - $fresh->arrivedPeople());
            $admitted = max(1, min($wanted, $remaining));

            static::whereKey($this->id)->update([
                'checked_in_at' => $fresh->checked_in_at ?? $at,
                'checked_in_people' => $fresh->arrivedPeople() + $admitted,
            ]);

            $this->arrivals()->create([
                'people' => $admitted,
                'names' => filled($names) ? Str::limit(trim($names), 200, '') : null,
                'arrived_at' => $at,
            ]);

            $this->refresh();

            return $admitted;
        });
    }

    /**
     * Table à afficher : « Table Baobab », mais « Table 1 » tel quel quand
     * l'équipe a déjà nommé la table ainsi (jamais « Table Table 1 »).
     */
    protected function tableLabel(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! $this->table_name) {
                return null;
            }

            return Str::startsWith(Str::lower($this->table_name), Str::lower(__('Table')))
                ? $this->table_name
                : __('Table').' '.$this->table_name;
        });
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
        'transfere' => 'Liens transférés ?',
        'sans_numero' => 'Sans numéro',
    ];

    /** L'autre personne qui l'invite, en plus (ou à la place) des mariés. */
    public function host(): BelongsTo
    {
        return $this->belongsTo(Host::class);
    }

    /** Les vrais invités : sans l'invité d'essai de l'équipe, que le couple ne voit pas. */
    public function scopeReal(Builder $query): void
    {
        $query->where('is_test', false);
    }

    /** Valeur de l'onglet des invités non encore répartis entre les mariés. */
    public const UNASSIGNED_SIDE = 'a_repartir';

    /**
     * Invités du marié, de la mariée, d'une autre personne (son identifiant),
     * ou pas encore répartis ; une valeur inconnue est ignorée.
     */
    public function scopeSide(Builder $query, ?string $side): void
    {
        if ($side === self::UNASSIGNED_SIDE) {
            $query->whereNull('side')->whereNull('host_id');
        } elseif (ctype_digit((string) $side)) {
            $query->where('host_id', (int) $side);
        } elseif (GuestSide::tryFrom((string) $side)) {
            // Un invité commun apparaît dans l'onglet de chacun des mariés.
            $query->whereIn('side', [$side, GuestSide::Both->value]);
        }
    }

    /** Applique un filtre de la liste (voir FILTERS) ; une valeur inconnue est ignorée. */
    public function scopeFilter(Builder $query, ?string $filter): void
    {
        match ($filter) {
            'confirme', 'en_attente', 'decline' => $query->where('rsvp_status', $filter),
            'non_envoye' => $query->whereNull('invitation_sent_at'),
            'non_ouvert' => $query->whereNull('invitation_opened_at'),
            'arrive' => $query->whereNotNull('checked_in_at'),
            'transfere' => $query->whereNotNull('shared_alert_at'),
            'sans_numero' => $query->whereNull('phone'),
            // Relance : invités qui ont reçu l'invitation mais n'ont pas répondu.
            'relance' => $query->where('rsvp_status', RsvpStatus::EnAttente)->whereNotNull('invitation_sent_at'),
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
     * Note l'appareil qui ouvre le lien (identifiant anonyme gardé dans un
     * cookie). Renvoie true quand le lien vient d'atteindre le seuil
     * d'appareils différents : il a sans doute été transféré.
     */
    public function recordDevice(string $deviceId): bool
    {
        $hash = substr(hash('sha256', $deviceId), 0, 16);
        $devices = $this->open_devices ?? [];

        if (in_array($hash, $devices, true) || count($devices) >= 20) {
            return false;
        }

        $devices[] = $hash;
        $crossed = $this->shared_alert_at === null && count($devices) >= (int) config('ouiday.shared_link_devices');

        $this->forceFill([
            'open_devices' => $devices,
            'shared_alert_at' => $crossed ? now() : $this->shared_alert_at,
        ])->saveQuietly();

        return $crossed;
    }

    /** Nombre d'appareils différents qui ont ouvert le lien. */
    public function devicesCount(): int
    {
        return count($this->open_devices ?? []);
    }

    /**
     * Nouveau lien et nouveau QR code (lien transféré ou perdu) : l'ancien
     * lien et l'ancien billet ne fonctionnent plus. La réponse est
     * conservée, sauf si le couple demande de l'effacer.
     */
    public function regenerateLink(bool $resetAnswer = false): void
    {
        $attributes = [
            'token' => static::generateUniqueToken(),
            'checkin_code' => static::generateCheckinCode(),
            'invitation_sent_at' => null,
            'invitation_opened_at' => null,
            'open_devices' => null,
            'shared_alert_at' => null,
        ];

        if ($resetAnswer) {
            $attributes += [
                'rsvp_status' => RsvpStatus::EnAttente,
                'companions_count' => 0,
                'companion_names' => null,
                'responded_at' => null,
            ];
            DB::table('event_guest')->where('guest_id', $this->id)->update(['rsvp_status' => null]);
        }

        $this->forceFill($attributes)->save();
    }

    /**
     * Enregistre la réponse de l'invité.
     *
     * - Le nombre d'accompagnants est borné par max_companions, et remis à 0
     *   en cas de refus ; les prénoms suivent ce nombre.
     * - $attendingEventIds : événements auxquels l'invité viendra (null =
     *   tous ses événements). Ne venir à aucun revient à décliner.
     *
     * @param  list<int>|null  $attendingEventIds
     * @param  list<string|null>  $companionNames
     */
    /**
     * Invitation « carte et billet » (réception à part) : l'invité est
     * attendu d'office avec toutes ses places, tant qu'il n'a pas dit qu'il
     * ne viendrait pas. Aucune notification aux mariés (ce n'est pas une
     * réponse de l'invité).
     */
    public function expectWithoutAnswer(): void
    {
        if ($this->rsvp_status === RsvpStatus::EnAttente) {
            $this->respond(RsvpStatus::Confirme, (int) $this->max_companions);
        }
    }

    public function respond(
        RsvpStatus $status,
        int $companions = 0,
        ?string $message = null,
        bool $messageIsPublic = false,
        ?array $attendingEventIds = null,
        array $companionNames = [],
    ): void {
        $invitedIds = $this->events()->pluck('events.id')->map(fn ($id) => (int) $id);

        if ($status === RsvpStatus::Confirme && $attendingEventIds !== null && $invitedIds->isNotEmpty()) {
            $attendingEventIds = $invitedIds->intersect(array_map('intval', $attendingEventIds))->values();

            if ($attendingEventIds->isEmpty()) {
                $status = RsvpStatus::Decline;
            }
        } else {
            $attendingEventIds = $status === RsvpStatus::Confirme ? $invitedIds : collect();
        }

        $companions = $status === RsvpStatus::Confirme
            ? max(0, min($companions, $this->max_companions))
            : 0;

        $names = collect($companionNames)->take($companions)
            ->map(fn ($name) => Str::limit(trim((string) $name), 80, ''))
            ->pad($companions, '')
            ->all();

        $message = filled($message) ? trim($message) : null;

        DB::transaction(function () use ($status, $companions, $names, $message, $messageIsPublic, $invitedIds, $attendingEventIds) {
            $this->forceFill([
                'rsvp_status' => $status,
                'companions_count' => $companions,
                'companion_names' => array_filter($names) ? $names : null,
                'message_to_couple' => $message,
                // Le livre d'or n'affiche un mot qu'avec l'accord explicite de l'invité.
                'message_is_public' => $message !== null && $messageIsPublic,
                'responded_at' => now(),
            ])->save();

            foreach ($invitedIds as $eventId) {
                $this->events()->updateExistingPivot($eventId, [
                    'rsvp_status' => $attendingEventIds->contains($eventId) ? RsvpStatus::Confirme->value : RsvpStatus::Decline->value,
                ]);
            }
        });
    }

    /** Langue de l'invitation pour cet invité. */
    public function preferredLocale(): string
    {
        return $this->locale ?? $this->wedding->locale ?? 'fr';
    }

    /** Événements confirmés par l'invité (titres), pour l'accueil et le couple. */
    public function attendingEvents()
    {
        return $this->events->filter(fn (Event $event) => $event->pivot->rsvp_status === RsvpStatus::Confirme->value)->values();
    }
}
