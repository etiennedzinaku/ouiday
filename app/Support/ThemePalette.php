<?php

namespace App\Support;

use App\Enums\WeddingTheme;

/**
 * Couleurs personnalisées d'un mariage, appliquées par-dessus son thème.
 *
 * L'admin ne choisit que deux couleurs (principale et fond) ; toutes les
 * nuances utiles en sont déduites : version claire et foncée, or des
 * prénoms, sceau, cartes, et couleur du texte selon que le fond est clair
 * ou sombre. On garantit ainsi un rendu lisible quelle que soit la demande.
 */
class ThemePalette
{
    /**
     * @param  array{accent?: string|null, background?: string|null}|null  $colors
     * @return array{css: string, browser: string|null}
     */
    public static function build(WeddingTheme $theme, ?array $colors): array
    {
        $accent = self::hex($colors['accent'] ?? null);
        $background = self::hex($colors['background'] ?? null);

        if (! $accent && ! $background) {
            return ['css' => '', 'browser' => null];
        }

        $vars = [];
        $darkBackground = $background ? self::isDark($background) : $theme->isDark();

        if ($background) {
            $bg2 = $darkBackground ? self::mix($background, '#000000', .45) : self::mix($background, '#000000', .06);
            $vars += [
                '--bg' => $background,
                '--bg-2' => $bg2,
                '--on-bg' => $darkBackground ? '#F6EBD4' : '#2B2620',
                '--muted-on-bg' => $darkBackground ? 'rgba(246, 235, 212, .7)' : 'rgba(43, 38, 32, .64)',
                '--glass' => $darkBackground ? 'rgba(0, 0, 0, .22)' : 'rgba(0, 0, 0, .04)',
                '--glass-strong' => 'rgba('.self::rgb($bg2).', .9)',
                '--env-inside' => $darkBackground ? $background : self::mix($background, '#000000', .18),
            ];
        }

        if ($accent) {
            $light = self::mix($accent, '#FFFFFF', .45);
            $dark = self::mix($accent, '#000000', .3);
            $glow = self::mix($accent, '#FFFFFF', .75);
            $deep = self::mix($accent, '#000000', .45);

            $vars += [
                '--accent' => $accent,
                '--accent-light' => $light,
                '--accent-dark' => $dark,
                '--accent-rgb' => self::rgb($accent),
                '--dust' => self::rgb($light),
                '--gold-foil' => "linear-gradient(100deg, {$deep} 0%, {$light} 22%, {$accent} 40%, {$glow} 50%, {$accent} 60%, {$light} 78%, {$deep} 100%)",
                '--seal' => "radial-gradient(circle at 35% 30%, {$glow} 0%, {$accent} 40%, {$dark} 100%)",
                '--seal-ink' => self::isDark($accent) ? '#FFFFFF' : '#2A1E06',
                '--card-gradient' => "linear-gradient(135deg, {$dark} 0%, {$accent} 35%, {$glow} 50%, {$light} 68%, {$dark} 100%)",
                '--card-ink' => self::isDark($accent) ? '#FFFFFF' : '#2A1E06',
                '--petals' => "{$accent}, {$light}, {$glow}, #FFFFFF",
            ];
        }

        // Titres : nuance claire sur fond sombre, nuance foncée sur fond clair.
        $vars['--title'] = $darkBackground
            ? ($vars['--accent-light'] ?? 'var(--accent-light)')
            : ($vars['--accent-dark'] ?? 'var(--accent-dark)');

        $css = ':root{'.collect($vars)->map(fn ($value, $name) => "{$name}:{$value}")->join(';').'}';

        return [
            'css' => $css,
            'browser' => $background ? $vars['--bg-2'] : null,
        ];
    }

    /** Accepte « #A1B2C3 » ou « A1B2C3 » ; renvoie null pour tout le reste. */
    public static function hex(?string $value): ?string
    {
        $value = ltrim(trim((string) $value), '#');

        return preg_match('/^[0-9a-fA-F]{6}$/', $value) ? '#'.strtoupper($value) : null;
    }

    /** « 217, 174, 69 » pour les transparences rgba(). */
    public static function rgb(string $hex): string
    {
        return implode(', ', self::channels($hex));
    }

    /** Mélange deux couleurs : $ratio = part de $with (0 à 1). */
    public static function mix(string $hex, string $with, float $ratio): string
    {
        $a = self::channels($hex);
        $b = self::channels($with);

        return sprintf('#%02X%02X%02X', ...array_map(
            fn ($i) => (int) round($a[$i] + ($b[$i] - $a[$i]) * $ratio),
            [0, 1, 2],
        ));
    }

    /** Luminance relative (WCAG) sous le seuil : couleur considérée comme sombre. */
    public static function isDark(string $hex): bool
    {
        [$r, $g, $b] = array_map(function ($c) {
            $c /= 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, self::channels($hex));

        return (0.2126 * $r + 0.7152 * $g + 0.0722 * $b) < 0.22;
    }

    /** @return array{0:int, 1:int, 2:int} */
    private static function channels(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }
}
