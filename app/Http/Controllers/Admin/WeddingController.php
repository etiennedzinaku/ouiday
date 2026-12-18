<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Wedding;
use App\Support\CurrentWedding;
use App\Support\WeddingReception;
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

    /**
     * Réception (ou autre événement) envoyée à part : même couple, même
     * style, carte simple avec billet QR, liste et accueil séparés.
     */
    public function reception(Request $request, Wedding $wedding): RedirectResponse
    {
        $this->authorize('administer', $wedding);

        $valid = $request->validate(['label' => ['nullable', 'string', 'max:40']]);
        $reception = WeddingReception::createFrom($wedding, ($valid['label'] ?? '') ?: 'Réception');

        return redirect()->route('weddings.edit', $reception)
            ->with('status', "« {$reception->label} » créée pour {$reception->couple_names}. Indiquez l'heure et le lieu dans « Programme », puis importez sa liste d'invités.");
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
