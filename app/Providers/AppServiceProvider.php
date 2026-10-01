<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        /*
         | Limite les envois du formulaire de réponse :
         | - 5 par minute pour une même invitation (double-clics, robots) ;
         | - 30 par minute pour une même adresse IP (plusieurs invités
         |   d'une famille peuvent répondre depuis le même Wi-Fi).
         */
        RateLimiter::for('rsvp', function (Request $request) {
            return [
                // Le limiteur passe avant la résolution du modèle : on utilise le jeton brut de l'URL.
                Limit::perMinute(5)->by('rsvp-token:'.$request->route()?->originalParameter('guest')),
                Limit::perMinute(30)->by('rsvp-ip:'.$request->ip()),
            ];
        });

        /*
         | Code PIN de la page Accueil : 5 essais par minute et par appareil.
         | Le lien lui-même est déjà une clé secrète de 24 caractères ; pas de
         | limite globale, pour qu'un tiers ne puisse pas bloquer l'accueil le jour J.
         */
        RateLimiter::for('checkin-pin', function (Request $request) {
            return Limit::perMinute(5)->by('checkin-pin:'.$request->route()?->originalParameter('wedding').'|'.$request->ip());
        });
    }
}
