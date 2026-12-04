<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Wedding;
use App\Support\CurrentWedding;
use App\Support\WeddingSetup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Création des mariages et mise hors ligne, par l'admin. La fiche d'un
 * mariage (textes, thème, programme...) est partagée : voir Wedding\WeddingController.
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

        $data = $request->validate(WeddingSetup::rules(), [], WeddingSetup::attributeNames());

        $wedding = WeddingSetup::create($data);

        return redirect()->route('weddings.edit', $wedding)
            ->with('status', "Le mariage de {$wedding->couple_names} est créé. Complétez maintenant sa fiche.");
    }

    /** Activer / désactiver rapidement depuis la liste. */
    /** L'admin gère les invités du mariage (import, ajout, envoi) dans l'espace du couple. */
    public function manage(Request $request, Wedding $wedding): RedirectResponse
    {
        $this->authorize('manageGuests', $wedding);

        CurrentWedding::select($request, $wedding);

        return redirect()->route('couple.guests.index');
    }

    public function toggle(Wedding $wedding): RedirectResponse
    {
        $this->authorize('administer', $wedding);

        $wedding->update(['is_active' => ! $wedding->is_active]);

        return back()->with('status', $wedding->is_active
            ? "L'invitation de {$wedding->couple_names} est de nouveau en ligne."
            : "L'invitation de {$wedding->couple_names} est désactivée : les liens ne fonctionnent plus.");
    }
}
