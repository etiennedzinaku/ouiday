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
    }
}
