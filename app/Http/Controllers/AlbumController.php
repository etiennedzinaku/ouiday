<?php

namespace App\Http\Controllers;

use App\Models\Guest;
use App\Models\Wedding;
use App\Support\AlbumPhoto;
use App\Support\PublicLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;

/**
 * Album photo partagé du mariage.
 *
 * - /album/{clé} : ouvert avec le QR code posé sur les tables, sans compte ;
 *   chacun dépose ses photos et voit celles des autres.
 * - depuis son invitation, l'invité dépose aussi ses photos (son nom est connu).
 */
class AlbumController extends Controller
{
    /** Photos par envoi (un téléphone en sélectionne souvent plusieurs). */
    private const MAX_FILES = 10;

    public function show(Request $request, Wedding $wedding): Response
    {
        abort_unless($wedding->is_active && $wedding->album_enabled, 404);
        PublicLocale::apply($request, $wedding->locale ?? 'fr');

        $html = view('album.show', [
            'wedding' => $wedding,
            'photos' => $wedding->photos()->visible()->with('guest:id,display_name')->paginate(48),
            'theme' => $wedding->theme,
        ])->render();

        return response($html)->header('Cache-Control', 'private, no-cache');
    }

    public function store(Request $request, Wedding $wedding): RedirectResponse
    {
        abort_unless($wedding->is_active && $wedding->album_enabled, 404);
        PublicLocale::apply($request, $wedding->locale ?? 'fr');

        $request->validate($this->rules() + ['uploader_name' => ['nullable', 'string', 'max:100']], $this->messages());

        $count = $this->storeFiles($request, $wedding, null, $request->input('uploader_name'));

        return redirect()->route('album.show', $wedding->album_key)
            ->with('status', trans_choice('{1} Merci ! Votre photo est dans l\'album.|[2,*] Merci ! Vos :count photos sont dans l\'album.', $count, ['count' => $count]));
    }

    public function storeFromInvitation(Request $request, Guest $guest): RedirectResponse
    {
        $wedding = $guest->wedding;
        abort_unless($wedding->is_active && $wedding->album_enabled, 404);
        PublicLocale::apply($request, $guest->preferredLocale());

        $request->validate($this->rules(), $this->messages());

        $count = $this->storeFiles($request, $wedding, $guest);

        return redirect()->to(route('invitation.show', $guest->token).'#album')
            ->with('album_saved', $count);
    }

    private function storeFiles(Request $request, Wedding $wedding, ?Guest $guest, ?string $name = null): int
    {
        $count = 0;

        foreach ($request->file('photos', []) as $file) {
            try {
                AlbumPhoto::store($file, $wedding, $guest, $name);
                $count++;
            } catch (RuntimeException) {
                // Image illisible (format exotique) : ignorée, les autres passent.
            }
        }

        return $count;
    }

    /** @return array<string, array<int, mixed>> */
    private function rules(): array
    {
        return [
            'photos' => ['required', 'array', 'min:1', 'max:'.self::MAX_FILES],
            'photos.*' => AlbumPhoto::RULES,
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'photos.required' => __('Choisissez au moins une photo.'),
            'photos.max' => __(':max photos au maximum par envoi.'),
            'photos.*.image' => __('Seules les photos sont acceptées.'),
            'photos.*.mimes' => __('Seules les photos sont acceptées.'),
            'photos.*.max' => __('Une photo ne doit pas dépasser 15 Mo.'),
        ];
    }
}
