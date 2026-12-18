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
}
