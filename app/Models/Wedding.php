<?php

namespace App\Models;

use App\Enums\InvitationLayout;
use App\Enums\NotifyMode;
use App\Enums\QuizMode;
use App\Enums\QuizPhase;
use App\Enums\RsvpStatus;
use App\Enums\WeddingPlan;
use App\Enums\WeddingTheme;
use App\Support\CoverImage;
use App\Support\PhoneNumber;
use Database\Factories\WeddingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Un mariage et son invitation. Tout ce qui est propre au couple vit ici
 * (noms, textes, médias, thème) : le gabarit Blade reste générique.
 */
#[Fillable([
    'user_id', 'bride_name', 'groom_name', 'label', 'slug', 'wedding_date', 'city', 'theme', 'layout',
    'welcome_message', 'whatsapp_template', 'love_story', 'cover_photo', 'music_file',
    'rsvp_deadline', 'is_active',
    'groom_family', 'bride_family',
    'practical_info', 'protocol_name', 'protocol_phone',
    'gallery', 'guestbook_enabled', 'custom_colors', 'checkin_pin',
    'whatsapp_reminder_template', 'whatsapp_thanks_template', 'thank_you_message',
    'notify_mode', 'locale', 'local_greeting', 'album_enabled',
    'blessing_text', 'blessing_source', 'show_hijri_date',
    'voice_blessings_enabled', 'quiz_enabled', 'quiz_mode',
])]
#[Hidden(['checkin_key', 'checkin_pin', 'album_key', 'quiz_key'])]
class Wedding extends Model
{
    /** @use HasFactory<WeddingFactory> */
    use HasFactory;

    protected $attributes = [
        'layout' => 'defile',
        'city' => 'Lomé · Togo',
        'notify_mode' => 'instant',
        'locale' => 'fr',
        'album_enabled' => true,
        // Le livre d'or fait partie de chaque invitation (désactivable dans la fiche).
        'guestbook_enabled' => true,
        'voice_blessings_enabled' => false,
        'quiz_enabled' => false,
        'quiz_phase' => 'accueil',
        'quiz_mode' => 'jour_j',
    ];

    protected function casts(): array
    {
        return [
            'wedding_date' => 'date',
            'rsvp_deadline' => 'datetime',
            'is_active' => 'boolean',
            'theme' => WeddingTheme::class,
            'layout' => InvitationLayout::class,
            'gallery' => 'array',
            'guestbook_enabled' => 'boolean',
            'custom_colors' => 'array',
            // Chiffré en base, mais relisible par le couple pour le transmettre à l'accueil.
            'checkin_pin' => 'encrypted',
            'plan' => WeddingPlan::class,
            'paid_at' => 'datetime',
            'notify_mode' => NotifyMode::class,
            'album_enabled' => 'boolean',
            'show_hijri_date' => 'boolean',
            'voice_blessings_enabled' => 'boolean',
            'quiz_enabled' => 'boolean',
            'quiz_phase' => QuizPhase::class,
            'quiz_mode' => QuizMode::class,
            'quiz_phase_at' => 'datetime',
        ];
    }

    /**
     * À la création : slug unique (ex : « kossi-et-ella-2 ») si l'admin n'en
     * a pas fourni, clé secrète du lien « Accueil » et code PIN.
     */
    protected static function booted(): void
    {
        static::creating(function (Wedding $wedding) {
            if (blank($wedding->slug)) {
                $wedding->slug = static::uniqueSlug("{$wedding->groom_name} et {$wedding->bride_name}");
            }
            $wedding->checkin_key ??= static::generateCheckinKey();
            $wedding->checkin_pin ??= static::generatePin();
            $wedding->album_key ??= Str::random(24);
            $wedding->quiz_key ??= Str::random(24);
        });
    }

    /** Clé secrète de 24 caractères du lien « Accueil » (/accueil/{clé}). */
    public static function generateCheckinKey(): string
    {
        do {
            $key = Str::random(24);
        } while (static::where('checkin_key', $key)->exists());

        return $key;
    }

