<?php

namespace App\Http\Controllers\Surprise;

use App\Enums\Surprise\MediaKind;
use App\Http\Controllers\Controller;
use App\Http\Controllers\VoiceBlessingController;
use App\Models\SurpriseCard;
use App\Models\SurpriseCardMedia;
use App\Models\VoiceBlessing;
use App\Support\Surprise\CardBuilder;
use App\Support\Surprise\Steps\BalloonsStep;
use App\Support\Surprise\Steps\HiddenVoiceStep;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Photos et vocal caché ajoutés pendant la création. Les photos arrivent
 * déjà réduites par le téléphone ; tout reste sur le disque privé.
 */
class BuilderMediaController extends Controller
{
    public function store(Request $request, SurpriseCard $card): JsonResponse
    {
        abort_unless($card->isEditable(), 403);
        App::setLocale('fr');

        $kind = MediaKind::from($request->validate(['kind' => ['required', Rule::in([MediaKind::Photo->value, MediaKind::Voice->value])]])['kind']);

        return response()->json(['media' => CardBuilder::mediaState($card, $kind === MediaKind::Photo
            ? $this->storePhoto($request, $card)
            : $this->storeVoice($request, $card))]);
    }

    public function show(SurpriseCard $card, SurpriseCardMedia $media): BinaryFileResponse
    {
        abort_unless(Storage::disk(SurpriseCardMedia::DISK)->exists($media->path), 404);

        return response()->file(Storage::disk(SurpriseCardMedia::DISK)->path($media->path), [
            'Content-Type' => $media->mime_type,
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function destroy(SurpriseCard $card, SurpriseCardMedia $media): Response
    {
        abort_unless($card->isEditable(), 403);
        $media->delete();

        return response()->noContent();
    }

    /** @throws ValidationException */
    private function storePhoto(Request $request, SurpriseCard $card): SurpriseCardMedia
    {
        $request->validate(['file' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:8192']], [
            'file.*' => 'Choisis une photo (JPEG, PNG ou WebP, 8 Mo au plus).',
        ]);

        $count = $card->media()->where('kind', MediaKind::Photo)->count();

        if ($count >= BalloonsStep::MAX_PHOTOS) {
            throw ValidationException::withMessages(['file' => 'Tu as déjà '.BalloonsStep::MAX_PHOTOS.' photos : retires-en une pour en ajouter.']);
        }

        $file = $request->file('file');
        $extension = match ($file->getMimeType()) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        return $card->media()->create([
            'kind' => MediaKind::Photo,
            'path' => $file->storeAs("surprises/{$card->id}", Str::random(24).'.'.$extension, SurpriseCardMedia::DISK),
            'mime_type' => $file->getMimeType(),
            'position' => $count,
        ]);
    }

    /** Un seul vocal caché : en enregistrer un nouveau remplace le précédent. */
    private function storeVoice(Request $request, SurpriseCard $card): SurpriseCardMedia
    {
        $request->validate([
            'file' => ['required', 'file', 'mimetypes:'.implode(',', VoiceBlessingController::MIME_TYPES), 'max:10240'],
            'duration' => ['required', 'integer', 'min:1', 'max:'.(HiddenVoiceStep::MAX_SECONDS + 2)],
        ], [
            'file.*' => 'Enregistre ton vocal avec le bouton micro.',
            'duration.max' => 'Ton vocal ne doit pas dépasser une minute.',
        ]);

        $file = $request->file('file');
        $mimeType = str_replace('video/', 'audio/', (string) $file->getMimeType());

        $card->media()->where('kind', MediaKind::Voice)->get()->each->delete();

        return $card->media()->create([
            'kind' => MediaKind::Voice,
            'path' => $file->storeAs("surprises/{$card->id}", Str::random(24).'.'.VoiceBlessing::extensionFor($mimeType), SurpriseCardMedia::DISK),
            'mime_type' => $mimeType,
            'duration' => $request->integer('duration'),
        ]);
    }
}
