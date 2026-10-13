<?php

namespace App\Http\Controllers;

use App\Models\Guest;
use App\Support\PublicLocale;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Page « billet » : ce que voit quelqu'un qui scanne un QR code d'entrée
 * avec un appareil photo ordinaire. Elle confirme seulement que le billet
 * existe, sans révéler l'invitation ni permettre de modifier la réponse.
 * L'enregistrement des arrivées se fait depuis la page Accueil.
 */
class TicketController extends Controller
{
    public function show(Request $request, string $code): View
    {
        $guest = Guest::with('wedding')
            ->where('checkin_code', Guest::normalizeCheckinCode($code))
            ->first();

        abort_unless($guest && $guest->wedding->is_active && $guest->hasTicket(), 404);
        PublicLocale::apply($request, $guest->preferredLocale());

        return view('ticket.show', ['guest' => $guest, 'wedding' => $guest->wedding]);
    }
}
