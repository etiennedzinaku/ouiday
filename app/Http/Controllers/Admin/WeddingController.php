<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InvitationLayout;
use App\Enums\WeddingTheme;
use App\Http\Controllers\Controller;
use App\Models\Wedding;
use App\Support\CoverImage;
use App\Support\PhoneNumber;
use App\Support\ThemePalette;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

/**
 * Gestion des mariages par l'admin. La fiche d'un mariage est découpée en
 * sections enregistrées séparément (informations, apparence, contenus,
 * médias, accès) : une erreur dans l'une ne bloque pas les autres.
 */
class WeddingController extends Controller
{
    public function create(): View
    {
        $this->authorize('create', Wedding::class);

        return view('admin.weddings.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Wedding::class);

        $data = $request->validate([
            'groom_name' => ['required', 'string', 'max:100'],
            'bride_name' => ['required', 'string', 'max:100'],
            'groom_family' => ['nullable', 'string', 'max:100'],
            'bride_family' => ['nullable', 'string', 'max:100'],
            'wedding_date' => ['required', 'date', 'after_or_equal:today'],
            'theme' => ['required', Rule::enum(WeddingTheme::class)],
        ], [], $this->attributeNames());

        $wedding = Wedding::create($data + [
            // Réponses attendues jusqu'à deux semaines avant, par défaut.
            'rsvp_deadline' => now()->parse($data['wedding_date'])->subWeeks(2)->endOfDay(),
            'is_active' => true,
        ]);

        return redirect()->route('admin.weddings.edit', $wedding)
            ->with('status', "Le mariage de {$wedding->couple_names} est créé. Complétez maintenant sa fiche.");
    }

    public function edit(Wedding $wedding): View
    {
        $this->authorize('update', $wedding);

        return view('admin.weddings.edit', [
            'wedding' => $wedding->load(['user', 'events' => fn ($q) => $q->withCount('guests')]),
            'stats' => $wedding->stats(),
            'checkin' => $wedding->checkinStats(),
        ]);
    }

    /** Informations principales : prénoms, familles, dates. */
    public function updateInfo(Request $request, Wedding $wedding): RedirectResponse
    {
        $this->authorize('update', $wedding);

        $data = $request->validate([
            'groom_name' => ['required', 'string', 'max:100'],
            'bride_name' => ['required', 'string', 'max:100'],
            'groom_family' => ['nullable', 'string', 'max:100'],
            'bride_family' => ['nullable', 'string', 'max:100'],
            'wedding_date' => ['required', 'date'],
            'rsvp_deadline' => ['nullable', 'date', 'before_or_equal:wedding_date'],
        ], [], $this->attributeNames());

        if (filled($data['rsvp_deadline'] ?? null)) {
            $data['rsvp_deadline'] = now()->parse($data['rsvp_deadline'])->endOfDay();
        }

        $wedding->update($data);

        return $this->saved($wedding, 'informations');
    }

    /** Apparence : thème et couleurs personnalisées. */
    public function updateDesign(Request $request, Wedding $wedding): RedirectResponse
    {
        $this->authorize('update', $wedding);

        $data = $request->validate([
            'theme' => ['required', Rule::enum(WeddingTheme::class)],
            'layout' => ['required', Rule::enum(InvitationLayout::class)],
            'accent' => ['nullable', 'regex:/^#?[0-9a-fA-F]{6}$/'],
            'background' => ['nullable', 'regex:/^#?[0-9a-fA-F]{6}$/'],
        ], [
            'accent.regex' => 'La couleur principale doit être un code du type #B08D4A.',
            'background.regex' => 'La couleur de fond doit être un code du type #0B2E24.',
        ]);

        $colors = array_filter([
            'accent' => $request->boolean('use_accent') ? ThemePalette::hex($data['accent'] ?? null) : null,
            'background' => $request->boolean('use_background') ? ThemePalette::hex($data['background'] ?? null) : null,
        ]);

        $wedding->update(['theme' => $data['theme'], 'layout' => $data['layout'], 'custom_colors' => $colors ?: null]);

        return $this->saved($wedding, 'apparence');
    }

    /** Textes et sections facultatives de l'invitation. */
    public function updateContent(Request $request, Wedding $wedding): RedirectResponse
    {
        $this->authorize('update', $wedding);

        $data = $request->validate([
            'welcome_message' => ['nullable', 'string', 'max:1000'],
            'love_story' => ['nullable', 'string', 'max:4000'],
            'practical_info' => ['nullable', 'string', 'max:2000'],
            'protocol_name' => ['nullable', 'string', 'max:100'],
            'protocol_phone' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\s().-]{8,25}$/'],
            'gift_message' => ['nullable', 'string', 'max:1000'],
            'mobile_money' => ['array', 'max:3'],
            'mobile_money.*.operator' => ['nullable', 'string', 'max:40'],
            'mobile_money.*.number' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\s().-]{8,25}$/'],
            'mobile_money.*.name' => ['nullable', 'string', 'max:80'],
        ], [
            'protocol_phone.regex' => 'Le numéro du protocole n\'est pas valide.',
            'mobile_money.*.number.regex' => 'Un numéro Mobile Money n\'est pas valide.',
        ], $this->attributeNames());

