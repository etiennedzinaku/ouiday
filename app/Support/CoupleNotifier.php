<?php

namespace App\Support;

use App\Models\Wedding;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as Notifier;
use Throwable;

use function Illuminate\Support\defer;

/**
 * Prévient les mariés (et leur organisateur) d'un événement sur leur
 * invitation. L'envoi a lieu après la réponse au navigateur : un serveur
 * d'e-mails lent ou en panne ne ralentit jamais l'invité.
 */
class CoupleNotifier
{
    public static function send(Wedding $wedding, Notification $notification): void
    {
        $managers = $wedding->managers();

        if ($managers->isEmpty()) {
            return;
        }

        defer(function () use ($managers, $notification) {
            try {
                Notifier::send($managers, $notification);
            } catch (Throwable $e) {
                Log::warning('Notification aux mariés non envoyée : '.$e->getMessage());
            }
        });
    }
}
