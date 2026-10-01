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
    'google_maps_url', 'dress_code',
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