        // Numéros Mobile Money normalisés ; les lignes vides sont ignorées.
        $data['mobile_money'] = collect($data['mobile_money'] ?? [])
            ->filter(fn ($a) => filled($a['number'] ?? null))
            ->map(fn ($a) => [
                'operator' => $a['operator'] ?: 'Mobile Money',
                'number' => PhoneNumber::normalize($a['number']),
                'name' => $a['name'] ?? null,
            ])
            ->values()
            ->all() ?: null;
        $data['guestbook_enabled'] = $request->boolean('guestbook_enabled');

        $wedding->update($data);

        return $this->saved($wedding, 'contenus');
    }

    /** Photo de couverture (aperçu WhatsApp) et musique. */
    public function updateMedia(Request $request, Wedding $wedding): RedirectResponse
    {
        $this->authorize('update', $wedding);

        $request->validate([
            'cover_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'music_file' => ['nullable', 'file', 'mimes:mp3,m4a,aac,ogg', 'max:8192'],
        ], [
            'cover_photo.image' => 'La photo doit être une image (JPG, PNG ou WebP).',
            'cover_photo.max' => 'La photo ne doit pas dépasser 8 Mo.',
            'music_file.mimes' => 'La musique doit être un fichier MP3, M4A, AAC ou OGG.',
            'music_file.max' => 'La musique ne doit pas dépasser 8 Mo.',
        ]);

        $updates = [];

        if ($request->hasFile('cover_photo')) {
            try {
                $updates['cover_photo'] = CoverImage::store($request->file('cover_photo'), $wedding);
            } catch (RuntimeException) {
                return back()->withErrors(['cover_photo' => 'Cette image n\'a pas pu être lue. Essayez une autre photo.'])->withFragment('medias');
            }
        } elseif ($request->boolean('remove_cover') && $wedding->cover_photo) {
            Storage::disk('public')->delete($wedding->cover_photo);
            $updates['cover_photo'] = null;
        }

        if ($request->hasFile('music_file')) {
            $file = $request->file('music_file');
            $updates['music_file'] = $file->storeAs("weddings/{$wedding->id}", 'musique-'.Str::random(8).'.'.$file->guessExtension(), 'public');
            if ($wedding->music_file) {
                Storage::disk('public')->delete($wedding->music_file);
            }
        } elseif ($request->boolean('remove_music') && $wedding->music_file) {
            Storage::disk('public')->delete($wedding->music_file);
            $updates['music_file'] = null;
        }

        $wedding->update($updates);

        return $this->saved($wedding, 'medias');
    }

    /** Accès : activation de l'invitation et code PIN de l'accueil. */
    public function updateAccess(Request $request, Wedding $wedding): RedirectResponse
    {
        $this->authorize('update', $wedding);

        $data = $request->validate([
            'checkin_pin' => ['required', 'digits:6'],
        ], ['checkin_pin.digits' => 'Le code PIN doit comporter exactement 6 chiffres.']);

        $wedding->update(['checkin_pin' => $data['checkin_pin'], 'is_active' => $request->boolean('is_active')]);

        return $this->saved($wedding, 'acces');
    }

    /** Activer / désactiver rapidement depuis la liste. */
    public function toggle(Wedding $wedding): RedirectResponse
    {
        $this->authorize('update', $wedding);

        $wedding->update(['is_active' => ! $wedding->is_active]);

        return back()->with('status', $wedding->is_active
            ? "L'invitation de {$wedding->couple_names} est de nouveau en ligne."
            : "L'invitation de {$wedding->couple_names} est désactivée : les liens ne fonctionnent plus.");
    }

    private function saved(Wedding $wedding, string $section): RedirectResponse
    {
        return redirect()->to(route('admin.weddings.edit', $wedding).'#'.$section)
            ->with('status', 'Modifications enregistrées.')
            ->with('section', $section);
    }

    private function attributeNames(): array
    {
        return [
            'groom_name' => 'prénom du marié',
            'bride_name' => 'prénom de la mariée',
            'groom_family' => 'famille du marié',
            'bride_family' => 'famille de la mariée',
            'wedding_date' => 'date du mariage',
            'rsvp_deadline' => 'date limite de réponse',
            'theme' => 'thème',
            'welcome_message' => 'message de bienvenue',
            'love_story' => 'histoire du couple',
            'practical_info' => 'infos pratiques',
            'protocol_phone' => 'téléphone du protocole',
        ];
    }
}
