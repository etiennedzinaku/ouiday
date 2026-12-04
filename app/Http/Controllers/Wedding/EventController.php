<?php

namespace App\Http\Controllers\Wedding;

use App\Enums\EventType;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Wedding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Programme d'un mariage (dot, mairie, église, réception...), géré par l'admin.
 */
class EventController extends Controller
{
    public function store(Request $request, Wedding $wedding): RedirectResponse
    {
        $this->authorize('update', $wedding);

        $event = $wedding->events()->create($this->validated($request));

        // Un nouvel événement est proposé à tous les invités déjà enregistrés.
        if ($request->boolean('invite_everyone')) {
            $event->guests()->sync($wedding->guests()->pluck('id'));
        }

        return $this->back($wedding, "« {$event->title} » a été ajouté au programme.");
    }

    public function update(Request $request, Wedding $wedding, Event $event): RedirectResponse
    {
        $this->authorize('update', $wedding);
        abort_unless($event->wedding_id === $wedding->id, 404);

        $event->update($this->validated($request));

        return $this->back($wedding, "« {$event->title} » a été mis à jour.");
    }

    public function destroy(Wedding $wedding, Event $event): RedirectResponse
    {
        $this->authorize('update', $wedding);
        abort_unless($event->wedding_id === $wedding->id, 404);

        $title = $event->title;
        $event->delete();

        return $this->back($wedding, "« {$title} » a été retiré du programme.");
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'type' => ['required', Rule::enum(EventType::class)],
            'title' => ['required', 'string', 'max:150'],
            'starts_at' => ['required', 'date'],
            'venue_name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'google_maps_url' => ['nullable', 'url:https', 'max:500'],
            'stream_url' => ['nullable', 'url:https', 'max:500'],
            'dress_code' => ['nullable', 'string', 'max:150'],
        ], [
            'google_maps_url.url' => 'Le lien Google Maps doit commencer par https://',
            'stream_url.url' => 'Le lien pour suivre en ligne doit commencer par https://',
        ], [
            'title' => 'titre', 'starts_at' => 'date et heure', 'venue_name' => 'lieu',
            'address' => 'adresse', 'dress_code' => 'tenue',
        ]);

        return $validated + ['stream_planned' => $request->boolean('stream_planned')];
    }

    private function back(Wedding $wedding, string $message): RedirectResponse
    {
        return redirect()->to(route('weddings.edit', $wedding).'#programme')
            ->with('status', $message)
            ->with('section', 'programme');
    }
}
