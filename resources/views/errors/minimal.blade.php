{{--
    Gabarit des pages d'erreur (403, 404, 419, 429, 500, 503).
    Volontairement autonome (CSS en ligne, sans Vite) : il doit s'afficher
    vite, même sur une connexion 3G, et même si les assets sont indisponibles.
--}}
<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>@yield('title') · OuiDay</title>
        @include('partials.favicons')
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=cormorant-garamond:500i|manrope:400,600&display=swap" rel="stylesheet" />
        <style>
            *{box-sizing:border-box;margin:0}
            body{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;
                background:#FDFBF7;color:#2A221D;font-family:Manrope,system-ui,sans-serif;text-align:center}
            .box{max-width:420px}
            svg{height:44px;color:#B98E3E}
            .code{margin-top:28px;font-size:.7rem;font-weight:600;letter-spacing:.25em;text-transform:uppercase;color:#9A7330}
            h1{margin-top:10px;font-family:"Cormorant Garamond",Georgia,serif;font-style:italic;font-weight:500;font-size:2.75rem;line-height:1.1;color:#1C1714}
            p{margin-top:14px;line-height:1.6;color:#6B5E54}
            a{display:inline-block;margin-top:32px;padding:12px 26px;border-radius:999px;background:#1C1714;color:#FDFBF7;
                font-weight:600;font-size:.9rem;text-decoration:none}
        </style>
    </head>
    <body>
        <main class="box">
            <svg viewBox="0 0 48 40" fill="none" aria-hidden="true">
                <circle cx="18" cy="24" r="11" stroke="currentColor" stroke-width="2.2"/>
                <circle cx="30" cy="24" r="11" stroke="currentColor" stroke-width="2.2"/>
                <path d="M24 3.5 27 7 24 10.5 21 7Z" fill="currentColor"/>
            </svg>
            <div class="code">Erreur @yield('code')</div>
            <h1>@yield('title')</h1>
            <p>@yield('message')</p>
            <a href="{{ url('/') }}">Retour à l'accueil</a>
        </main>
    </body>
</html>
