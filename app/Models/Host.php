<?php

namespace App\Models;

use Database\Factories\HostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Une autre personne qui invite, en plus des mariés (la sœur du marié,
 * les parents...) : elle a son onglet dans la liste et l'envoi en série.
 */
#[Fillable(['wedding_id', 'name'])]
class Host extends Model
{
    /** @use HasFactory<HostFactory> */
    use HasFactory;

    public function wedding(): BelongsTo
    {
        return $this->belongsTo(Wedding::class);
    }

    public function guests(): HasMany
    {
        return $this->hasMany(Guest::class);
    }
}
