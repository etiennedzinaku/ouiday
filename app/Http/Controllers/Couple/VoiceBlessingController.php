<?php

namespace App\Http\Controllers\Couple;

use App\Http\Controllers\VoiceBlessingController as GuestVoiceBlessingController;
use App\Models\VoiceBlessing;
use App\Models\Wedding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

/**
 * Livre d'or sonore, côté mariés : écouter les bénédictions vocales des
 * invités, marquer les coups de cœur (à faire écouter pendant la soirée),
 * tout télécharger en souvenir. L'option s'active ou se désactive ici.
 */
class VoiceBlessingController extends CoupleController
{
    public function index(Request $request): View
    {
        $wedding = $this->wedding($request);

        return view('couple.blessings', [
            'wedding' => $wedding,
            'blessings' => $wedding->voiceBlessings()->whereDoesntHave('guest', fn ($guest) => $guest->where('is_test', true))->with('guest:id,display_name,table_name')->get(),
        ]);
    }

    /** Activer ou désactiver les bénédictions vocales sur l'invitation. */
    public function toggle(Request $request): RedirectResponse
    {
        $wedding = $this->wedding($request);
        $wedding->update(['voice_blessings_enabled' => $request->boolean('enabled')]);

        return back()->with('status', $wedding->voice_blessings_enabled
            ? 'Les bénédictions vocales sont activées : vos invités peuvent vous laisser un message depuis leur invitation.'
            : 'Les bénédictions vocales sont désactivées sur l\'invitation.');
    }

    public function play(Request $request, VoiceBlessing $blessing): BinaryFileResponse
    {
        $this->blessingOf($this->wedding($request), $blessing);

        return GuestVoiceBlessingController::stream($blessing);
    }

    /** Coup de cœur : à faire écouter pendant la soirée. */
    public function favorite(Request $request, VoiceBlessing $blessing): RedirectResponse
    {
        $this->blessingOf($this->wedding($request), $blessing);

        $blessing->update(['is_favorite' => ! $blessing->is_favorite]);

        return back();
    }

    public function destroy(Request $request, VoiceBlessing $blessing): RedirectResponse
    {
        $this->blessingOf($this->wedding($request), $blessing);

        $blessing->delete();

        return back()->with('status', 'Bénédiction supprimée.');
    }

    /** Toutes les bénédictions dans un fichier ZIP, en souvenir. */
    public function download(Request $request): BinaryFileResponse|RedirectResponse
    {
        $wedding = $this->wedding($request);
        $blessings = $wedding->voiceBlessings()->whereDoesntHave('guest', fn ($guest) => $guest->where('is_test', true))->with('guest:id,display_name')->get();

        if ($blessings->isEmpty()) {
            return back()->with('status', 'Aucune bénédiction pour le moment.');
        }

        $zipPath = tempnam(sys_get_temp_dir(), 'voix');
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::OVERWRITE);

        foreach ($blessings->values() as $i => $blessing) {
            $file = Storage::disk(VoiceBlessing::DISK)->path($blessing->path);
            if (is_file($file)) {
                $author = Str::slug($blessing->guest?->display_name ?? 'invite') ?: 'invite';
                $zip->addFile($file, sprintf('%03d-%s.%s', $i + 1, $author, pathinfo($blessing->path, PATHINFO_EXTENSION)));
            }
        }
        $zip->close();

        return response()->download($zipPath, 'benedictions-'.Str::slug($wedding->couple_names).'.zip')->deleteFileAfterSend();
    }

    private function blessingOf(Wedding $wedding, VoiceBlessing $blessing): void
    {
        abort_unless($blessing->wedding_id === $wedding->id, 404);
    }
}
