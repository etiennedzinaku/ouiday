<?php

namespace App\Models;

use App\Enums\EventType;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Un moment du programme (dot, mairie, église, réception...).
 */
#[Fillable([
    'wedding_id', 'type', 'title', 'starts_at', 'venue_name', 'address',
    'google_maps_url', 'stream_url', 'stream_planned', 'dress_code',
])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => EventType::class,
            'starts_at' => 'datetime',
            'stream_planned' => 'boolean',
        ];
    }

    public function wedding(): BelongsTo
    {
        return $this->belongsTo(Wedding::class);
    }

    /** Invités conviés à cet événement. */
    public function guests(): BelongsToMany
    {
        return $this->belongsToMany(Guest::class);
    }

    /** Durée supposée d'un événement pour l'agenda (pas d'heure de fin saisie). */
    public const DEFAULT_DURATION_HOURS = 3;

    /** Lieu complet, pour l'agenda et l'itinéraire. */
    protected function fullLocation(): Attribute
    {
        return Attribute::get(fn () => trim("{$this->venue_name}, {$this->address}", ', '));
    }

    /**
     * « Ajouter à mon agenda » via Google Agenda (le calendrier de la
     * plupart des téléphones Android), sans téléchargement.
     */
    public function googleCalendarUrl(string $coupleNames): string
    {
        $start = $this->starts_at->copy()->utc();
        $end = $start->copy()->addHours(self::DEFAULT_DURATION_HOURS);

        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => "{$this->title} · {$coupleNames}",
            'dates' => $start->format('Ymd\THis\Z').'/'.$end->format('Ymd\THis\Z'),
            'location' => $this->full_location,
            'details' => $this->dress_code ? "Dress code : {$this->dress_code}" : '',
            'ctz' => config('app.timezone'),
        ]);
    }

    /**
     * Fichier .ics (iPhone et autres agendas), avec un rappel la veille.
     */
    public function toIcs(string $coupleNames): string
    {
        $escape = fn (string $text) => addcslashes($text, ',;\\');
        $start = $this->starts_at->copy()->utc();
        $end = $start->copy()->addHours(self::DEFAULT_DURATION_HOURS);

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//OuiDay//Invitation//FR',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:event-'.$this->id.'@ouiday',
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.$start->format('Ymd\THis\Z'),
            'DTEND:'.$end->format('Ymd\THis\Z'),
            'SUMMARY:'.$escape("{$this->title} · {$coupleNames}"),
            'LOCATION:'.$escape($this->full_location),
            'DESCRIPTION:'.$escape($this->dress_code ? "Dress code : {$this->dress_code}" : ''),
            'BEGIN:VALARM',
            'TRIGGER:-P1D',
            'ACTION:DISPLAY',
            'DESCRIPTION:'.$escape("Demain : {$this->title}"),
            'END:VALARM',
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", $lines)."\r\n";
    }

    /**
     * Lien « Itinéraire » : l'URL Google Maps fournie, sinon une recherche
     * sur le nom du lieu et l'adresse.
     */
    protected function directionsUrl(): Attribute
    {
        return Attribute::get(function () {
            if ($this->google_maps_url) {
                return $this->google_maps_url;
            }

            $query = trim("{$this->venue_name}, {$this->address}", ', ');

            return 'https://www.google.com/maps/search/?api=1&query='.urlencode($query.', Lomé, Togo');
        });
    }
}
