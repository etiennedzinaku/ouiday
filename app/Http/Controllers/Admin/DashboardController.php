<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RsvpStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\View\View;

/**
 * Accueil de l'espace admin : liste des mariages et leurs chiffres.
 * (Version provisoire : la gestion complète arrive en phase 5.)
 */
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        // Compteurs calculés en SQL pour tous les mariages d'un coup.
        $weddings = Wedding::with(['user', 'organizer'])
            ->withCount([
                'events',
                'guests',
                'guests as confirmed_count' => fn ($q) => $q->where('rsvp_status', RsvpStatus::Confirme),
                'guests as declined_count' => fn ($q) => $q->where('rsvp_status', RsvpStatus::Decline),
                'guests as opened_count' => fn ($q) => $q->whereNotNull('invitation_opened_at'),
            ])
            ->orderBy('wedding_date')
            ->get();

        $totals = [
            'active' => $weddings->where('is_active', true)->count(),
            'upcoming' => $weddings->filter(fn ($w) => $w->wedding_date->isFuture())->count(),
            'guests' => $weddings->sum('guests_count'),
            'answered' => $weddings->sum('confirmed_count') + $weddings->sum('declined_count'),
            'paid' => $weddings->filter(fn (Wedding $w) => $w->isPaid())->count(),
            'trial' => $weddings->reject(fn (Wedding $w) => $w->isPaid())->count(),
            // Encaissements réels (paiements Mobile Money et manuels), hors simulations.
            'revenue' => (int) Payment::where('status', Payment::PAID)->where('provider', '!=', 'simulation')->sum('amount'),
            'organizers' => User::where('role', UserRole::Organisateur)->count(),
        ];

        return view('admin.dashboard', compact('weddings', 'totals'));
    }
}
