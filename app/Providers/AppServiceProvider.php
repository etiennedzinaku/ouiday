<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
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
         | Code PIN de la page Accueil :
         | - 5 essais par minute et par appareil ;
         | - 20 par minute pour le mariage, toutes adresses confondues : même
         |   en changeant d'adresse IP, deviner un PIN à 6 chiffres prendrait
         |   des semaines. Le lien est déjà une clé secrète de 24 caractères :
         |   seul quelqu'un qui le connaît pourrait gêner l'accueil.
         */
        RateLimiter::for('checkin-pin', function (Request $request) {
            $wedding = $request->route()?->originalParameter('wedding');

            return [
                Limit::perMinute(5)->by('checkin-pin:'.$wedding.'|'.$request->ip()),
                Limit::perMinute(20)->by('checkin-pin-all:'.$wedding),
            ];
        });

        /*
         | Jeu des mariés : chaque téléphone interroge le serveur toutes les
         | quelques secondes. Limite par invitation (ou par écran), jamais par
         | adresse IP : toute la salle peut partager le même Wi-Fi.
         */
        RateLimiter::for('quiz', function (Request $request) {
            $key = $request->route()?->originalParameter('guest') ?? $request->route()?->originalParameter('wedding');

            return Limit::perMinute(90)->by('quiz:'.$key);
        });

        /*
         | Cartes surprises : un compteur par action et par carte (jeton du
         | lien), jamais un compteur commun à toutes les pages. Remplir sa
         | carte (une réponse par écran, des photos) ne doit pas empêcher de
         | payer juste après. Par adresse IP seulement sans jeton, et large :
         | au Togo, beaucoup de téléphones partagent la même adresse.
         */
        $surpriseLimits = [
            'builder' => 120,
            'upload' => 30,
            'media-delete' => 60,
            'payment' => 10,
            'promo-code' => 20,
            'status' => 60,
            'card-event' => 30,
        ];
        foreach ($surpriseLimits as $name => $perMinute) {
            RateLimiter::for("surprise-{$name}", function (Request $request) use ($name, $perMinute) {
                $card = $request->route()?->originalParameter('card');

                return Limit::perMinute($perMinute)->by("surprise-{$name}:".($card ?? $request->ip()));
            });
        }

        RateLimiter::for('surprise-create', fn (Request $request) => Limit::perMinute(30)->by('surprise-create:'.$request->ip()));
        RateLimiter::for('surprise-recover', fn (Request $request) => Limit::perMinute(10)->by('surprise-recover:'.$request->ip()));
    }
}
