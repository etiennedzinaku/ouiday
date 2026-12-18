<?php

namespace App\Support\Surprise\Steps;

use App\Enums\Surprise\MediaKind;
use App\Models\SurpriseCard;
use App\Models\SurpriseCardMedia;
use Closure;

/** Photos : des ballons qui bougent quand on penche le téléphone, à éclater. */
class BalloonsStep extends BaseStep
{
    public const MAX_PHOTOS = 6;

    public function key(): string
    {
        return 'balloons';
    }

    public function label(): string
    {
        return 'Photos';
    }

    public function question(): string
    {
        return 'Des photos de vous deux ?';
    }

    public function isFilled(SurpriseCard $card): bool
    {
        return $card->media->contains('kind', MediaKind::Photo);
    }

    public function publicPayload(SurpriseCard $card, Closure $mediaUrl): array
    {
        return [
            'photos' => $card->media->where('kind', MediaKind::Photo)->map(fn (SurpriseCardMedia $photo) => $mediaUrl($photo))->values()->all(),
        ];
    }

    public function summary(SurpriseCard $card): ?string
    {
        $count = $card->media->where('kind', MediaKind::Photo)->count();

        return $count ? trans_choice(':count photo|:count photos', $count) : null;
    }
}
