{{--
    Page invité : /i/{token}

    Une seule page qui défile, où chaque élément entre en scène : ornements
    qui se dessinent, arche dorée, poussière d'or, frise du programme qui se
    trace au défilement, pétales à la confirmation.
    Le thème fournit couleurs, polices et ornements (invitation/themes/{theme}/...)
    et choisit un gabarit (invitation/structures/{gabarit}/...) : ouverture,
    annonce, forme des cartes, ambiance et effet de fête.

    Contraintes : Android d'entrée de gamme, 3G. CSS et JS en ligne, aucun
    framework, aucune image. Sans JavaScript, tout reste lisible et utilisable.
--}}
@php
    use App\Enums\RsvpStatus;
    use App\Support\PhoneNumber;

    $locale ??= app()->getLocale();
    $isEnglish = $locale === 'en';
    $isOver ??= false;
    $photos ??= collect();
    $seatingTable ??= null;

    $structure = $theme->structure();
    $hasHeroPhoto = $theme->usesPhotoHero() && $wedding->hero_photo_url;

    $couple = $wedding->couple_names;
    $date = $wedding->wedding_date;

    // Dates dans la langue de l'invité : « Samedi 19 décembre 2026 » / « Saturday, December 19, 2026 ».
    $longDate = fn ($d) => $isEnglish ? $d->translatedFormat('l, F j, Y') : ucfirst($d->translatedFormat('l j F Y'));
    $dayDate = fn ($d) => $isEnglish ? $d->translatedFormat('l, F j') : ucfirst($d->translatedFormat('l j F'));
    $shortDate = fn ($d) => $isEnglish ? $d->translatedFormat('F j, Y') : $d->translatedFormat('j F Y');
    $time = fn ($d) => $isEnglish ? $d->format('g:i A') : $d->format('H\hi');
    $dateLong = $longDate($date);
    // Date hégirienne en complément (« 12 chawwal 1448 AH »), si le couple l'a choisie.
    $hijriDate = $wedding->hijriDate($locale);

    $hasAnswered = $guest->rsvp_status !== RsvpStatus::EnAttente;
    $isComing = $guest->rsvp_status === RsvpStatus::Confirme;

    // Valeurs du formulaire : saisie précédente en cas d'erreur, sinon réponse enregistrée.
    $currentStatus = old('rsvp_status', $hasAnswered ? $guest->rsvp_status->value : null);
    $currentCompanions = (int) old('companions_count', $guest->companions_count);
    $currentMessage = old('message_to_couple', $guest->message_to_couple);
    $currentNames = old('companion_names', $guest->companion_names ?? []);
    // Événements cochés : réponse enregistrée, sinon tous (l'invité vient à tout par défaut).
    $currentEvents = old('events', $hasAnswered && $isComing
        ? $events->filter(fn ($e) => $e->pivot?->rsvp_status === RsvpStatus::Confirme->value)->pluck('id')->all()
        : $events->pluck('id')->all());

    $companionsText = fn (int $n) => $n === 0 ? '' : ' '.trans_choice('avec :count accompagnant|avec :count accompagnants', $n, ['count' => $n]);
    $initials = str_replace(' ', '', $wedding->initials);
    $greeting = $wedding->local_greeting ?: 'Woezɔ !';

    $past = $countdownTarget->isPast();
    $diff = now()->diff($countdownTarget);

    // Album ouvert aux dépôts à partir du jour du mariage.
    $albumOpen = $wedding->album_enabled && ($isOver || now()->greaterThanOrEqualTo($countdownTarget->copy()->startOfDay()));
    // Jeu des mariés : seulement le jour J, si le couple l'a activé et préparé.
    $quizOpen = ($quizReady ?? false) && ! $isOver && now()->greaterThanOrEqualTo($countdownTarget->copy()->startOfDay());
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" translate="no">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="only light">
    @include('partials.favicons')
    <title>{{ $couple }} · {{ __('Invitation pour :name', ['name' => $guest->display_name]) }}</title>

    {{-- Lien personnel : jamais indexé, jamais transmis aux sites externes (Google Maps...). --}}
    <meta name="robots" content="noindex, nofollow">
    {{-- Empêche la traduction automatique de déformer les textes des mariés. --}}
    <meta name="google" content="notranslate">
    <meta name="referrer" content="no-referrer">
    <meta name="theme-color" content="{{ $palette['browser'] ?? $theme->browserColor() }}">
    <meta name="description" content="{{ __(':couple vous invitent à célébrer leur mariage le :date.', ['couple' => $couple, 'date' => $dateLong]) }}">

    {{-- Aperçu du lien partagé sur WhatsApp. --}}
    <meta property="og:type" content="website">
    <meta property="og:locale" content="{{ $isEnglish ? 'en_US' : 'fr_FR' }}">
    <meta property="og:site_name" content="OuiDay">
    <meta property="og:title" content="{{ __(':couple vous invitent à leur mariage', ['couple' => $couple]) }}">
    <meta property="og:description" content="{{ $dateLong }} · {{ __('Invitation personnelle pour :name.', ['name' => $guest->display_name]) }}">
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
        <meta property="og:image:alt" content="{{ __('Invitation au mariage de :couple', ['couple' => $couple]) }}, {{ $dateLong }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:image" content="{{ $ogImage }}">
    @endif
    <meta name="twitter:title" content="{{ __(':couple vous invitent à leur mariage', ['couple' => $couple]) }}">
    <meta name="twitter:description" content="{{ $dateLong }} · {{ __('Invitation personnelle pour :name.', ['name' => $guest->display_name]) }}">

    {{-- Polices du thème, hébergées sur OuiDay (pas de serveur extérieur, plus rapide en 3G). --}}
    @include('partials.theme-fonts')

    {{-- Signale au CSS que JavaScript est actif (sinon : pas d'enveloppe ni d'animation d'entrée). --}}
    <script>document.documentElement.classList.add('js')</script>

    <style>
        @include($theme->view('style'))
        {{-- Couleurs personnalisées du mariage (hexadécimaux validés), par-dessus le thème. --}}
        {!! $palette['css'] !!}
        {{-- Thème Portrait : la photo du couple en plein écran d'accueil. --}}
        @if ($hasHeroPhoto)
            :root { --hero-photo: url("{{ $wedding->hero_photo_url }}"); }
        @endif
        @include('invitation.partials.style')
        @include('invitation.structures.'.$structure->value.'.style')
        @include('invitation.partials.layouts')
    </style>
</head>
@php
    // Style de déroulement : défilement (par défaut), stories ou livret.
    $layout = $wedding->layout ?? \App\Enums\InvitationLayout::Defile;
    $isDefile = $layout === \App\Enums\InvitationLayout::Defile;

    // Sections de l'invitation, dans l'ordre. Après le mariage, elle se transforme :
    // remerciements et album photo prennent la place du programme et de la réponse.
    $pages = array_keys(array_filter($isOver ? [
        'hero' => true,
        'thanks' => true,
        'album' => $wedding->album_enabled,
        'blessing' => $wedding->voice_blessings_enabled,
        'guestbook' => $guestbook->isNotEmpty(),
        'footer' => true,
    ] : [
        'hero' => true,
        'welcome' => true,
        'countdown' => true,
        'program' => $events->isNotEmpty(),
        'story' => filled($wedding->love_story),
        'practical' => $wedding->hasPracticalInfo(),
        'rsvp' => true,
        'ticket' => (bool) $ticketQr,
        'quiz' => $quizOpen,
        'album' => $albumOpen,
        'blessing' => $wedding->voice_blessings_enabled,
        'guestbook' => $guestbook->isNotEmpty(),
        'couplequiz' => ($quizQuestions ?? collect())->isNotEmpty(),
        'footer' => true,
    ]));

    // Retour sur la page après une action (réponse, photos) : pas d'enveloppe, on revient à la bonne section.
    $startPage = match (true) {
        $justAnswered => 'rsvp',
        (bool) session('album_saved') => 'album',
        (bool) session('blessing_saved') => 'blessing',
        session('quiz_saved') || $errors->has('answers.*') => 'couplequiz',
        default => null,
    };
    // Sections dans le grand bloc central du style « défilement ».
    $wrapped = ['welcome', 'countdown', 'program', 'story', 'practical', 'rsvp', 'ticket', 'thanks', 'quiz', 'album', 'blessing', 'couplequiz'];
@endphp
<body class="layout-{{ $layout->value }} s-{{ $structure->value }} {{ $hasHeroPhoto ? 'has-hero-photo' : '' }} {{ $startPage ? '' : 'is-locked' }}" data-layout="{{ $layout->value }}"
      data-effect="{{ $structure->effect() }}" data-effect-amount="{{ $structure->effectAmount() }}" data-opening="{{ $structure->openingDuration() }}">
    @if ($preview ?? false)
        {{-- Aperçu admin : bandeau visible, réponses désactivées. --}}
        <div style="position:fixed;top:0;left:0;right:0;z-index:70;padding:8px 12px;background:#1C1714;color:#F0D27E;font:600 12px/1.4 system-ui,sans-serif;text-align:center;letter-spacing:.06em">{{ __('APERÇU · les réponses sont désactivées') }}</div>
    @endif

    {{-- Langue : français / anglais (diaspora, invités anglophones). --}}
    <nav class="lang-switch" aria-label="{{ __('Langue') }}">
        <a href="?lang=fr" lang="fr" @if (! $isEnglish) aria-current="true" @endif>FR</a>
        <a href="?lang=en" lang="en" @if ($isEnglish) aria-current="true" @endif>EN</a>
    </nav>

    {{-- Ambiance du fond selon le gabarit : poussière d'or ou étoiles qui scintillent (canvas léger, coupé si « réduire les animations »). --}}
    @if ($structure->ambient() !== 'none')
        <canvas class="dust" data-dust="{{ $structure->ambient() }}" aria-hidden="true"></canvas>
    @endif
    <div class="scroll-progress" data-scroll-progress aria-hidden="true"></div>

    {{-- Enveloppe d'ouverture (le livret a sa propre couverture à volets). --}}
    @unless ($startPage || $layout === \App\Enums\InvitationLayout::Livret)
        @include('invitation.sections.envelope')
    @endunless

    @if ($isDefile)
        {{-- ================= Style « défilement » : une page qui défile ================= --}}
        <div class="band"></div>
        <main>
            @foreach ($pages as $page)
                @if (in_array($page, $wrapped, true) && ! in_array($pages[$loop->index - 1] ?? null, $wrapped, true))
                    <div class="wrap">
                @endif
                @include('invitation.sections.'.$page)
                @if (in_array($page, $wrapped, true) && ! in_array($pages[$loop->index + 1] ?? null, $wrapped, true))
                    </div>
                @endif
            @endforeach
        </main>
        <div class="band"></div>
    @elseif ($layout === \App\Enums\InvitationLayout::Stories)
        {{-- ================= Style « stories » : plein écran, page après page ================= --}}
        <main class="stories" data-stories @if ($startPage) data-start="{{ $startPage }}" @endif>
            <div class="stories-bar" aria-hidden="true">
                @foreach ($pages as $page)
                    <span><i></i></span>
                @endforeach
            </div>
            @foreach ($pages as $page)
                <div class="slide slide--{{ $page }}" data-slide="{{ $page }}" aria-label="{{ __('Page :n sur :total', ['n' => $loop->iteration, 'total' => count($pages)]) }}">
                    <div class="slide-inner">
                        @include('invitation.sections.'.$page)
                    </div>
                </div>
            @endforeach
            <p class="stories-hint" data-stories-hint>{{ __('Touchez pour continuer') }} <span aria-hidden="true">›</span></p>
        </main>
    @else
        {{-- ================= Style « livret » : volets qui s'ouvrent, pages qui se tournent ================= --}}
        <main class="book" data-book @if ($startPage) data-start="{{ $startPage }}" @endif>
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

                @unless ($startPage)
                    {{-- Couverture : deux volets fermés par un sceau, qui s'ouvrent au toucher. --}}
                    <div class="book-cover" data-book-cover>
                        <div class="volet volet--left">@include($theme->view('corner'), ['class' => 'corner--tl'])@include($theme->view('corner'), ['class' => 'corner--bl'])</div>
                        <div class="volet volet--right">@include($theme->view('corner'), ['class' => 'corner--tr'])@include($theme->view('corner'), ['class' => 'corner--br'])</div>
                        <button type="button" class="cover-content" data-book-open aria-label="{{ __('Ouvrir l\'invitation') }}">
                            <span class="eyebrow">{{ __('Invitation au mariage de') }}</span>
                            <span class="cover-names script">{{ $couple }}</span>
                            <span class="cover-seal">{{ $initials }}</span>
                            <span class="cover-for script">{{ __('Pour :name', ['name' => $guest->display_name]) }}</span>
                            <span class="cover-hint">{{ __('Touchez pour ouvrir') }}</span>
                        </button>
                    </div>
                @endunless
            </div>

            <nav class="book-nav" aria-label="{{ __('Pages du livret') }}">
                <button type="button" data-book-prev aria-label="{{ __('Page précédente') }}">‹</button>
                <span data-book-count>1 / {{ count($pages) }}</span>
                <button type="button" data-book-next aria-label="{{ __('Page suivante') }}">›</button>
            </nav>
        </main>
    @endif

    {{-- ================= Boutons flottants ================= --}}
    @if ($wedding->music_url)
        {{-- Musique : démarre à l'ouverture de l'enveloppe (geste de l'invité), jamais toute seule. --}}
        <audio data-music src="{{ $wedding->music_url }}" preload="none" loop></audio>
        <button type="button" class="fab-music" data-music-toggle aria-pressed="false" aria-label="{{ __('Activer la musique') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2.5"/><path d="M12 3a9 9 0 0 1 9 9"/></svg>
        </button>
    @endif
    @if ($rsvpOpen && ! $justAnswered)
        <a class="fab-reply" href="#reponse" data-fab-reply>{{ $hasAnswered ? __('Ma réponse') : __('Répondre') }}</a>
    @endif

    <script>
        @include('invitation.partials.script')
    </script>
</body>
</html>
