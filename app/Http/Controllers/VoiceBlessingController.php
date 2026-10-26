<?php

namespace App\Http\Controllers;

use App\Models\Guest;
use App\Models\VoiceBlessing;
use App\Notifications\BlessingReceived;
use App\Support\CoupleNotifier;
use App\Support\PublicLocale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Bénédiction vocale enregistrée par l'invité depuis son invitation : une
 * minute pour bénir les mariés, dans la langue de son choix. Une seule par
 * invité : en enregistrer une nouvelle remplace la précédente.
 *
 * Le vocal s'enregistre sur place avec le micro (pas d'import de fichier) :
 * seuls les formats de l'enregistreur du navigateur sont acceptés.
 */
class VoiceBlessingController extends Controller
{
    /**
     * Formats de l'enregistreur du navigateur (Android : WebM/Ogg, iPhone : MP4).
     * Un WebM ou un MP4 sans image est parfois reconnu comme « vidéo ».
     */
    public const MIME_TYPES = ['audio/webm', 'video/webm', 'audio/ogg', 'audio/mp4', 'audio/x-m4a', 'video/mp4'];

    /** Durée maximale en secondes : une minute, avec une marge pour l'arrondi. */
    private const MAX_SECONDS = 62;

    public function store(Request $request, Guest $guest): RedirectResponse|JsonResponse
    {
        $wedding = $guest->wedding;
        abort_unless($wedding->is_active && $wedding->voice_blessings_enabled, 404);
        PublicLocale::apply($request, $guest->preferredLocale());

        $request->validate([
            'audio' => ['required', 'file', 'mimetypes:'.implode(',', self::MIME_TYPES), 'max:10240'],
            'duration' => ['required', 'integer', 'min:1', 'max:'.self::MAX_SECONDS],
        ], [
            'audio.required' => __('Enregistrez votre message avant de l\'envoyer.'),
            'audio.mimetypes' => __('Enregistrez votre message avec le bouton micro de l\'invitation.'),
            'audio.max' => __('L\'enregistrement ne doit pas dépasser 10 Mo.'),
            'duration.required' => __('Enregistrez votre message avec le bouton micro de l\'invitation.'),
            'duration.max' => __('Votre message ne doit pas dépasser une minute.'),
        ]);

        $file = $request->file('audio');
        $mimeType = str_replace('video/', 'audio/', (string) $file->getMimeType());
        $path = $file->storeAs("benedictions/{$wedding->id}", Str::random(20).'.'.VoiceBlessing::extensionFor($mimeType), VoiceBlessing::DISK);

        $isFirst = ! $guest->voiceBlessing()->exists();
        $guest->voiceBlessing?->delete();

        VoiceBlessing::create([
            'wedding_id' => $wedding->id,
            'guest_id' => $guest->id,
            'path' => $path,
            'mime_type' => $mimeType,
            'duration' => $request->integer('duration'),
        ]);

        if ($isFirst) {
            CoupleNotifier::send($wedding, new BlessingReceived($guest));
        }

        $request->session()->flash('blessing_saved', true);
        $back = route('invitation.show', $guest->token).'#benediction';

        // Enregistrement envoyé par le script de la page : il recharge lui-même l'invitation.
        return $request->expectsJson() ? response()->json(['redirect' => $back]) : redirect()->to($back);
    }

    /** L'invité réécoute sa propre bénédiction. */
    public function show(Guest $guest): BinaryFileResponse
    {
        abort_unless($guest->wedding->is_active, 404);
        $blessing = $guest->voiceBlessing;
        abort_unless($blessing, 404);

        return self::stream($blessing);
    }

    /**
     * Fichier audio, avec la lecture par morceaux (« Range ») dont Safari
     * a besoin pour lire un son.
     */
    public static function stream(VoiceBlessing $blessing): BinaryFileResponse
    {
        $file = Storage::disk(VoiceBlessing::DISK)->path($blessing->path);
        abort_unless(is_file($file), 404);

        return response()->file($file, [
            'Content-Type' => $blessing->mime_type,
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
