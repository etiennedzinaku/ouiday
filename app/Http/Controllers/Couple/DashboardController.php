<?php

namespace App\Http\Controllers\Couple;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tableau de bord du couple.
 * (Version provisoire : la gestion des invités arrive en phase 4.)
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $wedding = $request->user()->wedding;

        // Compte couple créé mais mariage pas encore rattaché par l'admin.
        if (! $wedding) {
            return view('couple.no-wedding');
        }

        $this->authorize('view', $wedding);

        $events = $wedding->events()->withCount('guests')->get();

        // Compte à rebours jusqu'au premier événement (ou à la date du mariage).
        $firstMoment = $events->first()?->starts_at ?? $wedding->wedding_date;
        $daysLeft = (int) now()->startOfDay()->diffInDays($firstMoment->copy()->startOfDay(), false);

        $latestMessages = $wedding->guests()
            ->whereNotNull('message_to_couple')
            ->latest('responded_at')
            ->limit(3)
            ->get();

        return view('couple.dashboard', [
            'wedding' => $wedding,
            'events' => $events,
            'stats' => $wedding->stats(),
            'daysLeft' => $daysLeft,
            'latestMessages' => $latestMessages,
            'checkin' => $wedding->checkinStats(),
        ]);
    }
}
