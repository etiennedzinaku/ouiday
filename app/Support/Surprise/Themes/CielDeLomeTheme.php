<?php

namespace App\Support\Surprise\Themes;

use App\Enums\Surprise\Occasion;

/**
 * « Ciel de Lomé » : nuit étoilée à explorer en tournant le téléphone, le
 * prénom se forme en étoiles, chaque souvenir est une étoile.
 */
class CielDeLomeTheme implements SurpriseTheme
{
    public function key(): string
    {
        return 'ciel-de-lome';
    }

    public function label(): string
    {
        return 'Ciel de Lomé';
    }

    public function tagline(): string
    {
        return 'Une nuit étoilée à explorer en tournant le téléphone. Son prénom s\'écrit en étoiles.';
    }

    public function occasions(): array
    {
        return Occasion::cases();
    }

    public function steps(Occasion $occasion): array
    {
        return match ($occasion) {
            Occasion::Birthday => ['lock', 'sky-name', 'candles', 'balloons', 'message', 'quiz', 'gift', 'hidden-voice', 'reply', 'outro'],
            Occasion::NewYear => ['lock', 'sky-name', 'new-year', 'balloons', 'message', 'quiz', 'gift', 'hidden-voice', 'reply', 'outro'],
        };
    }
}
