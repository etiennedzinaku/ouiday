{{--
    Page invité : /i/{token}

    Une seule page qui défile, où chaque élément entre en scène : ornements
    qui se dessinent, arche dorée, poussière d'or, frise du programme qui se
    trace au défilement, pétales à la confirmation.
    Gabarit unique pour tous les mariages ; le thème fournit couleurs,
    polices et ornements (invitation/themes/{theme}/...).

    Contraintes : Android d'entrée de gamme, 3G. CSS et JS en ligne, aucun
    framework, aucune image. Sans JavaScript, tout reste lisible et utilisable.
--}}
@php
    use App\Enums\RsvpStatus;
    use App\Support\PhoneNumber;

    $couple = $wedding->couple_names;
    $date = $wedding->wedding_date;
    $dateLong = ucfirst($date->translatedFormat('l j F Y'));
    $hasAnswered = $guest->rsvp_status !== RsvpStatus::EnAttente;
    $isComing = $guest->rsvp_status === RsvpStatus::Confirme;

    // Valeurs du formulaire : saisie précédente en cas d'erreur, sinon réponse enregistrée.
    $currentStatus = old('rsvp_status', $hasAnswered ? $guest->rsvp_status->value : null);
    $currentCompanions = (int) old('companions_count', $guest->companions_count);
    $currentMessage = old('message_to_couple', $guest->message_to_couple);

    $companionsText = fn (int $n) => $n === 0 ? '' : ' avec '.$n.' accompagnant'.($n > 1 ? 's' : '');
    $accounts = $wedding->mobileMoneyAccounts();
    $initials = str_replace(' ', '', $wedding->initials);

    $past = $countdownTarget->isPast();
    $diff = now()->diff($countdownTarget);