    /** Code PIN à 6 chiffres. */
    public static function generatePin(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /** Lien de l'album partagé (QR code imprimé sur les tables). */
    protected function albumUrl(): Attribute
    {
        return Attribute::get(fn () => url('/album/'.$this->album_key));
    }

    /** Écran du jeu des mariés, projeté dans la salle et piloté par l'animateur. */
    protected function quizScreenUrl(): Attribute
    {
        return Attribute::get(fn () => url('/jeu/'.$this->quiz_key));
    }

    /** Lien à donner à la personne chargée de l'accueil le jour J. */
    protected function checkinUrl(): Attribute
    {
        return Attribute::get(fn () => url('/accueil/'.$this->checkin_key));
    }

    /**
     * Entrées le jour J : invités arrivés, personnes entrées, personnes attendues.
     *
     * @return array{guests_in:int, people_in:int, expected_people:int}
     */
    public function checkinStats(): array
    {
        $row = $this->guests()->real()->toBase()
            ->selectRaw('SUM(CASE WHEN checked_in_at IS NOT NULL THEN 1 ELSE 0 END) as guests_in')
            ->selectRaw('COALESCE(SUM(checked_in_people), 0) as people_in')
            ->selectRaw('SUM(CASE WHEN rsvp_status = ? THEN 1 + companions_count ELSE 0 END) as expected_people', [RsvpStatus::Confirme->value])
            ->first();

        return [
            'guests_in' => (int) $row->guests_in,
            'people_in' => (int) $row->people_in,
            'expected_people' => (int) $row->expected_people,
        ];
    }

    public static function uniqueSlug(string $source): string
    {
        $base = Str::slug($source) ?: 'mariage';
        $slug = $base;

        for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    /* ----------------------------------------------------------------
     | Relations
     | ---------------------------------------------------------------- */

    /** Le compte couple qui gère ce mariage. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** L'organisateur (wedding planner) qui gère ce mariage, s'il y en a un. */
    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function seatingTables(): HasMany
    {
        return $this->hasMany(SeatingTable::class)->orderBy('name');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(WeddingPhoto::class)->latest();
    }

    public function voiceBlessings(): HasMany
    {
        return $this->hasMany(VoiceBlessing::class)->latest();
    }

    /** Questions du jeu, dans l'ordre où elles seront posées. */
    public function quizQuestions(): HasMany
    {
        return $this->hasMany(QuizQuestion::class)->orderBy('position')->orderBy('id');
    }

    /** Question du jeu en cours (ou la dernière posée). */
    public function quizQuestion(): BelongsTo
    {
        return $this->belongsTo(QuizQuestion::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest();
    }

    /**
     * Comptes à prévenir quand un invité répond : le couple et l'organisateur.
     *
     * @return Collection<int, User>
     */
    public function managers(): Collection
    {
        return collect([$this->user, $this->organizer])->filter()->unique('id')->values();
    }

    /** Programme du mariage, toujours dans l'ordre chronologique. */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class)->orderBy('starts_at');
    }

    public function guests(): HasMany
    {
        return $this->hasMany(Guest::class);
    }

    /** Autres personnes qui invitent, en plus des mariés, dans l'ordre d'ajout. */
    /** Le mariage dont cette réception (envoyée à part) reprend les invités. */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** Réceptions (ou autres événements) envoyées à part, rattachées à ce mariage. */
    public function receptions(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function hosts(): HasMany
    {
        return $this->hasMany(Host::class)->orderBy('id');
    }

    /* ----------------------------------------------------------------
     | Accesseurs et règles métier
     | ---------------------------------------------------------------- */

    /** Ex : « Kossi & Ella ». */
    protected function coupleNames(): Attribute
    {
        return Attribute::get(fn () => "{$this->groom_name} & {$this->bride_name}");
    }

    /**
     * Nom court pour un couple qui a plusieurs événements séparés sur
     * OuiDay (« Mariage », « Réception »).
     */
    protected function shortLabel(): Attribute
    {
        return Attribute::get(fn () => $this->label ?: 'Mariage');
    }

    /** Initiales gravées sur le sceau de l'enveloppe, ex : « K & E ». */
    protected function initials(): Attribute
    {
        return Attribute::get(fn () => Str::upper(Str::substr($this->groom_name, 0, 1))
            .' & '.Str::upper(Str::substr($this->bride_name, 0, 1)));
    }

    protected function coverPhotoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->cover_photo ? Storage::disk('public')->url($this->cover_photo) : null);
    }

