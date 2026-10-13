<?php

namespace App\Models;

use Database\Factories\WeddingPhotoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Photo de l'album partagé, déposée par un invité pendant ou après le mariage.
 */
#[Fillable(['wedding_id', 'guest_id', 'uploader_name', 'path', 'width', 'height', 'is_hidden'])]
class WeddingPhoto extends Model
{
    /** @use HasFactory<WeddingPhotoFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_hidden' => 'boolean',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    /** Le fichier disparaît avec la photo. */
    protected static function booted(): void
    {
        static::deleted(fn (WeddingPhoto $photo) => Storage::disk('public')->delete($photo->path));
    }

    public function wedding(): BelongsTo
    {
        return $this->belongsTo(Wedding::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class)->withTrashed();
    }

    protected function url(): Attribute
    {
        return Attribute::get(fn () => Storage::disk('public')->url($this->path));
    }

    /** Nom affiché sous la photo. */
    protected function authorName(): Attribute
    {
        return Attribute::get(fn () => $this->guest?->display_name ?? $this->uploader_name);
    }

    public function scopeVisible(Builder $query): void
    {
        $query->where('is_hidden', false);
    }
}