@endphp
<!DOCTYPE html>
<html lang="fr" translate="no">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @include('partials.favicons')
    <title>{{ $couple }} · Invitation pour {{ $guest->display_name }}</title>

    {{-- Lien personnel : jamais indexé, jamais transmis aux sites externes (Google Maps...). --}}
    <meta name="robots" content="noindex, nofollow">
    {{-- Empêche la traduction automatique de déformer les textes des mariés. --}}
    <meta name="google" content="notranslate">
    <meta name="referrer" content="no-referrer">
    <meta name="theme-color" content="{{ $palette['browser'] ?? $theme->browserColor() }}">
    <meta name="description" content="{{ $couple }} vous invitent à célébrer leur mariage le {{ $dateLong }}.">

    {{-- Aperçu du lien partagé sur WhatsApp. --}}
    <meta property="og:type" content="website">
    <meta property="og:locale" content="fr_FR">
    <meta property="og:site_name" content="OuiDay">
    <meta property="og:title" content="{{ $couple }} vous invitent à leur mariage">
    <meta property="og:description" content="{{ $dateLong }} · Invitation personnelle pour {{ $guest->display_name }}.">
    <meta property="og:url" content="{{ url()->current() }}">
    @php
        // Image générée (prénoms, date, couleurs du thème, sur la photo s'il y en a une) ;
        // à défaut, la photo de couverture brute.
        $ogImage = ($ogImage ?? null) ?: ($wedding->cover_photo_url ? url($wedding->cover_photo_url) : null);
    @endphp
    @if ($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
        @if (str_starts_with($ogImage, 'https://'))
            <meta property="og:image:secure_url" content="{{ $ogImage }}">
        @endif
        <meta property="og:image:type" content="image/jpeg">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:alt" content="Invitation au mariage de {{ $couple }}, {{ $dateLong }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:image" content="{{ $ogImage }}">
    @endif
    <meta name="twitter:title" content="{{ $couple }} vous invitent à leur mariage">
    <meta name="twitter:description" content="{{ $dateLong }} · Invitation personnelle pour {{ $guest->display_name }}.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="{{ $theme->fontsUrl() }}">

    {{-- Signale au CSS que JavaScript est actif (sinon : pas d'enveloppe ni d'animation d'entrée). --}}
    <script>document.documentElement.classList.add('js')</script>

    <style>
        @include($theme->view('style'))
        {{-- Couleurs personnalisées du mariage (hexadécimaux validés), par-dessus le thème. --}}
        {!! $palette['css'] !!}
        @include('invitation.partials.style')
        @include('invitation.partials.layouts')
    </style>
</head>
@php
    // Style de déroulement : défilement (par défaut), stories ou livret.
    $layout = $wedding->layout ?? \App\Enums\InvitationLayout::Defile;
    $isDefile = $layout === \App\Enums\InvitationLayout::Defile;

    // Pages des styles « stories » et « livret » : les mêmes sections, sans les vides.
    $pages = array_keys(array_filter([
        'hero' => true,
        'welcome' => true,
        'countdown' => true,
        'program' => $events->isNotEmpty(),
        'story' => filled($wedding->love_story),
        'practical' => $wedding->hasPracticalInfo(),
        'rsvp' => true,
        'ticket' => (bool) $ticketQr,
        'guestbook' => $guestbook->isNotEmpty(),
        'gifts' => count($accounts) > 0,
        'footer' => true,
    ]));
@endphp
<body class="layout-{{ $layout->value }} {{ $justAnswered ? '' : 'is-locked' }}" data-layout="{{ $layout->value }}">
    @if ($preview ?? false)
        {{-- Aperçu admin : bandeau visible, réponses désactivées. --}}
        <div style="position:fixed;top:0;left:0;right:0;z-index:70;padding:8px 12px;background:#1C1714;color:#F0D27E;font:600 12px/1.4 system-ui,sans-serif;text-align:center;letter-spacing:.06em">APERÇU · les réponses sont désactivées</div>
    @endif

    {{-- Poussière d'or flottante (canvas léger, désactivé si « réduire les animations »). --}}
    <canvas class="dust" data-dust aria-hidden="true"></canvas>
    <div class="scroll-progress" data-scroll-progress aria-hidden="true"></div>

    {{-- Enveloppe d'ouverture (le livret a sa propre couverture à volets). --}}
    @unless ($justAnswered || $layout === \App\Enums\InvitationLayout::Livret)
        @include('invitation.sections.envelope')
    @endunless

    @if ($isDefile)
        {{-- ================= Style « défilement » : une page qui défile ================= --}}
        <div class="band"></div>
        <main>
            @include('invitation.sections.hero')
            <div class="wrap">
                @include('invitation.sections.welcome')
                @include('invitation.sections.countdown')
                @include('invitation.sections.program')
                @include('invitation.sections.story')
                @include('invitation.sections.practical')
                @include('invitation.sections.rsvp')
                @include('invitation.sections.ticket')
            </div>
            @include('invitation.sections.guestbook')
            @include('invitation.sections.gifts')
            @include('invitation.sections.footer')
        </main>
        <div class="band"></div>
    @elseif ($layout === \App\Enums\InvitationLayout::Stories)
        {{-- ================= Style « stories » : plein écran, page après page ================= --}}
        <main class="stories" data-stories @if ($justAnswered) data-start="rsvp" @endif>
            <div class="stories-bar" aria-hidden="true">
                @foreach ($pages as $page)
                    <span><i></i></span>
                @endforeach
            </div>
            @foreach ($pages as $page)
                <div class="slide slide--{{ $page }}" data-slide="{{ $page }}" aria-label="Page {{ $loop->iteration }} sur {{ count($pages) }}">
                    <div class="slide-inner">
                        @include('invitation.sections.'.$page)
                    </div>
                </div>
            @endforeach
            <p class="stories-hint" data-stories-hint>Touchez pour continuer <span aria-hidden="true">›</span></p>
        </main>
    @else
        {{-- ================= Style « livret » : volets qui s'ouvrent, pages qui se tournent ================= --}}
        <main class="book" data-book @if ($justAnswered) data-start="rsvp" @endif>
            <div class="book-stage" data-book-stage>
                @foreach ($pages as $page)
                    <div class="leaf leaf--{{ $page }}" data-leaf="{{ $page }}" style="--i: {{ $loop->index }}">
                        <div class="leaf-front">
                            <div class="page-inner">
                                @include('invitation.sections.'.$page)
                            </div>
                            <span class="page-number">{{ $loop->iteration }}</span>
                        </div>
                        <div class="leaf-back" aria-hidden="true">
                            <span class="script">{{ $initials }}</span>
                        </div>
                    </div>
                @endforeach

                @unless ($justAnswered)
                    {{-- Couverture : deux volets fermés par un sceau, qui s'ouvrent au toucher. --}}
                    <div class="book-cover" data-book-cover>
                        <div class="volet volet--left">@include($theme->view('corner'), ['class' => 'corner--tl'])@include($theme->view('corner'), ['class' => 'corner--bl'])</div>
                        <div class="volet volet--right">@include($theme->view('corner'), ['class' => 'corner--tr'])@include($theme->view('corner'), ['class' => 'corner--br'])</div>
                        <button type="button" class="cover-content" data-book-open aria-label="Ouvrir l'invitation">
                            <span class="eyebrow">Invitation au mariage de</span>
                            <span class="cover-names script">{{ $couple }}</span>
                            <span class="cover-seal">{{ $initials }}</span>
                            <span class="cover-for script">Pour {{ $guest->display_name }}</span>
                            <span class="cover-hint">Touchez pour ouvrir</span>
                        </button>
                    </div>
                @endunless
            </div>

            <nav class="book-nav" aria-label="Pages du livret">
                <button type="button" data-book-prev aria-label="Page précédente">‹</button>
                <span data-book-count>1 / {{ count($pages) }}</span>
                <button type="button" data-book-next aria-label="Page suivante">›</button>
            </nav>
        </main>
    @endif

    {{-- ================= Boutons flottants ================= --}}
    @if ($wedding->music_url)
        {{-- Musique : démarre à l'ouverture de l'enveloppe (geste de l'invité), jamais toute seule. --}}
        <audio data-music src="{{ $wedding->music_url }}" preload="none" loop></audio>
        <button type="button" class="fab-music" data-music-toggle aria-pressed="false" aria-label="Activer la musique">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2.5"/><path d="M12 3a9 9 0 0 1 9 9"/></svg>
        </button>
    @endif
    @if ($rsvpOpen && ! $justAnswered)
        <a class="fab-reply" href="#reponse" data-fab-reply>{{ $hasAnswered ? 'Ma réponse' : 'Répondre' }}</a>
    @endif

    <script>
        @include('invitation.partials.script')
    </script>
</body>
</html>
