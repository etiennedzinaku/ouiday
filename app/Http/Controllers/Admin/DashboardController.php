<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RsvpStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Accueil de l'espace admin : liste des vrais mariages et leurs chiffres.
 * Les invitations de démonstration (vitrine des thèmes) sont rangées à
 * part (?demos=1) et ne comptent pas dans les chiffres.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $showDemos = $request->boolean('demos');

        $weddings = $this->weddingsQuery()->withoutShowcase()->get();

        $totals = [
            'active' => $weddings->where('is_active', true)->count(),
            'upcoming' => $weddings->filter(fn ($w) => $w->wedding_date->isFuture())->count(),
            'guests' => $weddings->sum('guests_count'),
            'answered' => $weddings->sum('confirmed_count') + $weddings->sum('declined_count'),
            'paid' => $weddings->filter(fn (Wedding $w) => $w->isPaid())->count(),
            'trial' => $weddings->reject(fn (Wedding $w) => $w->isPaid())->count(),
            // Encaissements enregistrés par l'admin (hors anciens paiements simulés).
            'revenue' => (int) Payment::where('status', Payment::PAID)->where('provider', '!=', 'simulation')->sum('amount'),
            'organizers' => User::where('role', UserRole::Organisateur)->count(),
        ];

        return view('admin.dashboard', [
            'weddings' => $showDemos ? $this->weddingsQuery()->showcase()->get() : $weddings,
            'totals' => $totals,
            'showDemos' => $showDemos,
            'demoCount' => Wedding::showcase()->count(),
        ]);
    }

    /** Mariages avec leurs compteurs, calculés en SQL pour tous d'un coup. */
    private function weddingsQuery(): Builder
    {
        return Wedding::with(['user', 'organizer'])
            ->withCount([
                'events',
                'guests',
                'guests as confirmed_count' => fn ($q) => $q->where('rsvp_status', RsvpStatus::Confirme),
                'guests as declined_count' => fn ($q) => $q->where('rsvp_status', RsvpStatus::Decline),
                'guests as opened_count' => fn ($q) => $q->whereNotNull('invitation_opened_at'),
            ])
            ->orderBy('wedding_date');
    }
}
