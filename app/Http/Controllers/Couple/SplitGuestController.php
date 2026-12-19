<?php

namespace App\Http\Controllers\Couple;

use App\Models\Guest;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Scinder une invitation de plusieurs places (une famille) en plusieurs
 * invitations : chacune a son nom, ses places, son numéro et son QR code.
 * La première garde le lien déjà envoyé ; les autres reprennent la table,
 * les moments du programme, le côté et la personne qui invite.
 */
class SplitGuestController extends CoupleController
{
    public function create(Request $request, Guest $guest): View|RedirectResponse
    {
        $wedding = $this->wedding($request);
        $this->guestOf($wedding, $guest);

        if ($reason = $this->cannotSplit($guest)) {
            return redirect()->route('couple.guests.index')->with('status', $reason);
        }

        return view('couple.guests.split', ['wedding' => $wedding, 'guest' => $guest]);
    }

    public function store(Request $request, Guest $guest): RedirectResponse
    {
        $wedding = $this->wedding($request);
        $this->guestOf($wedding, $guest);

        if ($reason = $this->cannotSplit($guest)) {
            return redirect()->route('couple.guests.index')->with('status', $reason);
        }

        $data = $request->validate([
            'parts' => ['required', 'array', 'min:2', 'max:'.$guest->seats()],
            'parts.*.name' => ['required', 'string', 'max:150'],
            'parts.*.seats' => ['required', 'integer', 'min:1', 'max:21'],
            'parts.*.phone' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\s().-]{8,25}$/'],
        ], [
            'parts.min' => 'Il faut au moins deux invitations.',
            'parts.*.name.required' => 'Chaque invitation doit avoir un nom.',
            'parts.*.phone.regex' => 'Numéro invalide (ex : 90 12 34 56).',
        ]);

        $parts = collect($data['parts'])->values()->map(fn (array $part) => [
            'name' => trim($part['name']),
            'seats' => (int) $part['seats'],
            'phone' => PhoneNumber::normalize($part['phone'] ?? null),
        ]);

        if ($parts->sum('seats') !== $guest->seats()) {
            throw ValidationException::withMessages(['parts' => "Répartissez exactement {$guest->seats()} places ({$parts->sum('seats')} pour l'instant)."]);
        }

        $phones = $parts->pluck('phone')->filter();
        if ($phones->duplicates()->isNotEmpty()
            || $wedding->guests()->whereKeyNot($guest->id)->whereIn('phone', $phones->all())->exists()) {
            throw ValidationException::withMessages(['parts' => 'Un de ces numéros est déjà celui d\'un autre invité.']);
        }

        $eventIds = $guest->events()->pluck('events.id')->all();

        DB::transaction(function () use ($guest, $parts, $wedding, $eventIds) {
            $first = $parts->first();
            $max = $first['seats'] - 1;
            $guest->forceFill([
                'full_name' => $first['name'],
                'display_name' => $first['name'],
                'max_companions' => $max,
                'companions_count' => min((int) $guest->companions_count, $max),
                'companion_names' => $guest->companion_names ? array_slice($guest->companion_names, 0, $max) : null,
                'phone' => $first['phone'] ?? $guest->phone,
            ])->save();

            foreach ($parts->slice(1) as $part) {
                $copy = $wedding->guests()->create([
                    'full_name' => $part['name'],
                    'display_name' => $part['name'],
                    'phone' => $part['phone'],
                    'max_companions' => $part['seats'] - 1,
                    'table_name' => $guest->table_name,
                    'locale' => $guest->locale,
                ]);
                $copy->forceFill(['side' => $guest->side, 'host_id' => $guest->host_id])->save();
                $copy->events()->sync($eventIds);
            }
        });

        return redirect()->route('couple.guests.index')
            ->with('status', "Invitation scindée en {$parts->count()} invitations : ".$parts->pluck('name')->implode(', ').'.');
    }

    /** Raison qui empêche de scinder, ou null. */
    private function cannotSplit(Guest $guest): ?string
    {
        if ($guest->seats() < 2) {
            return "{$guest->display_name} n'a qu'une place : rien à scinder.";
        }
        if ($guest->arrivedPeople() > 0) {
            return "{$guest->display_name} est déjà arrivé(e) à l'entrée : l'invitation ne peut plus être scindée.";
        }

        return null;
    }
}
