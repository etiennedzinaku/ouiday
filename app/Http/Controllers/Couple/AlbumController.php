<?php

namespace App\Http\Controllers\Couple;

use App\Models\Wedding;
use App\Models\WeddingPhoto;
use App\Support\TicketQr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

/**
 * Album photo partagé, côté mariés : voir toutes les photos des invités,
 * en masquer une, tout télécharger, imprimer le QR code des tables.
 */
class AlbumController extends CoupleController
{
    public function index(Request $request): View
    {
        $wedding = $this->wedding($request);

        return view('couple.album', [
            'wedding' => $wedding,
            'photos' => $wedding->photos()->with('guest:id,display_name')->paginate(60),
            'total' => $wedding->photos()->count(),
        ]);
    }

    /** Masquer une photo (ou l'afficher de nouveau) dans l'album des invités. */
    public function toggle(Request $request, WeddingPhoto $photo): RedirectResponse
    {
        $wedding = $this->wedding($request);
        $this->photoOf($wedding, $photo);

        $photo->update(['is_hidden' => ! $photo->is_hidden]);

        return back()->with('status', $photo->is_hidden ? 'Photo masquée aux invités.' : 'Photo de nouveau visible.');
    }

    public function destroy(Request $request, WeddingPhoto $photo): RedirectResponse
    {
        $wedding = $this->wedding($request);
        $this->photoOf($wedding, $photo);

        $photo->delete();

        return back()->with('status', 'Photo supprimée.');
    }

    /** Toutes les photos dans un fichier ZIP, en souvenir. */
    public function download(Request $request): BinaryFileResponse|RedirectResponse
    {
        $wedding = $this->wedding($request);
        $photos = $wedding->photos()->with('guest:id,display_name')->get();

        if ($photos->isEmpty()) {
            return back()->with('status', 'L\'album est encore vide.');
        }

        $zipPath = tempnam(sys_get_temp_dir(), 'album');
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::OVERWRITE);

        foreach ($photos->values() as $i => $photo) {
            $file = Storage::disk('public')->path($photo->path);
            if (is_file($file)) {
                $author = Str::slug($photo->author_name ?? 'invite') ?: 'invite';
                $zip->addFile($file, sprintf('%03d-%s.jpg', $i + 1, $author));
            }
        }
        $zip->close();

        return response()->download($zipPath, 'album-'.Str::slug($wedding->couple_names).'.zip')->deleteFileAfterSend();
    }

    /** Affichette à imprimer avec le QR code de l'album, à poser sur les tables. */
    public function qrCode(Request $request): View
    {
        $wedding = $this->wedding($request);

        return view('couple.album-qr', [
            'wedding' => $wedding,
            'qr' => TicketQr::svgFor($wedding->album_url),
        ]);
    }

    private function photoOf(Wedding $wedding, WeddingPhoto $photo): void
    {
        abort_unless($photo->wedding_id === $wedding->id, 404);
    }
}
