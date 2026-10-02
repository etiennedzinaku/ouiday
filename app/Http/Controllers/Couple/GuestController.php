<?php

namespace App\Http\Controllers\Couple;

use App\Http\Requests\GuestRequest;
use App\Models\Guest;
use App\Support\WhatsAppMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Gestion des invités par le couple : liste, ajout, modification,
 * suppression et envoi de l'invitation sur WhatsApp.
 */
class GuestController extends CoupleController
{
    public function index(Request $request): View
    {
        $wedding = $this->wedding($request);
        $filter = array_key_exists($request->query('filtre'), Guest::FILTERS) ? $request->query('filtre') : null;
        $search = trim((string) $request->query('q'));

        $guests = $wedding->guests()
            ->with('events:id,title')
            ->filter($filter)
            ->search($search)
            ->orderBy('display_name')
            ->paginate(25)
            ->withQueryString();

        // Compteurs de chaque filtre, pour les pastilles.
        $counts = collect(Guest::FILTERS)->map(fn ($label, $key) => $wedding->guests()->filter($key)->count());

        return view('couple.guests.index', [
            'wedding' => $wedding,
            'guests' => $guests,
            'filter' => $filter,
            'search' => $search,
            'counts' => $counts,
            'total' => $wedding->guests()->count(),
            'stats' => $wedding->stats(),
            'template' => WhatsAppMessage::template($wedding),
        ]);
    }

    public function create(Request $request): View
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
            'guest' => $guest,
            'selectedEvents' => $guest->events()->pluck('events.id')->all(),
        ]);
    }

    public function update(GuestRequest $request, Guest $guest): RedirectResponse
    {
        $wedding = $this->wedding($request);
        $this->guestOf($wedding, $guest);

        $guest->update($request->safe()->except('events'));
        $guest->events()->sync($request->validated('events', []));

        // Si le maximum baisse, les accompagnants déjà confirmés suivent.
        if ($guest->companions_count > $guest->max_companions) {
            $guest->forceFill(['companions_count' => $guest->max_companions])->save();
        }

        return redirect()->route('couple.guests.index')
            ->with('status', "Les informations de {$guest->display_name} ont été mises à jour.");
    }

    public function destroy(Request $request, Guest $guest): RedirectResponse
    {
        $wedding = $this->wedding($request);
        $this->guestOf($wedding, $guest);

        $name = $guest->display_name;
        $guest->delete();

        return redirect()->route('couple.guests.index')->with('status', "{$name} a été retiré(e) de votre liste.");
    }

    /**
     * Ouvre WhatsApp avec le message prêt à envoyer, et note la date d'envoi
     * (le couple voit qui n'a pas encore reçu son invitation).
     */
    public function whatsapp(Request $request, Guest $guest): RedirectResponse
    {
        $wedding = $this->wedding($request);
        $this->guestOf($wedding, $guest);

        $guest->forceFill(['invitation_sent_at' => now()])->saveQuietly();

        return redirect()->away(WhatsAppMessage::url($guest, $wedding));
    }

    /**
     * Note l'envoi d'une invitation ouverte dans WhatsApp depuis la page
     * (choix de l'application, envoi en série), sans quitter la page.
     */
    public function markSent(Request $request, Guest $guest): JsonResponse
    {
        $wedding = $this->wedding($request);
        $this->guestOf($wedding, $guest);

        $guest->forceFill(['invitation_sent_at' => now()])->saveQuietly();

        return response()->json(['sent_at' => $guest->invitation_sent_at->toIso8601String()]);
    }

    /** Modèle du message WhatsApp, personnalisable par le couple. */
    public function updateTemplate(Request $request): RedirectResponse
    {
        $wedding = $this->wedding($request);

        $data = $request->validate([
            'whatsapp_template' => ['nullable', 'string', 'max:1000'],
        ], [], ['whatsapp_template' => 'message']);

        $template = trim((string) ($data['whatsapp_template'] ?? ''));
        $wedding->update([
            // Revenir au texte par défaut si le couple vide le champ ou ne le modifie pas.
            'whatsapp_template' => $template === '' || $template === WhatsAppMessage::defaultTemplate() ? null : $template,
        ]);

        return back()->with('status', 'Votre message WhatsApp a été enregistré.');
    }
}
