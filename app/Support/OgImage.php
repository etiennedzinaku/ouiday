<?php

namespace App\Support;

use App\Models\Wedding;
use GdImage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Image d'aperçu des liens (Open Graph), celle qu'affiche WhatsApp quand on
 * envoie une invitation : 1200 × 630, prénoms des mariés, date et couleurs
 * du thème, sur la photo de couverture si le mariage en a une.
 *
 * L'image est générée une seule fois puis servie comme un fichier statique.
 * Son nom contient une empreinte des informations affichées : dès qu'elles
 * changent (prénoms, date, thème, couleurs, photo), une nouvelle image est
 * créée sous un nouveau nom, ce qui force aussi WhatsApp à la recharger.
 */
class OgImage
{
    public const WIDTH = 1200;

    public const HEIGHT = 630;

    /** À incrémenter quand le dessin change, pour régénérer toutes les images. */
    private const VERSION = 2;

    private const BRAND = [
        'bg' => '#1C1714', 'accent' => '#D4B26A', 'light' => '#E2C98E',
        'text' => '#FDFBF7', 'muted' => '#B9AC9C',
    ];

    /** Adresse publique de l'aperçu d'un mariage (null si la génération échoue). */
    public static function forWedding(Wedding $wedding): ?string
    {
        $fingerprint = self::fingerprint([
            $wedding->groom_name, $wedding->bride_name, $wedding->groom_family, $wedding->bride_family,
            $wedding->wedding_date->toDateString(), $wedding->theme->value, $wedding->custom_colors, $wedding->cover_photo,
            // Le style du thème : quand son design change, l'aperçu est redessiné.
            TicketPdf::style($wedding->theme),
        ]);

        return self::cached("weddings/{$wedding->id}", "og-{$fingerprint}.jpg", fn () => self::drawWedding($wedding));
    }

    /** Aperçu de la page d'accueil de OuiDay. */
    public static function forBrand(): ?string
    {
        return self::cached('og', 'ouiday-'.self::fingerprint(['brand']).'.jpg', fn () => self::drawBrand());
    }

    /**
     * Renvoie l'image si elle existe déjà, sinon la dessine, l'enregistre et
     * supprime les anciennes versions du même dossier.
     */
    private static function cached(string $directory, string $filename, callable $draw): ?string
    {
        $disk = Storage::disk('public');
        $path = "{$directory}/{$filename}";

        if (! $disk->exists($path)) {
            try {
                $disk->put($path, self::toJpeg($draw()));
            } catch (Throwable $e) {
                Log::warning('Aperçu de lien impossible à générer.', ['path' => $path, 'error' => $e->getMessage()]);

                return null;
            }

            $prefix = Str::before($filename, '-').'-';
            foreach ($disk->files($directory) as $old) {
                if ($old !== $path && str_starts_with(basename($old), $prefix) && str_ends_with($old, '.jpg')) {
                    $disk->delete($old);
                }
            }
        }

        return url($disk->url($path));
    }

    /** Empreinte courte, salée par la clé de l'application : le nom du fichier n'est pas devinable. */
    private static function fingerprint(array $data): string
    {
        return substr(hash_hmac('sha256', json_encode([self::VERSION, $data]), (string) config('app.key')), 0, 16);
    }

    /* ----------------------------------------------------------------
     | Dessin
     | ---------------------------------------------------------------- */

