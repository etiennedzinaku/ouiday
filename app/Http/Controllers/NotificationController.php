<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Notifications de l'espace (cloche du menu) : réponses des invités,
 * participations à la cagnotte, liens transférés.
 */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()->notifications()->paginate(30);
        $unreadIds = $request->user()->unreadNotifications()->pluck('id')->all();

        // Ouvrir la page vaut lecture (les nouvelles restent mises en avant cette fois-ci).
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return view('notifications', compact('notifications', 'unreadIds'));
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
