<?php

namespace App\Http\Controllers\Couple;

use App\Support\CurrentWedding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tableau de bord du mariage : chiffres clés, réponses par événement,
 * accueil du jour J, derniers mots des invités.
 */
class DashboardController extends CoupleController
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $wedding = CurrentWedding::for($request);

        // Organisateur : choisir d'abord un mariage dans sa liste.
        if (! $wedding && $request->user()->isOrganizer()) {
            return redirect()->route('organizer.dashboard');
        }

        // Admin : choisir d'abord un mariage dans la liste.
        if (! $wedding && $request->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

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
            ->real()
            ->whereNotNull('message_to_couple')
            ->latest('responded_at')
            ->limit(3)
            ->get();

        return view('couple.dashboard', [
            'wedding' => $wedding,
            'events' => $events,
            'eventStats' => $wedding->eventStats(),
            'stats' => $wedding->stats(),
            'daysLeft' => $daysLeft,
            'latestMessages' => $latestMessages,
            'checkin' => $wedding->checkinStats(),
            'sharedAlerts' => $wedding->guests()->real()->whereNotNull('shared_alert_at')->count(),
            'photosCount' => $wedding->photos()->count(),
            'blessingsCount' => $wedding->voiceBlessings()->count(),
            'quizCount' => $wedding->quizQuestions()->count(),
            'isOver' => $wedding->isOver(),
        ]);
    }
}
