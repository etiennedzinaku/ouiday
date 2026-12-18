<?php

namespace App\Support\Surprise\Steps;

use App\Enums\Surprise\MediaKind;
use App\Models\SurpriseCard;
use Closure;

/** Vocal caché de l'expéditeur, joué à la fin de la carte. */
class HiddenVoiceStep extends BaseStep
{
    public const MAX_SECONDS = 60;

    public function key(): string
    {
        return 'hidden-voice';
    }

    public function label(): string
    {
        return 'Vocal';
    }

    public function question(): string
    {
        return 'Un vocal caché pour :name ?';
    }

    public function isFilled(SurpriseCard $card): bool
    {
        return $card->media->contains('kind', MediaKind::Voice);
    }

    public function publicPayload(SurpriseCard $card, Closure $mediaUrl): array
    {
        $voice = $card->media->firstWhere('kind', MediaKind::Voice);

        return $voice ? ['url' => $mediaUrl($voice), 'duration' => $voice->duration] : [];
    }

    public function summary(SurpriseCard $card): ?string
    {
        $voice = $card->media->firstWhere('kind', MediaKind::Voice);

        return $voice ? 'Vocal de '.$voice->duration.' s' : null;
    }
}
