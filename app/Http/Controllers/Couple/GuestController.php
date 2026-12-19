<?php

namespace App\Http\Controllers\Couple;

use App\Enums\GuestSide;
use App\Http\Requests\GuestRequest;
use App\Models\Guest;
use App\Support\PhoneNumber;
use App\Support\WhatsAppMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Gestion des invités : liste, ajout, modification, suppression (corbeille),
 * nouveau lien et envoi de l'invitation, de la relance ou du merci sur WhatsApp.
 */
class GuestController extends CoupleController
{
    public function index(Request $request): View
    {
        $wedding = $this->wedding($request);
        $filter = array_key_exists($request->query('filtre'), Guest::FILTERS) ? $request->query('filtre') : null;
        $search = trim((string) $request->query('q'));
        $side = $this->side($request, $wedding);

        // L'invité d'essai reste visible pour l'équipe (admin, organisateur), jamais pour le couple.
        $guests = $wedding->guests()
            ->when($request->user()->isCouple(), fn ($query) => $query->real())
            ->with('events:id,title')
            ->side($side)
            ->filter($filter)
            ->search($search)
            ->orderBy('display_name')
            ->paginate(25)
            ->withQueryString();

        // Compteurs de chaque filtre (dans l'onglet choisi), pour les pastilles.
        $counts = collect(Guest::FILTERS)->map(fn ($label, $key) => $wedding->guests()->real()->side($side)->filter($key)->count());

        return view('couple.guests.index', [
            'wedding' => $wedding,
            'guests' => $guests,
            'filter' => $filter,
            'search' => $search,
            'side' => $side,
            'sideCounts' => $this->sideCounts($wedding),
            'counts' => $counts,
            'total' => $wedding->guests()->real()->side($side)->count(),
            'trashed' => $wedding->guests()->onlyTrashed()->count(),
            'stats' => $wedding->stats(),
            'templates' => collect(WhatsAppMessage::KINDS)->mapWithKeys(fn ($kind) => [$kind => WhatsAppMessage::template($wedding, $kind)]),
            'isOver' => $wedding->isOver(),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $wedding = $this->wedding($request);

        return view('couple.guests.form', [
            'wedding' => $wedding,
            'guest' => new Guest(['max_companions' => 0]),
            // Par défaut, un nouvel invité est convié à tous les événements.
            'selectedEvents' => $wedding->events->pluck('id')->all(),
        ]);
    }

    public function store(GuestRequest $request): RedirectResponse
    {
        $wedding = $this->wedding($request);

        $guest = $wedding->guests()->create($request->safe()->except('events'));
        $guest->events()->sync($request->validated('events', []));

        return redirect()->route('couple.guests.index')
            ->with('status', "{$guest->display_name} a été ajouté(e) à votre liste.");
    }

    public function edit(Request $request, Guest $guest): View
    {
        $wedding = $this->wedding($request);
        $this->guestOf($wedding, $guest);

        return view('couple.guests.form', [
            'wedding' => $wedding,
            'guest' => $guest->load('events'),
            'selectedEvents' => $guest->events->pluck('id')->all(),
        ]);
    }

    public function update(GuestRequest $request, Guest $guest): RedirectResponse
    {
        $wedding = $this->wedding($request);
        $this->guestOf($wedding, $guest);

        $guest->update($request->safe()->except('events'));

        // Les réponses déjà données aux événements conservés restent acquises.
        $guest->events()->sync($request->validated('events', []));

        // Si le maximum baisse, les accompagnants déjà confirmés suivent.
        if ($guest->companions_count > $guest->max_companions) {
            $guest->forceFill([
                'companions_count' => $guest->max_companions,
                'companion_names' => $guest->companion_names ? array_slice($guest->companion_names, 0, $guest->max_companions) : null,
            ])->save();
        }

        return redirect()->route('couple.guests.index')
            ->with('status', "Les informations de {$guest->display_name} ont été mises à jour.");
    }

    /** Suppression réversible : l'invité part dans la corbeille pendant 30 jours. */
    public function destroy(Request $request, Guest $guest): RedirectResponse
    {
        $wedding = $this->wedding($request);
        $this->guestOf($wedding, $guest);

        $name = $guest->display_name;
        $guest->delete();

        return redirect()->route('couple.guests.index')
            ->with('status', "{$name} a été placé(e) dans la corbeille.")
            ->with('undo', $guest->id);
    }

    /**
     * Nouveau lien pour un invité (lien transféré ou perdu) : l'ancien lien
     * et l'ancien QR code ne fonctionnent plus.
     */
    public function regenerate(Request $request, Guest $guest): RedirectResponse
    {
        $wedding = $this->wedding($request);
        $this->guestOf($wedding, $guest);

        $guest->regenerateLink($request->boolean('reset_answer'));

        return redirect()->route('couple.guests.edit', $guest)
            ->with('status', "Nouveau lien créé pour {$guest->display_name}. L'ancien lien et l'ancien QR code ne fonctionnent plus : envoyez-lui le nouveau.");
    }

    /**
     * Ouvre WhatsApp avec le message prêt à envoyer, et note la date d'envoi
     * (le couple voit qui n'a pas encore reçu son invitation).
     */
    public function whatsapp(Request $request, Guest $guest): RedirectResponse
    {
        $wedding = $this->wedding($request);
        $this->guestOf($wedding, $guest);
        $kind = $this->kind($request);

        $guest->forceFill([WhatsAppMessage::sentColumn($kind) => now()])->saveQuietly();

        return redirect()->away(WhatsAppMessage::url($guest, $wedding, $kind));
    }

    /**
     * Note l'envoi d'un message ouvert dans WhatsApp depuis la page
     * (choix de l'application, envoi en série), sans quitter la page.
     */
    public function markSent(Request $request, Guest $guest): JsonResponse
    {
        $wedding = $this->wedding($request);
        $this->guestOf($wedding, $guest);
        $column = WhatsAppMessage::sentColumn($this->kind($request));

        $guest->forceFill([$column => now()])->saveQuietly();

        return response()->json(['sent_at' => $guest->{$column}->toIso8601String()]);
    }

    /**
     * Numéro ajouté directement depuis la liste (liste importée sans les
     * numéros) : sans ouvrir la fiche de l'invité, et sans réimporter.
     */
    public function updatePhone(Request $request, Guest $guest): JsonResponse
    {
        $wedding = $this->wedding($request);
        $this->guestOf($wedding, $guest);

        // Les mariés complètent un numéro manquant ; remplacer un numéro reste réservé à l'équipe.
        abort_if($guest->phone && $request->user()->cannot('manageGuests', $wedding), 403);

        $request->validate([
            'phone' => ['required', 'string', 'max:25', 'regex:/^[0-9+\s().-]{8,25}$/'],
        ], [
            'phone.required' => 'Indiquez le numéro.',
            'phone.regex' => 'Numéro invalide (ex : 90 12 34 56 ou +228 90 12 34 56).',
        ]);

        $phone = PhoneNumber::normalize($request->input('phone'));

        if ($wedding->guests()->where('phone', $phone)->whereKeyNot($guest->id)->exists()) {
            throw ValidationException::withMessages(['phone' => 'Ce numéro est déjà celui d\'un autre invité.']);
        }

        $guest->forceFill(['phone' => $phone])->save();

        return response()->json(['phone' => PhoneNumber::format($phone)]);
    }

    /**
     * Range un invité du côté du marié ou de la mariée (side), et/ou chez une
     * autre personne de ce mariage (host) ; vide : on l'en retire.
     */
    public function assignSide(Request $request, Guest $guest): JsonResponse|RedirectResponse
    {
        $wedding = $this->wedding($request);
        $this->guestOf($wedding, $guest);

        $data = $request->validate([
            'side' => ['sometimes', 'nullable', Rule::enum(GuestSide::class)],
            'host' => ['sometimes', 'nullable', 'integer', Rule::exists('hosts', 'id')->where('wedding_id', $wedding->id)],
        ]);

        if ($request->has('side')) {
            $guest->side = $data['side'] ?? null;
        }
        if ($request->has('host')) {
            $guest->host_id = $data['host'] ?? null;
        }
        $guest->saveQuietly();

        return $request->expectsJson()
            ? response()->json(['side' => $guest->side?->value, 'host' => $guest->host_id, 'counts' => $this->sideCounts($wedding)])
            : back();
    }

    /** Modèles des messages WhatsApp (invitation, relance, merci), personnalisables par le couple. */
    public function updateTemplate(Request $request): RedirectResponse
    {
        $wedding = $this->wedding($request);
        $kind = $this->kind($request);

        $data = $request->validate([
            'whatsapp_template' => ['nullable', 'string', 'max:1000'],
        ], [], ['whatsapp_template' => 'message']);

        $template = trim(str_replace("\r\n", "\n", (string) ($data['whatsapp_template'] ?? '')));
        $wedding->update([
            // Revenir au texte par défaut si le couple vide le champ ou ne le modifie pas.
            WhatsAppMessage::column($kind) => $template === '' || $template === WhatsAppMessage::defaultTemplate($kind) ? null : $template,
        ]);

        return back()->with('status', 'Votre message WhatsApp a été enregistré.')->with('template_kind', $kind);
    }

    /** Type de message demandé (invitation par défaut). */
    private function kind(Request $request): string
    {
        $request->validate(['type' => ['nullable', Rule::in(WhatsAppMessage::KINDS)]]);

        return $request->input('type', WhatsAppMessage::INVITATION);
    }
}
