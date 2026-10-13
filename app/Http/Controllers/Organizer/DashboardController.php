<?php

namespace App\Http\Controllers\Organizer;

use App\Enums\RsvpStatus;
use App\Http\Controllers\Controller;
use App\Models\Wedding;
use App\Support\CurrentWedding;
use App\Support\WeddingSetup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Espace organisateur (wedding planner) : tous ses mariages au même endroit.
 * Il choisit un mariage pour travailler dessus dans l'espace de gestion
 * (invités, envoi, plan de tables, jour J...).
 */
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $weddings = $request->user()->organizedWeddings()
            ->with('user')
            ->withCount([
                'guests',
                'guests as confirmed_count' => fn ($q) => $q->where('rsvp_status', RsvpStatus::Confirme),
                'guests as pending_count' => fn ($q) => $q->where('rsvp_status', RsvpStatus::EnAttente),
            ])
            ->orderBy('wedding_date')
            ->get();

        return view('organizer.dashboard', [
            'upcoming' => $weddings->filter(fn (Wedding $w) => ! $w->wedding_date->endOfDay()->isPast()),
            'past' => $weddings->filter(fn (Wedding $w) => $w->wedding_date->endOfDay()->isPast()),
            'currentId' => CurrentWedding::for($request)?->id,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Wedding::class);

        $data = $request->validate(WeddingSetup::rules(), [], WeddingSetup::attributeNames());
        $wedding = WeddingSetup::create($data, ['organizer_id' => $request->user()->id]);

        CurrentWedding::select($request, $wedding);

        return redirect()->route('weddings.edit', $wedding)
            ->with('status', "Le mariage de {$wedding->couple_names} est créé. Complétez maintenant sa fiche.");
    }

    /** Travailler sur ce mariage dans l'espace de gestion. */
    public function select(Request $request, Wedding $wedding): RedirectResponse
    {
        $this->authorize('manageGuests', $wedding);

        CurrentWedding::select($request, $wedding);

        return redirect()->route('couple.dashboard');
    }
}
