{{--
    Carte surprise : page plein écran pilotée par le moteur JS
    (resources/js/surprise/card). Aucun framework, pour les petits Android
    et le navigateur intégré de WhatsApp.
--}}
@php
    $name = $card->recipient_name ?: 'toi';
    $title = $payload['preview'] ? 'Aperçu de ta carte' : 'Une surprise pour '.$name;
@endphp
<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, user-scalable=no">
        <meta name="theme-color" content="#070B1E">
        <meta name="robots" content="noindex, nofollow">
        <meta property="og:title" content="{{ $title }}">
        <meta property="og:description" content="Ouvre-la quand tu es prêt(e). Le son, c'est mieux.">
        @include('partials.favicons')
        <title>{{ $title }}</title>
        @include('partials.fonts', ['set' => 'brand'])
        <style>body{margin:0;background:#070B1E;color:#FDFBF7;font-family:Manrope,sans-serif}.card-fallback{padding:40vh 24px 0;text-align:center}</style>
        @vite(['resources/js/surprise/card.js'])
    </head>
    <body class="card-body">
        <script type="application/json" id="card-data">@json($payload)</script>
        <noscript><p class="card-fallback">Active JavaScript ou ouvre ce lien dans Chrome pour découvrir ta surprise.</p></noscript>
        <script nomodule>document.body.insertAdjacentHTML('beforeend', '<p class="card-fallback">Ouvre ce lien dans Chrome pour découvrir ta surprise.</p>');</script>
    </body>
</html>
