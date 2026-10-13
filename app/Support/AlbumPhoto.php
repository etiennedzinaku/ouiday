<?php

namespace App\Support;

use App\Models\Guest;
use App\Models\Wedding;
use App\Models\WeddingPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Photo déposée dans l'album partagé : redressée (orientation du téléphone),
 * réduite à 1600 px et compressée en JPEG pour rester légère en 3G.
 */
class AlbumPhoto
{
    public const MAX_SIDE = 1600;

    /** Formats et poids acceptés à l'envoi. */
    public const RULES = ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:15360'];

    public static function store(UploadedFile $file, Wedding $wedding, ?Guest $guest = null, ?string $uploaderName = null): WeddingPhoto
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if (! $source) {
            throw new RuntimeException('Image illisible.');
        }

        $source = CoverImage::applyExifOrientation($source, $file);

        $w = imagesx($source);
        $h = imagesy($source);
        $scale = min(1, self::MAX_SIDE / max($w, $h));
        $tw = (int) round($w * $scale);
        $th = (int) round($h * $scale);

        $target = imagecreatetruecolor($tw, $th);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $tw, $th, $w, $h);
        imageinterlace($target, true);

        ob_start();
        imagejpeg($target, null, 80);
        $jpeg = ob_get_clean();

        $path = "albums/{$wedding->id}/".Str::random(20).'.jpg';
        Storage::disk('public')->put($path, $jpeg);

        return $wedding->photos()->create([
            'guest_id' => $guest?->id,
            'uploader_name' => $guest ? null : (filled($uploaderName) ? Str::limit(trim($uploaderName), 100, '') : null),
            'path' => $path,
            'width' => $tw,
            'height' => $th,
        ]);
    }
}