    private static function drawWedding(Wedding $wedding): GdImage
    {
        $style = TicketPdf::style($wedding->theme, $wedding->custom_colors);
        $fonts = array_map(fn (array $font) => resource_path('fonts/pdf/'.$font[1]), $style['fonts']);

        $image = self::canvas();
        $photo = self::loadCover($wedding);

        if ($photo) {
            // Photo du couple assombrie, texte clair par-dessus.
            imagecopyresampled($image, $photo, 0, 0, 0, 0, self::WIDTH, self::HEIGHT, imagesx($photo), imagesy($photo));
            self::verticalShade($image, 95, 48);
            self::radialShade($image, '#000000', 80);
            $colors = [
                'text' => '#FFF8EC',
                'accent' => ThemePalette::mix($style['accent'], '#FFFFFF', .35),
                'muted' => '#EADFCB',
            ];
            $shadow = true;
        } else {
            imagefilledrectangle($image, 0, 0, self::WIDTH, self::HEIGHT, self::color($image, $style['bg']));
            self::lattice($image, $style['accent'], ThemePalette::isDark($style['bg']) ? 112 : 110);
            // Le motif s'efface au centre, derrière le texte.
            self::radialShade($image, $style['bg'], 116, true);
            if (ThemePalette::isDark($style['bg'])) {
                // Halo doré, uniquement sur fond sombre (sur fond clair, il ternit l'ivoire).
                self::radialShade($image, $style['accent'], 126, true);
            }
            $colors = ['text' => $style['title'], 'accent' => $style['accent'], 'muted' => $style['muted']];
            $shadow = false;
        }

        self::bands($image, $style['band']);
        self::frame($image, $colors['accent']);

        $date = Str::upper($wedding->wedding_date->translatedFormat('l j F Y'));

        $blocks = [
            ['spaced', 'INVITATION AU MARIAGE DE', $fonts['title'], 17, $colors['accent'], 5],
            ['gap', 18],
            ['names', [$wedding->groom_name, '&', $wedding->bride_name], $fonts['script'], [$colors['text'], $colors['accent']]],
            ['gap', 22],
            ['divider', $colors['accent']],
            ['gap', 26],
            ['spaced', $date, $fonts['title'], 25, $colors['text'], 4],
        ];

        if ($wedding->families_line) {
            $blocks[] = ['gap', 16];
            $blocks[] = ['text', 'Familles '.$wedding->families_line, $fonts['italic'], 22, $colors['muted']];
        }

        self::layout($image, $blocks, $shadow);

        return $image;
    }

    private static function drawBrand(): GdImage
    {
        $b = self::BRAND;
        $fonts = [
            'title' => resource_path('fonts/pdf/CormorantGaramond-SemiBold.ttf'),
            'script' => resource_path('fonts/pdf/GreatVibes-Regular.ttf'),
            'italic' => resource_path('fonts/pdf/EBGaramond-Italic.ttf'),
        ];

        $image = self::canvas();
        imagefilledrectangle($image, 0, 0, self::WIDTH, self::HEIGHT, self::color($image, $b['bg']));
        self::lattice($image, $b['accent'], 110);
        self::radialShade($image, $b['bg'], 116, true);
        self::radialShade($image, $b['accent'], 126, true);
        self::bands($image, [$b['accent'], $b['bg'], '#1E6B47', $b['bg'], '#B5532A', $b['light']]);
        self::frame($image, $b['accent']);

        self::layout($image, [
            ['logo', $b['accent']],
            ['gap', 22],
            ['spaced', 'INVITATIONS DE MARIAGE · LOMÉ', $fonts['title'], 17, $b['accent'], 5],
            ['gap', 12],
            ['names', ['Dites', 'oui,', ''], $fonts['script'], [$b['text'], $b['light']]],
            ['gap', 4],
            ['text', 'on s\'occupe de l\'invitation.', $fonts['title'], 46, $b['text']],
            ['gap', 24],
            ['divider', $b['accent']],
            ['gap', 22],
            ['text', 'Envoyée sur WhatsApp · Réponses en temps réel · Billets QR code', $fonts['italic'], 23, $b['muted']],
        ], false);

        return $image;
    }

    /**
     * Empile les blocs de texte, centrés horizontalement et verticalement.
     * Chaque bloc est d'abord mesuré, puis dessiné.
     */
    private static function layout(GdImage $image, array $blocks, bool $shadow): void
    {
        $measured = [];
        foreach ($blocks as $block) {
            $measured[] = [$block, self::measure($block)];
        }

        $total = array_sum(array_column(array_column($measured, 1), 'height'));
        $y = (int) round((self::HEIGHT - $total) / 2);

        foreach ($measured as [$block, $size]) {
            self::render($image, $block, $size, $y, $shadow);
            $y += $size['height'];
        }
    }

    /** @return array{width:int, height:int, top:int, size?:float} */
    private static function measure(array $block): array
    {
        return match ($block[0]) {
            'gap' => ['width' => 0, 'height' => $block[1], 'top' => 0],
            'divider' => ['width' => 260, 'height' => 12, 'top' => 0],
            'logo' => ['width' => 96, 'height' => 80, 'top' => 0],
            'spaced' => self::box($block[2], $block[3], $block[1], $block[5]),
            'text' => self::box($block[2], $block[3], $block[1]),
            'names' => self::namesBox($block),
        };
    }

