<?php

namespace App\Models;

use App\Enums\InvitationLayout;
use App\Enums\RsvpStatus;
use App\Enums\WeddingTheme;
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
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Un mariage et son invitation. Tout ce qui est propre au couple vit ici
 * (noms, textes, médias, thème) : le gabarit Blade reste générique.
 */
#[Fillable([
    'user_id', 'bride_name', 'groom_name', 'slug', 'wedding_date', 'theme', 'layout',
    'welcome_message', 'whatsapp_template', 'love_story', 'cover_photo', 'music_file',
    'rsvp_deadline', 'is_active',
    'groom_family', 'bride_family',
    'mobile_money', 'gift_message', 'practical_info', 'protocol_name', 'protocol_phone',
    'gallery', 'guestbook_enabled', 'custom_colors', 'checkin_pin',
])]
#[Hidden(['checkin_key', 'checkin_pin'])]
class Wedding extends Model
{
    /** @use HasFactory<WeddingFactory> */
    use HasFactory;

    protected $attributes = [
        'layout' => 'defile',
    ];

    protected function casts(): array
    {
        return [
            'wedding_date' => 'date',
            'rsvp_deadline' => 'datetime',
            'is_active' => 'boolean',
            'theme' => WeddingTheme::class,
            'layout' => InvitationLayout::class,
            'mobile_money' => 'array',
            'gallery' => 'array',
            'guestbook_enabled' => 'boolean',
            'custom_colors' => 'array',
            // Chiffré en base, mais relisible par le couple pour le transmettre à l'accueil.
            'checkin_pin' => 'encrypted',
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
        $row = $this->guests()->toBase()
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

    /** Programme du mariage, toujours dans l'ordre chronologique. */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class)->orderBy('starts_at');
    }

    public function guests(): HasMany
    {
        return $this->hasMany(Guest::class);
    }

    /* ----------------------------------------------------------------
     | Accesseurs et règles métier
     | ---------------------------------------------------------------- */

    /** Ex : « Kossi & Ella ». */
    protected function coupleNames(): Attribute
    {
        return Attribute::get(fn () => "{$this->groom_name} & {$this->bride_name}");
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

    public function hasPracticalInfo(): bool
    {
        return filled($this->practical_info) || filled($this->protocol_phone);
    }

    /** Numéros Mobile Money valides uniquement. */
    public function mobileMoneyAccounts(): array
    {
        return collect($this->mobile_money ?? [])
            ->filter(fn ($account) => filled($account['number'] ?? null))
            ->values()
            ->all();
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

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Statistiques des réponses, calculées en une seule requête SQL.
     *
     * @return array{total:int, confirmed:int, declined:int, pending:int, expected_people:int, opened:int, sent:int}
     */
    public function stats(): array
    {
        $row = $this->guests()->toBase()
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
