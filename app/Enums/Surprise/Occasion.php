<?php

namespace App\Enums\Surprise;

/** Occasion d'une carte surprise. */
enum Occasion: string
{
    case Birthday = 'birthday';
    case NewYear = 'new_year';

    public function label(): string
    {
        return match ($this) {
            self::Birthday => 'Anniversaire',
            self::NewYear => 'Nouvel an',
        };
    }
}
