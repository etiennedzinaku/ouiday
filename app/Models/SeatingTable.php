<?php

namespace App\Models;

use Database\Factories\SeatingTableFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Une table de la salle, placée sur le plan de tables du couple.
 * Les invités y sont rattachés par leur nom de table (guests.table_name) :
 * l'import Excel et l'accueil du jour J restent inchangés.
 */
#[Fillable(['wedding_id', 'name', 'capacity', 'shape', 'pos_x', 'pos_y', 'location_hint'])]
class SeatingTable extends Model
{
    /** @use HasFactory<SeatingTableFactory> */
    use HasFactory;

    public const SHAPES = ['round' => 'Ronde', 'long' => 'Rectangulaire'];

    protected $attributes = [
        'capacity' => 10,
        'shape' => 'round',
        'pos_x' => 500,
        'pos_y' => 500,
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'pos_x' => 'integer',
            'pos_y' => 'integer',
        ];
    }

    public function wedding(): BelongsTo
    {
        return $this->belongsTo(Wedding::class);
    }
}
