{{--
    Gabarit des pages de cartes surprises : ciel de nuit, polices de la
    marque et script propre aux cartes (séparé des invitations de mariage).
--}}
@props(['title' => null, 'description' => null, 'noindex' => false])
<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#070B1E">
        @if ($noindex)
            <meta name="robots" content="noindex, nofollow">
        @endif
        @if ($description)
            <meta name="description" content="{{ $description }}">
        @endif
        @include('partials.favicons')
        <title>{{ $title ? $title.' · ' : '' }}OuiDay</title>
        @include('partials.fonts', ['set' => 'brand'])
        {{ $head ?? '' }}
        @vite(['resources/css/app.css', 'resources/js/surprise/app.js'])
    </head>
    <body {{ $attributes->merge(['class' => 'sky relative min-h-screen font-sans text-ivory-50 antialiased']) }}>
        <div class="sky-stars fixed" aria-hidden="true"></div>
        <div class="sky-shooting" aria-hidden="true"></div>
        <div class="relative">
            {{ $slot }}
        </div>
    </body>
</html>
