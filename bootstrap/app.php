<?php

use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Restriction par rôle : ->middleware('role:admin')
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);

        // Derrière un proxy HTTPS (tunnel Cloudflare, hébergeur...) : on lit
        // l'adresse et le protocole d'origine pour générer des liens corrects.
        // En production, seuls les proxys listés dans TRUSTED_PROXIES sont crus
        // (sinon n'importe qui pourrait se faire passer pour une autre adresse
        // IP et contourner les limites de tentatives) ; en local, tous.
        $trusted = env('TRUSTED_PROXIES');
        $middleware->trustProxies(at: match (true) {
            filled($trusted) => $trusted === '*' ? '*' : array_map('trim', explode(',', $trusted)),
            env('APP_ENV') === 'production' => [],
            default => '*',
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
