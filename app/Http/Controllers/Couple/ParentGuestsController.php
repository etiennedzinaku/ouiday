<?php

namespace App\Http\Controllers\Couple;

use App\Models\Guest;
use App\Models\Wedding;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Réception envoyée à part : on choisit ses invités dans la liste du
 * mariage, avec leur numéro, au lieu de tout retaper. Chacun reçoit
 * ensuite la carte de la réception avec son propre billet QR.
 */
class ParentGuestsController extends CoupleController
{
    public function index(Request $request): View
    {
        $wedding = $this->receptionOf($request);
        [$phones, $names] = $this->alreadyInvited($wedding);

        $guests = $wedding->parent->guests()->real()->orderBy('display_name')->get()
            ->map(fn (Guest $guest) => [
                'id' => $guest->id,
                'name' => $guest->display_name,
                'full_name' => $guest->full_name,
                'phone' => $guest->phone ? PhoneNumber::format($guest->phone) : null,
                'seats' => $guest->seats(),
                'already' => ($guest->phone && $phones->has($guest->phone)) || $names->has(Str::lower(trim($guest->full_name))),
            ]);

        return view('couple.guests.from-parent', [
            'wedding' => $wedding,
            'parent' => $wedding->parent,
            'guests' => $guests,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $wedding = $this->receptionOf($request);

        $valid = $request->validate([
            'guests' => ['required', 'array', 'min:1'],
            'guests.*' => ['integer'],
            'seats' => ['array'],
            'seats.*' => ['nullable', 'integer', 'min:1', 'max:21'],
        ], ['guests.required' => 'Cochez au moins un invité.']);

        [$phones, $names] = $this->alreadyInvited($wedding);
        $hosts = $wedding->hosts()->pluck('id', 'name');
        $eventIds = $wedding->events()->pluck('id')->all();
        $created = 0;

        $chosen = $wedding->parent->guests()->real()->with('host')->whereIn('id', $valid['guests'])->get();

        foreach ($chosen as $source) {
            if (($source->phone && $phones->has($source->phone)) || $names->has(Str::lower(trim($source->full_name)))) {
                continue;
            }

            $seats = (int) ($valid['seats'][$source->id] ?? $source->seats());
            $guest = $wedding->guests()->create([
                'full_name' => $source->full_name,
                'display_name' => $source->display_name,
                'phone' => $source->phone,
                'max_companions' => max(0, min(20, $seats - 1)),
                'locale' => $source->locale,
            ]);
            // Même côté et même personne qui invite que dans le mariage (Nancy...).
            $guest->forceFill([
                'side' => $source->side,
                'host_id' => $source->host ? $hosts->get($source->host->name) : null,
            ])->save();
            $guest->events()->sync($eventIds);

            $created++;
        }

        return redirect()->route('couple.guests.index')
            ->with('status', $created
                ? "{$created} invité(s) ajouté(s) depuis la liste du mariage, avec leur numéro."
                : 'Ces invités étaient déjà dans la liste.');
    }

    /** La réception en cours, rattachée à un mariage. */
    private function receptionOf(Request $request): Wedding
    {
        $wedding = $this->wedding($request);
        abort_unless($wedding->parent !== null, 404);

        return $wedding;
    }

    /**
     * Invités déjà présents (par numéro, ou par nom), pour ne pas créer de doublon.
     *
     * @return array{0: Collection, 1: Collection}
     */
    private function alreadyInvited(Wedding $wedding): array
    {
        return [
            $wedding->guests()->whereNotNull('phone')->pluck('phone')->flip(),
            $wedding->guests()->pluck('full_name')->map(fn ($name) => Str::lower(trim($name)))->flip(),
        ];
    }
}
