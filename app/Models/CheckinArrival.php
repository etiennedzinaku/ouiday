<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un passage à l'entrée : combien de personnes d'une invitation sont
 * arrivées à ce moment-là (une grande famille peut arriver en plusieurs
 * fois), et leurs prénoms si l'accueil les a notés.
 */
#[Fillable(['guest_id', 'people', 'names', 'arrived_at'])]
class CheckinArrival extends Model
{
    protected function casts(): array
    {
        return [
            'people' => 'integer',
            'arrived_at' => 'datetime',
        ];
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }
}
