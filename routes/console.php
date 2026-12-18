<?php

use App\Enums\NotifyMode;
use App\Models\Guest;
use App\Models\SurpriseCardMedia;
use App\Models\Wedding;
use App\Notifications\DailyDigest;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schedule;

/*
| Récapitulatif du soir pour les mariés qui ont choisi « un e-mail par jour ».
*/
Artisan::command('ouiday:digest', function () {
    $since = now()->subDay();
    $sent = 0;

    Wedding::active()->where('notify_mode', NotifyMode::Daily)->with(['user', 'organizer'])->each(function (Wedding $wedding) use ($since, &$sent) {
        $responses = $wedding->guests()->where('responded_at', '>=', $since)->orderBy('display_name')->get();

        if ($responses->isEmpty()) {
            return;
        }

        Notification::send($wedding->managers(), new DailyDigest($wedding, $responses));
        $sent++;
    });

    $this->info("{$sent} récapitulatif(s) envoyé(s).");
})->purpose('Envoie aux mariés le récapitulatif des réponses du jour');

Schedule::command('ouiday:digest')->dailyAt('19:00');

// Corbeille des invités : suppression définitive après 30 jours.
// Cartes surprises : photos et vocaux supprimés 6 mois après l'ouverture.
Schedule::command('model:prune', ['--model' => [Guest::class, SurpriseCardMedia::class]])->daily();
