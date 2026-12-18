<?php

use App\Enums\NotifyMode;
use App\Models\Guest;
use App\Models\Wedding;
use App\Notifications\DailyDigest;
use App\Support\WeddingReception;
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

/*
| Réception envoyée à part : crée un second événement pour le même couple
| (mêmes thème et compte, liste, billets et accueil séparés).
*/
Artisan::command('ouiday:reception {wedding : Numéro du mariage} {--label=Réception : Nom court affiché au couple}', function (string $wedding) {
    $source = Wedding::findOrFail($wedding);
    $reception = WeddingReception::createFrom($source, (string) $this->option('label'));

    $this->info("Réception créée (n° {$reception->id}) pour {$reception->couple_names}.");
    $this->line("Accueil : {$reception->checkin_url}");
    $this->line("Code PIN de l'accueil : {$reception->checkin_pin}");
    $this->warn("À compléter avant l'envoi : l'heure et le lieu de la réception, puis importer la liste des invités.");
})->purpose('Crée la réception à part d\'un mariage (liste, billets et accueil séparés)');

// Corbeille des invités : suppression définitive après 30 jours.
Schedule::command('model:prune', ['--model' => [Guest::class]])->daily();
