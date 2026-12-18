<?php

namespace App\Support\Surprise;

use App\Enums\Surprise\Occasion;
use App\Support\Surprise\Steps\SurpriseStep;
use App\Support\Surprise\Themes\SurpriseTheme;
use Illuminate\Support\Collection;

/**
 * Registre des modules et des thèmes déclarés dans config/surprise.php.
 */
class SurpriseModules
{
    /** @return Collection<string, SurpriseStep> modules, dans l'ordre des questions */
    public static function steps(?Occasion $occasion = null): Collection
    {
        return collect(config('surprise.steps'))
            ->map(fn (string $class) => app($class))
            ->filter(fn (SurpriseStep $step) => $occasion === null || in_array($occasion, $step->occasions(), true))
            ->keyBy(fn (SurpriseStep $step) => $step->key());
    }

    public static function step(string $key): ?SurpriseStep
    {
        return static::steps()->get($key);
    }

    /** @return Collection<string, SurpriseTheme> */
    public static function themes(?Occasion $occasion = null): Collection
    {
        return collect(config('surprise.themes'))
            ->map(fn (string $class) => app($class))
            ->filter(fn (SurpriseTheme $theme) => $occasion === null || in_array($occasion, $theme->occasions(), true))
            ->keyBy(fn (SurpriseTheme $theme) => $theme->key());
    }

    public static function theme(string $key): ?SurpriseTheme
    {
        return static::themes()->get($key);
    }
}
