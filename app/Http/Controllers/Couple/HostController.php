<?php

namespace App\Http\Controllers\Couple;

use App\Models\Host;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Autres personnes qui invitent, en plus des mariés (la sœur du marié, les
 * parents...) : l'équipe les ajoute, chacune a ensuite son onglet et sa
 * pastille sur chaque invité.
 */
class HostController extends CoupleController
{
    public function store(Request $request): RedirectResponse
    {
        $wedding = $this->wedding($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
        ], [], ['name' => 'nom']);

        $host = $wedding->hosts()->create(['name' => trim($data['name'])]);

        return redirect()->route('couple.guests.index', ['cote' => $host->id])
            ->with('status', "« {$host->name} » ajouté. Touchez son nom sur un invité pour le lui attribuer.");
    }

    /** Retire la personne : ses invités restent dans la liste, simplement plus rattachés à elle. */
    public function destroy(Request $request, Host $host): RedirectResponse
    {
        $wedding = $this->wedding($request);
        abort_unless($host->wedding_id === $wedding->id, 404);

        $host->delete();

        return redirect()->route('couple.guests.index')->with('status', "« {$host->name} » retiré. Ses invités sont toujours dans la liste.");
    }
}
