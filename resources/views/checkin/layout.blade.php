{{-- Gabarit des écrans Accueil (jour J) : sombre, contrasté, utilisable d'une main. --}}
<!DOCTYPE html>
<html lang="fr">
    <head>
        @include('partials.brand-head', ['title' => 'Accueil · '.$wedding->couple_names])
        <meta name="robots" content="noindex, nofollow">
        @stack('head')
    </head>
    <body class="min-h-screen bg-ink-900 font-sans text-ivory-50 antialiased">
        <div class="pattern-lattice min-h-screen">
            @yield('content')
        </div>
    </body>
</html>
