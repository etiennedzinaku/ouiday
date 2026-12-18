<?php

namespace App\Models;

use App\Enums\Surprise\MediaKind;
use Database\Factories\SurpriseCardMediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Photo ou vocal d'une carte surprise, sur le disque privé (servi par un
 * contrôleur, jamais directement). Supprimé quelques mois après
 * l'ouverture de la carte pour libérer de la place.
 */
#[Fillable(['card_id', 'kind', 'path', 'mime_type', 'position', 'duration'])]
class SurpriseCardMedia extends Model
{
    /** @use HasFactory<SurpriseCardMediaFactory> */
    use HasFactory, Prunable;

    public const DISK = 'local';

    protected function casts(): array
    {
        return [
            'kind' => MediaKind::class,
            'position' => 'integer',
            'duration' => 'integer',
        ];
    }

    /** Le fichier disparaît avec sa ligne. */
    protected static function booted(): void
    {
        static::deleted(fn (SurpriseCardMedia $media) => Storage::disk(self::DISK)->delete($media->path));
    }

    /** Fichiers des cartes ouvertes depuis plus de 6 mois (jamais ceux d'une carte pas encore ouverte). */
    public function prunable(): Builder
    {
        $limit = now()->subMonths((int) config('surprise.media_retention_months'));

        return static::whereHas('card', fn (Builder $card) => $card->where('opened_at', '<=', $limit));
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(SurpriseCard::class, 'card_id');
    }
}