    private static function render(GdImage $image, array $block, array $size, int $top, bool $shadow): void
    {
        $center = self::WIDTH / 2;

        switch ($block[0]) {
            case 'divider':
                $color = self::color($image, $block[1], 30);
                $mid = $top + 6;
                imagesetthickness($image, 2);
                imageline($image, (int) ($center - 130), $mid, (int) ($center - 16), $mid, $color);
                imageline($image, (int) ($center + 16), $mid, (int) ($center + 130), $mid, $color);
                imagesetthickness($image, 1);
                self::diamond($image, (int) $center, $mid, 7, self::color($image, $block[1]));
                break;

            case 'logo':
                // Monogramme OuiDay : deux alliances entrelacées et un losange.
                $color = self::color($image, $block[1]);
                imagesetthickness($image, 4);
                foreach ([-15, 15] as $dx) {
                    imagearc($image, (int) ($center + $dx), $top + 50, 54, 54, 0, 360, $color);
                }
                imagesetthickness($image, 1);
                self::diamond($image, (int) $center, $top + 9, 8, $color);
                break;

            case 'spaced':
            case 'text':
                [, $text, $font, $pt, $hex] = $block;
                $tracking = $block[5] ?? 0;
                $x = (int) round($center - $size['width'] / 2);
                $baseline = $top - $size['top'];
                if ($shadow) {
                    self::write($image, $font, $pt, $x, $baseline + 2, $text, '#000000', 70, $tracking);
                }
                self::write($image, $font, $pt, $x, $baseline, $text, $hex, 0, $tracking);
                break;

            case 'names':
                [, $parts, $font, [$main, $accent]] = $block;
                $pt = $size['size'];
                $x = (int) round($center - $size['width'] / 2);
                $baseline = $top - $size['top'];
                foreach ($size['pieces'] as $i => [$piece, $width]) {
                    if ($shadow) {
                        self::write($image, $font, $pt, $x, $baseline + 3, $piece, '#000000', 60);
                    }
                    self::write($image, $font, $pt, $x, $baseline, $piece, $i === 1 ? $accent : $main);
                    $x += $width;
                }
                break;
        }
    }

    /**
     * Prénoms en écriture script, réduits si besoin pour tenir dans l'image.
     * Le « & » (ou le mot du milieu) est dessiné dans la couleur d'accent.
     */
    private static function namesBox(array $block): array
    {
        [, $parts, $font] = $block;
        $pieces = array_values(array_filter($parts, fn ($p) => $p !== ''));

        // Les polices script ont des espaces très étroits : on ajoute un vrai blanc entre les mots.
        for ($pt = 96; $pt > 30; $pt -= 3) {
            $gap = (int) round($pt * .32);
            $widths = array_map(fn ($p) => self::box($font, $pt, $p)['width'] + $gap, $pieces);
            $widths[count($widths) - 1] -= $gap;
            if (array_sum($widths) <= 1000) {
                break;
            }
        }

        $box = self::box($font, $pt, implode(' ', $pieces));

        return [
            'width' => array_sum($widths),
            'height' => $box['height'],
            'top' => $box['top'],
            'size' => $pt,
            'pieces' => array_map(null, $pieces, $widths),
        ];
    }

    /** Dimensions d'un texte, avec espacement des lettres éventuel. */
    private static function box(string $font, float $pt, string $text, int $tracking = 0): array
    {
        $b = imagettfbbox($pt, 0, $font, $text);
        $top = min($b[5], $b[7]);
        $bottom = max($b[1], $b[3]);
        $width = max($b[2], $b[4]) - min($b[0], $b[6]);

        if ($tracking) {
            $width = 0;
            foreach (mb_str_split($text) as $char) {
                $width += self::advance($font, $pt, $char) + $tracking;
            }
            $width -= $tracking;
        }

        return ['width' => (int) $width, 'height' => (int) ($bottom - $top), 'top' => (int) $top];
    }

    private static function advance(string $font, float $pt, string $char): float
    {
        $b = imagettfbbox($pt, 0, $font, $char === ' ' ? 'n' : $char);

        return $char === ' ' ? ($b[2] - $b[0]) * .6 : $b[2] - $b[0];
    }

    private static function write(GdImage $image, string $font, float $pt, int $x, int $y, string $text, string $hex, int $alpha = 0, int $tracking = 0): void
    {
        $color = self::color($image, $hex, $alpha);

        if (! $tracking) {
            imagettftext($image, $pt, 0, $x, $y, $color, $font, $text);

            return;
        }

        foreach (mb_str_split($text) as $char) {
            if ($char !== ' ') {
                imagettftext($image, $pt, 0, (int) round($x), $y, $color, $font, $char);
            }
            $x += self::advance($font, $pt, $char) + $tracking;
        }
    }

    /* ----------------------------------------------------------------
     | Décors
     | ---------------------------------------------------------------- */

    private static function canvas(): GdImage
    {
        $image = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagealphablending($image, true);

        return $image;
    }