    /**
     * Photo de couverture entière, pour le plein écran du thème Portrait
     * (à défaut, la couverture recadrée des photos plus anciennes).
     */
    protected function heroPhotoUrl(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->cover_photo) {
                return null;
            }

            $hero = CoverImage::heroPath($this->cover_photo);

            return Storage::disk('public')->url(Storage::disk('public')->exists($hero) ? $hero : $this->cover_photo);
        });
    }

    protected function musicUrl(): Attribute
    {
        return Attribute::get(fn () => $this->music_file ? Storage::disk('public')->url($this->music_file) : null);
    }

    /** Ex : « AMOUZOU et LAWSON » (null si aucune famille renseignée). */
    protected function familiesLine(): Attribute
    {
        return Attribute::get(function () {
            $families = array_map(Str::upper(...), array_filter([$this->groom_family, $this->bride_family]));

            return $families ? implode(' et ', $families) : null;
        });
    }

    /** URL publiques des photos de la galerie. */
    protected function galleryUrls(): Attribute
    {
        return Attribute::get(fn () => collect($this->gallery ?? [])
            ->filter()
            ->map(fn (string $path) => Storage::disk('public')->url($path))
            ->values()
            ->all());
    }

    /**
     * Date du mariage dans le calendrier hégirien (Umm al-Qura), ex :
     * « 12 chawwal 1448 AH ». Null si le couple ne l'affiche pas.
     */
    public function hijriDate(string $locale = 'fr'): ?string
    {
        if (! $this->show_hijri_date) {
            return null;
        }

        $formatter = new \IntlDateFormatter(
            "{$locale}@calendar=islamic-umalqura",
            \IntlDateFormatter::LONG,
            \IntlDateFormatter::NONE,
            config('app.timezone'),
            \IntlDateFormatter::TRADITIONAL,
        );

        return $formatter->format($this->wedding_date->copy()->setTime(12, 0)) ?: null;
    }

    public function hasPracticalInfo(): bool
    {
        return filled($this->practical_info) || filled($this->protocol_phone);
    }

    protected function protocolPhone(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => PhoneNumber::normalize($value));
    }

    /**
     * Mots publics des invités confirmés, pour le livre d'or (si activé).
     */
    public function guestbookMessages(int $limit = 30)
    {
        if (! $this->guestbook_enabled) {
            return collect();
        }

        return $this->guests()
            ->real()
            ->where('rsvp_status', RsvpStatus::Confirme)
            ->where('message_is_public', true)
            ->whereNotNull('message_to_couple')
            ->latest('responded_at')
            ->limit($limit)
            ->get(['id', 'display_name', 'message_to_couple', 'responded_at']);
    }

    /** Les invités peuvent-ils encore répondre ou modifier leur réponse ? */
    public function isRsvpOpen(): bool
    {
        return $this->rsvp_deadline === null || now()->lessThanOrEqualTo($this->rsvp_deadline);
    }

    /* ----------------------------------------------------------------
     | Formule (enregistrée par l'admin, réglée directement auprès de l'équipe)
     | ---------------------------------------------------------------- */

    /** L'admin a-t-il enregistré le règlement d'une formule ? */
    public function isPaid(): bool
    {
        return $this->plan !== null && $this->paid_at !== null;
    }

    /** Le mariage est-il passé (lendemain du dernier événement, ou de la date) ? */
    public function isOver(): bool
    {
        $last = $this->events()->reorder('starts_at', 'desc')->value('starts_at');
        $end = $last ? now()->parse($last) : $this->wedding_date->copy();

        return now()->greaterThan($end->copy()->endOfDay());
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** Invitations de démonstration (vitrine des thèmes) : un de leurs invités a un lien de démo fixe. */
    public function scopeShowcase(Builder $query): void
    {
        $query->whereHas('guests', fn (Builder $guests) => $guests->whereIn('token', array_values(config('ouiday.demo_tokens'))));
    }

    /** Vrais mariages : tout sauf les invitations de démonstration. */
    public function scopeWithoutShowcase(Builder $query): void
    {
        $query->whereDoesntHave('guests', fn (Builder $guests) => $guests->whereIn('token', array_values(config('ouiday.demo_tokens'))));
    }

    /**
     * Réponses par événement : invités confirmés et personnes attendues
     * (avec accompagnants), pour le traiteur et la logistique.
     *
     * @return array<int, array{confirmed:int, declined:int, expected_people:int}>
     */
    public function eventStats(): array
    {
        return DB::table('event_guest')
            ->join('guests', 'guests.id', '=', 'event_guest.guest_id')
            ->where('guests.wedding_id', $this->id)
            ->whereNull('guests.deleted_at')
            ->groupBy('event_guest.event_id')
            ->select('event_guest.event_id')
            ->selectRaw('SUM(CASE WHEN event_guest.rsvp_status = ? THEN 1 ELSE 0 END) as confirmed', [RsvpStatus::Confirme->value])
            ->selectRaw('SUM(CASE WHEN event_guest.rsvp_status = ? THEN 1 ELSE 0 END) as declined', [RsvpStatus::Decline->value])
            ->selectRaw('SUM(CASE WHEN event_guest.rsvp_status = ? THEN 1 + guests.companions_count ELSE 0 END) as expected_people', [RsvpStatus::Confirme->value])
            ->get()
            ->mapWithKeys(fn ($row) => [(int) $row->event_id => [
                'confirmed' => (int) $row->confirmed,
                'declined' => (int) $row->declined,
                'expected_people' => (int) $row->expected_people,
            ]])
            ->all();
    }

    /**
     * Statistiques des réponses, calculées en une seule requête SQL.
     *
     * @return array{total:int, confirmed:int, declined:int, pending:int, expected_people:int, opened:int, sent:int}
     */
    public function stats(): array
    {
        $row = $this->guests()->real()->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN rsvp_status = ? THEN 1 ELSE 0 END) as confirmed', [RsvpStatus::Confirme->value])
            ->selectRaw('SUM(CASE WHEN rsvp_status = ? THEN 1 ELSE 0 END) as declined', [RsvpStatus::Decline->value])
            ->selectRaw('SUM(CASE WHEN rsvp_status = ? THEN 1 ELSE 0 END) as pending', [RsvpStatus::EnAttente->value])
            // Personnes attendues = chaque invité confirmé + ses accompagnants.
            ->selectRaw('SUM(CASE WHEN rsvp_status = ? THEN 1 + companions_count ELSE 0 END) as expected_people', [RsvpStatus::Confirme->value])
            ->selectRaw('SUM(CASE WHEN invitation_opened_at IS NOT NULL THEN 1 ELSE 0 END) as opened')
            ->selectRaw('SUM(CASE WHEN invitation_sent_at IS NOT NULL THEN 1 ELSE 0 END) as sent')
            ->first();

        return [
            'total' => (int) $row->total,
            'confirmed' => (int) $row->confirmed,
            'declined' => (int) $row->declined,
            'pending' => (int) $row->pending,
            'expected_people' => (int) $row->expected_people,
            'opened' => (int) $row->opened,
            'sent' => (int) $row->sent,
        ];
    }
}
