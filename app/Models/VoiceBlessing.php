<?php

namespace App\Models;

use Database\Factories\VoiceBlessingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Bénédiction vocale laissée par un invité depuis son invitation. Le fichier
 * reste privé : seuls les mariés (et l'invité lui-même) peuvent l'écouter.
 */
#[Fillable(['wedding_id', 'guest_id', 'path', 'mime_type', 'duration', 'is_favorite'])]
class VoiceBlessing extends Model
{
    /** @use HasFactory<VoiceBlessingFactory> */
    use HasFactory;

    /** Disque privé : jamais servi directement par le serveur web. */
    public const DISK = 'local';

    protected function casts(): array
    {
        return [
            'duration' => 'integer',
            'is_favorite' => 'boolean',
        ];
    }

    /** Le fichier disparaît avec la bénédiction. */
    protected static function booted(): void
    {
        static::deleted(fn (VoiceBlessing $blessing) => Storage::disk(self::DISK)->delete($blessing->path));
    }

    public function wedding(): BelongsTo
    {
        return $this->belongsTo(Wedding::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class)->withTrashed();
    }

    /** Extension du fichier selon le format enregistré par le téléphone. */
    public static function extensionFor(string $mimeType): string
    {
        return match (true) {
            str_contains($mimeType, 'webm') => 'webm',
            str_contains($mimeType, 'ogg') => 'ogg',
            str_contains($mimeType, 'mpeg') => 'mp3',
            str_contains($mimeType, 'wav') => 'wav',
            default => 'm4a',
        };
    }
}