    /** Bandes en haut et en bas, aux couleurs du thème (motif kente, filet doré...). */
    private static function bands(GdImage $image, array $palette): void
    {
        $widths = [30, 8, 30, 8];
        foreach ([[0, 9], [self::HEIGHT - 10, self::HEIGHT]] as [$y1, $y2]) {
            for ($x = 0, $i = 0; $x < self::WIDTH; $i++) {
                $w = $widths[$i % count($widths)];
                imagefilledrectangle($image, $x, $y1, $x + $w - 1, $y2, self::color($image, $palette[$i % count($palette)]));
                $x += $w;
            }
        }
    }

    /** Double cadre fin avec losanges dans les coins. */
    private static function frame(GdImage $image, string $hex): void
    {
        $outer = self::color($image, $hex, 55);
        $inner = self::color($image, $hex, 95);
        imagerectangle($image, 34, 34, self::WIDTH - 35, self::HEIGHT - 35, $outer);
        imagerectangle($image, 42, 42, self::WIDTH - 43, self::HEIGHT - 43, $inner);

        foreach ([[34, 34], [self::WIDTH - 35, 34], [34, self::HEIGHT - 35], [self::WIDTH - 35, self::HEIGHT - 35]] as [$x, $y]) {
            self::diamond($image, $x, $y, 6, self::color($image, $hex, 10));
        }
    }

    /** Motif de losanges très discret, comme sur la marque. */
    private static function lattice(GdImage $image, string $hex, int $alpha): void
    {
        $color = self::color($image, $hex, $alpha);
        for ($y = -24; $y < self::HEIGHT + 48; $y += 48) {
            for ($x = -24; $x < self::WIDTH + 48; $x += 48) {
                imagepolygon($image, [$x + 24, $y + 2, $x + 46, $y + 24, $x + 24, $y + 46, $x + 2, $y + 24], $color);
            }
        }
    }

    /**
     * Halo (ou vignette) elliptique : des ellipses superposées, très
     * transparentes, qui s'accumulent vers le centre (halo) ou les bords.
     */
    private static function radialShade(GdImage $image, string $hex, int $alpha, bool $glow = false): void
    {
        $steps = 40;
        $color = self::color($image, $hex, $alpha);

        if ($glow) {
            for ($i = $steps; $i > 0; $i--) {
                imagefilledellipse($image, self::WIDTH / 2, self::HEIGHT / 2, (int) (1100 * $i / $steps), (int) (620 * $i / $steps), $color);
            }

            return;
        }

        // Vignette : les bords gauche et droit s'assombrissent progressivement.
        for ($x = 0; $x < self::WIDTH; $x++) {
            $t = abs($x - self::WIDTH / 2) / (self::WIDTH / 2);
            imageline($image, $x, 0, $x, self::HEIGHT, self::color($image, $hex, (int) round(127 - (127 - $alpha) * $t * $t)));
        }
    }

    /** Dégradé vertical sombre sur la photo : opacité de $topAlpha à $middleAlpha (0 = opaque, 127 = transparent). */
    private static function verticalShade(GdImage $image, int $topAlpha, int $middleAlpha): void
    {
        for ($y = 0; $y < self::HEIGHT; $y++) {
            // Plus sombre au centre (où est le texte), plus léger en haut et en bas.
            $t = 1 - abs($y - self::HEIGHT / 2) / (self::HEIGHT / 2);
            $alpha = (int) round($topAlpha + ($middleAlpha - $topAlpha) * $t);
            imageline($image, 0, $y, self::WIDTH, $y, self::color($image, '#000000', $alpha));
        }
    }

    private static function diamond(GdImage $image, int $x, int $y, int $r, int $color): void
    {
        imagefilledpolygon($image, [$x, $y - $r, $x + $r, $y, $x, $y + $r, $x - $r, $y], $color);
    }

    private static function loadCover(Wedding $wedding): ?GdImage
    {
        if (! $wedding->cover_photo || ! Storage::disk('public')->exists($wedding->cover_photo)) {
            return null;
        }

        return @imagecreatefromstring(Storage::disk('public')->get($wedding->cover_photo)) ?: null;
    }

    private static function color(GdImage $image, string $hex, int $alpha = 0): int
    {
        [$r, $g, $b] = sscanf(ltrim($hex, '#'), '%02x%02x%02x');

        return imagecolorallocatealpha($image, $r, $g, $b, $alpha);
    }

    private static function toJpeg(GdImage $image): string
    {
        imageinterlace($image, true);
        ob_start();
        imagejpeg($image, null, 84);

        return (string) ob_get_clean();
    }
}
