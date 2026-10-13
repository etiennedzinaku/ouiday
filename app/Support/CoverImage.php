<?php

namespace App\Support;

use App\Models\Wedding;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Photo de couverture d'un mariage : recadrée au format des aperçus de
 * lien (1200 × 630, celui qu'affiche WhatsApp) et compressée en JPEG
 * léger, quelle que soit la photo envoyée par l'admin (souvent 5 Mo et plus).
 */
class CoverImage
{
    public const WIDTH = 1200;

    public const HEIGHT = 630;

    /** Plus grand côté de la version plein écran (thème Portrait). */
    public const HERO_MAX_SIDE = 1600;

    /** Chemin de la version plein écran d'une photo de couverture. */
    public static function heroPath(string $coverPath): string
    {
        return preg_replace('/\.jpg$/', '-hero.jpg', $coverPath);
    }

    /** Supprime la photo de couverture et sa version plein écran. */
    public static function delete(string $coverPath): void
    {
        Storage::disk('public')->delete([$coverPath, self::heroPath($coverPath)]);
    }

    public static function store(UploadedFile $file, Wedding $wedding): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if (! $source) {
            throw new RuntimeException('Image illisible.');
        }

        $source = self::applyExifOrientation($source, $file);

        // Recadrage centré au ratio 1200/630, puis redimensionnement.
        $w = imagesx($source);
        $h = imagesy($source);
        $ratio = self::WIDTH / self::HEIGHT;
        [$cropW, $cropH] = $w / $h > $ratio ? [(int) round($h * $ratio), $h] : [$w, (int) round($w / $ratio)];
        $x = (int) (($w - $cropW) / 2);
        $y = (int) (($h - $cropH) / 3); // un peu plus haut que le centre : on garde les visages

        $target = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagecopyresampled($target, $source, 0, 0, $x, $y, self::WIDTH, self::HEIGHT, $cropW, $cropH);
        imageinterlace($target, true);

        ob_start();
        imagejpeg($target, null, 78);
        $jpeg = ob_get_clean();

        $path = "weddings/{$wedding->id}/cover-".Str::random(8).'.jpg';
        Storage::disk('public')->put($path, $jpeg);

        // Version entière (non recadrée, 1600 px au plus) pour le plein écran du thème Portrait.
        $scale = min(1, self::HERO_MAX_SIDE / max($w, $h));
        $hero = imagecreatetruecolor((int) round($w * $scale), (int) round($h * $scale));
        imagecopyresampled($hero, $source, 0, 0, 0, 0, imagesx($hero), imagesy($hero), $w, $h);
        imageinterlace($hero, true);
        ob_start();
        imagejpeg($hero, null, 80);
        Storage::disk('public')->put(self::heroPath($path), ob_get_clean());

        // L'ancienne photo est supprimée.
        if ($wedding->cover_photo && $wedding->cover_photo !== $path) {
            self::delete($wedding->cover_photo);
        }

        return $path;
    }

    /** Les photos de téléphone sont souvent « couchées » : on applique l'orientation EXIF. */
    public static function applyExifOrientation(\GdImage $image, UploadedFile $file): \GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array(strtolower($file->getClientOriginalExtension()), ['jpg', 'jpeg'], true)) {
            return $image;
        }

        $orientation = @exif_read_data($file->getRealPath())['Orientation'] ?? 1;

        return match ((int) $orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };
    }
}
