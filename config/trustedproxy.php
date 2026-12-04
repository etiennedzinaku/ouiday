<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Proxys de confiance
    |--------------------------------------------------------------------------
    |
    | Derrière un proxy HTTPS (tunnel Cloudflare, CDN de l'hébergeur...), on
    | lit l'adresse IP et le protocole d'origine transmis par le proxy.
    |
    | - TRUSTED_PROXIES renseigné : seulement ces adresses (ou * pour toutes) ;
    | - sinon, en production : aucun proxy n'est cru, pour que personne ne
    |   puisse se faire passer pour une autre adresse IP et contourner les
    |   limites de tentatives ;
    | - sinon, en local : tous (tunnel de partage).
    |
    | Lu par le middleware TrustProxies à chaque requête : la valeur reste
    | juste quand la configuration est mise en cache (php artisan optimize).
    |
    */

    'proxies' => env('TRUSTED_PROXIES') ?: (env('APP_ENV', 'production') === 'production' ? null : '*'),

];
