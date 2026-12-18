{{--
    Page d'accueil publique de OuiDay (landing page).

    Elle doit vendre le produit en quelques secondes, sur un téléphone en 3G :
    aucune image lourde, tout est dessiné en CSS/SVG, les animations sont
    légères et coupées si l'utilisateur demande à réduire les animations.
--}}
@php
    use App\Enums\WeddingTheme;
    use chillerlan\QRCode\Output\QRMarkupSVG;
    use chillerlan\QRCode\QRCode;
    use chillerlan\QRCode\QROptions;

    $whatsappUrl = 'https://wa.me/'.config('ouiday.contact_whatsapp').'?text='
        .rawurlencode('Bonjour OuiDay ! Je souhaite une invitation de mariage numérique.');

    $demoUrl = route('invitation.show', config('ouiday.demo_tokens.royal_kente'));

    // QR code décoratif du billet d'exemple (mène à la page d'accueil).
    $sampleQr = str_replace('fill="#000"', 'fill="currentColor"', (new QRCode(new QROptions([
        'outputInterface' => QRMarkupSVG::class,
        'outputBase64' => false,
        'svgAddXmlHeader' => false,
        'eccLevel' => 'L',
        'quietzoneSize' => 0,
        'drawLightModules' => false,
        'connectPaths' => true,
    ])))->render(url('/')));

    $metaTitle = 'OuiDay · Invitations de mariage numériques au Togo';
    $metaDescription = 'Des invitations de mariage animées et personnalisées, envoyées sur WhatsApp. Vos invités confirment en un geste, vous suivez les réponses en temps réel et le jour J, seuls vos invités entrent grâce au billet QR code. Lomé, Togo.';

    // Les mariés de chaque invitation de démonstration (voir ThemeShowcaseSeeder).
    $demoCouples = [
        'royal_kente' => ['Kossi', 'Ella'], 'elegance_or' => ['Yao', 'Akossiwa'], 'jardin_floral' => ['Edem', 'Dela'],
        'moka_champagne' => ['Mawuli', 'Sena'], 'wax_ankara' => ['Koffi', 'Abla'], 'nuit_royale' => ['Selom', 'Yayra'],
        'baraka' => ['Ibrahim', 'Aïcha'], 'portrait' => ['Elom', 'Esi'], 'bogolan' => ['Kodjovi', 'Ablavi'],
        'adinkra' => ['Kwame', 'Efua'], 'epure' => ['Joël', 'Nadège'], 'lome_tropical' => ['Kokou', 'Afiwa'],
    ];
    $themes = WeddingTheme::cases();

    $faq = [
        ['Mes invités doivent-ils installer une application ?', 'Non. Chaque invité reçoit un simple lien, à son nom, sur WhatsApp. Il s\'ouvre dans le navigateur du téléphone, sans compte ni mot de passe, même sur un petit Android.'],
        ['Peut-on gérer la dot, la mairie, l\'église et la réception ?', 'Oui. Vous ajoutez tous les moments de votre mariage, et chaque invité ne voit que ceux auxquels il est convié : la famille proche peut voir la dot, les collègues uniquement la réception.'],
        ['Comment éviter les personnes non invitées le jour J ?', 'Chaque invité confirmé reçoit un billet avec un QR code unique, qui indique le nombre de personnes attendues. À l\'entrée, votre équipe le scanne avec un simple téléphone : écran vert, la personne entre ; écran rouge, le billet est invalide ou déjà utilisé.'],
        ['Et les invités qui n\'ont pas de smartphone ?', 'Le lien fonctionne aussi par SMS, sur n\'importe quel navigateur. Une fois sa présence confirmée, l\'invité peut aussi télécharger son invitation en PDF, avec son billet, à imprimer.'],
        ['Peut-on modifier l\'invitation après l\'avoir envoyée ?', 'Oui. Une heure qui change, une nouvelle photo, un lieu précisé : la modification apparaît immédiatement, et le lien envoyé à vos invités reste le même.'],
        ['Combien ça coûte, et comment payer ?', 'Vous choisissez votre formule et nous écrivez sur WhatsApp. Vous la réglez directement auprès de nous, une seule fois : pas d\'abonnement. Nous préparons votre invitation et vous remettons votre accès pour l\'envoyer à vos invités.'],
        ['Et si notre invitation est transférée à d\'autres personnes ?', 'Chaque lien est personnel. Si une invitation est ouverte sur plusieurs téléphones, vous êtes prévenus et pouvez créer un nouveau lien en un geste : l\'ancien lien et l\'ancien billet ne fonctionnent plus.'],
        ['Et s\'il n\'y a pas de réseau dans la salle ?', 'L\'accueil continue de fonctionner : la liste des invités est gardée sur le téléphone, les entrées sont vérifiées sur place et envoyées dès que le réseau revient.'],
        ['Nos proches à l\'étranger peuvent-ils suivre la cérémonie ?', 'Oui. Ajoutez votre lien Zoom ou YouTube à un moment du programme, même le matin du jour J : un bouton « Suivre en direct » apparaît dans l\'invitation de vos invités, sans rien leur renvoyer.'],
        ['Nos invités de la diaspora parlent anglais…', 'Chaque invité peut lire son invitation en français ou en anglais : vous choisissez la langue pour lui, et il peut aussi changer lui-même en haut de la page.'],
        ['Je suis organisateur de mariages : puis-je l\'utiliser ?', 'Oui. L\'espace organisateur regroupe tous vos mariages : vous préparez chaque invitation, créez l\'accès des mariés et suivez les réponses de chaque couple.'],
        ['Nos informations restent-elles privées ?', 'Oui. Chaque invité a son propre lien secret, les invitations ne sont jamais référencées sur Google, et seuls vous et l\'équipe OuiDay voyez la liste des réponses.'],
    ];

    $plans = \App\Enums\WeddingPlan::cases();
@endphp
<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
    <head>
        @include('partials.brand-head', ['title' => 'Invitations de mariage numériques au Togo'])
        <meta name="description" content="{{ $metaDescription }}">
        <link rel="canonical" href="{{ url('/') }}">

        {{-- Aperçu du lien partagé (WhatsApp, Facebook...). --}}
        <meta property="og:type" content="website">
        <meta property="og:locale" content="fr_FR">
        <meta property="og:site_name" content="OuiDay">
        <meta property="og:title" content="{{ $metaTitle }}">
        <meta property="og:description" content="Invitations animées envoyées sur WhatsApp, réponses en temps réel et billets QR code pour l'entrée. Fait avec amour à Lomé.">
        <meta property="og:url" content="{{ url('/') }}">
        @if ($ogImage)
            <meta property="og:image" content="{{ $ogImage }}">
            <meta property="og:image:type" content="image/jpeg">
            <meta property="og:image:width" content="1200">
            <meta property="og:image:height" content="630">
            <meta property="og:image:alt" content="OuiDay : dites oui, on s'occupe de l'invitation.">
            <meta name="twitter:image" content="{{ $ogImage }}">
        @endif
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $metaTitle }}">
        <meta name="twitter:description" content="{{ $metaDescription }}">

        {{-- Polices d'écriture des trois thèmes, pour les aperçus. --}}
        @include('partials.fonts', ['set' => 'picker'])

        <script>document.documentElement.classList.add('js')</script>
    </head>
    <body class="font-sans antialiased">

        {{-- ================= En-tête ================= --}}
        <header x-data="{ scrolled: false, open: false }"
                x-init="scrolled = window.scrollY > 24"
                @scroll.window.passive="scrolled = window.scrollY > 24"
                :class="scrolled || open ? 'bg-ink-900/90 shadow-lg shadow-black/10 backdrop-blur-md' : 'bg-transparent'"
                class="fixed inset-x-0 top-0 z-50 transition-colors duration-300">
            <div class="mx-auto flex h-[4.5rem] max-w-7xl items-center justify-between gap-6 px-5 sm:px-8">
                <a href="{{ route('home') }}" aria-label="OuiDay, accueil"><x-brand dark /></a>

                <nav class="hidden items-center gap-8 text-sm font-medium text-ivory-200/80 lg:flex">
                    <a href="#fonctionnalites" class="transition hover:text-gold-200">Fonctionnalités</a>
                    <a href="#jour-j" class="transition hover:text-gold-200">Le jour J</a>
                    <a href="#themes" class="transition hover:text-gold-200">Thèmes</a>
                    <a href="#tarifs" class="transition hover:text-gold-200">Tarifs</a>
                    <a href="#faq" class="transition hover:text-gold-200">Questions</a>
                    <a href="{{ route('surprise.landing') }}" class="transition hover:text-gold-200">Cartes surprises</a>
                </nav>

                <div class="flex items-center gap-2">
                    @auth
                        <a href="{{ route('dashboard') }}" class="hidden rounded-full px-4 py-2 text-sm font-semibold text-ivory-100 transition hover:text-gold-200 sm:inline-flex">Mon espace</a>
                    @else
                        <a href="{{ route('login') }}" class="hidden rounded-full px-4 py-2 text-sm font-semibold text-ivory-100 transition hover:text-gold-200 sm:inline-flex">Se connecter</a>
                    @endauth
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="hidden rounded-full bg-gradient-to-r from-gold-300 to-gold-500 px-5 py-2.5 text-sm font-semibold text-ink-900 shadow-lg shadow-gold-500/20 transition hover:brightness-110 sm:inline-flex">Créer mon invitation</a>
                    <button type="button" @click="open = !open" :aria-expanded="open" aria-label="Menu" class="flex h-10 w-10 items-center justify-center rounded-full text-ivory-50 lg:hidden">
                        <svg x-show="!open" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h10"/></svg>
                        <svg x-show="open" x-cloak class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
                    </button>
                </div>
            </div>

            {{-- Menu mobile. --}}
            <nav x-show="open" x-cloak x-transition.opacity @click="open = false" class="border-t border-ivory-50/10 px-5 pb-6 pt-2 lg:hidden">
                @foreach (['#fonctionnalites' => 'Fonctionnalités', '#jour-j' => 'Le jour J', '#themes' => 'Thèmes', '#tarifs' => 'Tarifs', '#faq' => 'Questions', route('surprise.landing') => 'Cartes surprises'] as $href => $label)
                    <a href="{{ $href }}" class="block border-b border-ivory-50/5 py-3.5 font-serif text-xl text-ivory-50">{{ $label }}</a>
                @endforeach
                <div class="mt-5 grid grid-cols-2 gap-3">
                    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="rounded-full border border-ivory-50/20 py-3 text-center text-sm font-semibold text-ivory-50">{{ auth()->check() ? 'Mon espace' : 'Se connecter' }}</a>
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="rounded-full bg-gradient-to-r from-gold-300 to-gold-500 py-3 text-center text-sm font-semibold text-ink-900">Créer mon invitation</a>
                </div>
            </nav>
        </header>

        {{-- ================= Nos deux offres ================= --}}
        <section class="pattern-lattice relative bg-ink-900 pt-24 text-ivory-50 sm:pt-28" aria-label="Nos offres">
            <div class="relative mx-auto grid max-w-7xl gap-4 px-5 sm:grid-cols-2 sm:px-8">
                <a href="#mariage" class="group relative overflow-hidden rounded-3xl border border-gold-300/25 bg-gradient-to-br from-ink-800 to-ink-900 p-6 transition hover:border-gold-300/60 sm:p-8">
                    <div class="pointer-events-none absolute -right-16 -top-16 h-48 w-48 rounded-full bg-gold-500/20 blur-3xl"></div>
                    <div class="relative flex items-start justify-between gap-4">
                        <div>
                            <p class="text-[0.7rem] font-semibold uppercase tracking-[0.24em] text-gold-300">Mariage</p>
                            <h2 class="mt-2 font-serif text-3xl font-medium sm:text-4xl">Invitation de mariage</h2>
                            <p class="mt-2 max-w-sm text-sm text-ivory-200/70">Une invitation à chaque invité, les réponses en direct, le billet QR code à l'entrée.</p>
                        </div>
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full border border-gold-300/30 text-gold-200">@include('surprise.partials.icon', ['name' => 'rings', 'class' => 'h-6 w-6'])</span>
                    </div>
                    <p class="relative mt-5 text-sm font-semibold text-gold-200">Découvrir <span class="inline-block transition group-hover:translate-x-1" aria-hidden="true">→</span></p>
                </a>
                <a href="{{ route('surprise.landing') }}" class="group relative overflow-hidden rounded-3xl border border-[#8B7BE0]/30 bg-gradient-to-br from-[#1B1F3B] to-[#0B0F26] p-6 transition hover:border-[#B5A8F5]/60 sm:p-8">
                    <div class="pointer-events-none absolute -right-16 -top-16 h-48 w-48 rounded-full bg-[#6E56CF]/30 blur-3xl"></div>
                    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(1px_1px_at_20%_30%,#fff,transparent),radial-gradient(1px_1px_at_70%_20%,#F6E7B8,transparent),radial-gradient(1.5px_1.5px_at_85%_70%,#fff,transparent),radial-gradient(1px_1px_at_40%_80%,#fff,transparent)] opacity-70"></div>
                    <div class="relative flex items-start justify-between gap-4">
                        <div>
                            <p class="text-[0.7rem] font-semibold uppercase tracking-[0.24em] text-[#C9BEFA]">Nouveau · Anniversaire &amp; nouvel an</p>
                            <h2 class="mt-2 font-serif text-3xl font-medium sm:text-4xl">Carte surprise</h2>
                            <p class="mt-2 max-w-sm text-sm text-ivory-200/70">Une carte animée qu'on souffle, qu'on secoue, et qui s'ouvre à minuit. À créer toi-même en 5 minutes.</p>
                        </div>
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full border border-[#C9BEFA]/30 text-[#E4DDFF]">@include('surprise.partials.icon', ['name' => 'candle', 'class' => 'h-6 w-6'])</span>
                    </div>
                    <p class="relative mt-5 text-sm font-semibold text-[#E4DDFF]">Créer une carte <span class="inline-block transition group-hover:translate-x-1" aria-hidden="true">→</span></p>
                </a>
            </div>
        </section>

        {{-- ================= Bandeau principal ================= --}}
        <section id="mariage" class="pattern-lattice relative scroll-mt-16 overflow-hidden bg-ink-900 text-ivory-50">
            <div class="pointer-events-none absolute -right-48 -top-24 h-[42rem] w-[42rem] rounded-full bg-gold-500/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-64 -left-40 h-[36rem] w-[36rem] rounded-full bg-[#1E6B47]/25 blur-3xl"></div>

            <div class="relative mx-auto grid max-w-7xl items-center gap-14 px-5 pb-20 pt-14 sm:px-8 sm:pt-20 lg:grid-cols-[1.08fr_1fr] lg:gap-10 lg:pb-28">
                <div class="reveal">
                    <p class="inline-flex items-center gap-2 rounded-full border border-gold-300/25 bg-gold-300/10 px-4 py-1.5 text-[0.7rem] font-semibold uppercase tracking-[0.24em] text-gold-200">
                        <svg class="h-3 w-3" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true"><path d="M6 0 7.4 4.6 12 6 7.4 7.4 6 12 4.6 7.4 0 6 4.6 4.6Z"/></svg>
                        Invitations de mariage · Lomé
                    </p>
                    <h1 class="mt-7 font-serif text-[2.9rem] font-medium leading-[1.02] tracking-tight sm:text-7xl lg:text-[5.2rem]">
                        Dites <span class="lp-gold-text italic">oui</span>,<br>
                        on s'occupe de <span class="lp-gold-text italic">l'invitation</span>.
                    </h1>
                    <p class="mt-7 max-w-xl text-lg leading-relaxed text-ivory-200/80">
                        Une invitation animée, au nom de chaque invité, envoyée sur WhatsApp.
                        Vos proches confirment en un geste, vous savez <strong class="font-semibold text-ivory-50">combien de personnes viendront vraiment</strong>,
                        et le jour J, <strong class="font-semibold text-ivory-50">seuls vos invités entrent</strong>.
                    </p>

                    <div class="mt-10 flex flex-col gap-3 sm:flex-row">
                        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="group inline-flex items-center justify-center gap-2.5 rounded-full bg-gradient-to-r from-gold-300 via-gold-400 to-gold-500 px-7 py-4 text-base font-semibold text-ink-900 shadow-xl shadow-gold-500/25 transition hover:brightness-110">
                            Créer mon invitation
                            <span class="transition group-hover:translate-x-1" aria-hidden="true">→</span>
                        </a>
                        <a href="{{ $demoUrl }}" class="group inline-flex items-center justify-center gap-2 rounded-full border border-ivory-50/20 px-7 py-4 text-base font-semibold text-ivory-50 transition hover:border-gold-300 hover:text-gold-200">
                            Voir une invitation
                            <span class="transition group-hover:translate-x-1" aria-hidden="true">→</span>
                        </a>
                    </div>

                    <ul class="mt-10 flex flex-wrap gap-x-6 gap-y-3 text-sm text-ivory-200/75">
                        @foreach (['Préparée pour vous, clé en main', 'Accompagnement sur WhatsApp', 'Billet QR code à l\'entrée'] as $point)
                            <li class="flex items-center gap-2">
                                <svg class="h-4 w-4 text-gold-300" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                                {{ $point }}
                            </li>
                        @endforeach
                    </ul>
                </div>

                {{-- Téléphone : l'enveloppe s'ouvre, entourée des notifications que reçoit le couple. --}}
                <div class="reveal relative mx-auto w-full max-w-[22rem] lg:max-w-[23rem]" style="--delay:.15s">
                    <div class="absolute -inset-12 rounded-full bg-gold-500/15 blur-3xl"></div>

                    <div class="relative mx-auto w-[16.5rem] rounded-[2.9rem] border border-ivory-50/10 bg-gradient-to-b from-ink-700 to-ink-800 p-2.5 shadow-2xl shadow-black/50 sm:w-[18rem]">
                        <div class="absolute left-1/2 top-4 z-10 h-5 w-20 -translate-x-1/2 rounded-full bg-ink-900"></div>
                        <div class="relative overflow-hidden rounded-[2.35rem] bg-[#0B2E24]">
                            <div class="h-2.5 bg-[repeating-linear-gradient(90deg,#D9AE45_0_14px,#1A1208_14px_18px,#1E6B47_18px_32px,#1A1208_32px_36px,#B5532A_36px_50px,#1A1208_50px_54px)]"></div>
                            <div class="px-6 pb-9 pt-12 text-center">
                                <p class="text-[0.58rem] font-semibold uppercase tracking-[0.32em] text-[#F0D27E]">Pour Famille Mensah</p>

                                <div class="lp-envelope mx-auto mt-16 w-full">
                                    <div class="lp-env-back"></div>
                                    {{-- La carte d'invitation qui sort de l'enveloppe. --}}
                                    <div class="lp-env-card flex flex-col items-center justify-start bg-[#F8EFDC] px-3 pt-3 text-[#1F1A12] shadow-md">
                                        <p class="text-[0.42rem] font-semibold uppercase tracking-[0.25em] text-[#9C7420]">Mariage de</p>
                                        <p class="mt-0.5 font-['Great_Vibes'] text-[1.55rem] leading-none text-[#9C7420]">Kossi &amp; Ella</p>
                                        <p class="mt-1.5 text-[0.45rem] font-semibold uppercase tracking-[0.2em] text-[#5A4B35]">19 décembre 2026</p>
                                    </div>
                                    <div class="lp-env-front"></div>
                                    <div class="lp-env-flap"></div>
                                    <div class="lp-env-seal flex h-12 w-12 items-center justify-center rounded-full bg-[radial-gradient(circle_at_35%_30%,#F6E7B8,#D9AE45_45%,#8A6418)] font-serif text-sm font-semibold italic text-[#2A1E06] shadow-lg ring-4 ring-[#D9AE45]/25">K&amp;E</div>
                                </div>

                                <p class="mt-10 font-['Great_Vibes'] text-[2.1rem] leading-none text-[#F0D27E]">Kossi &amp; Ella</p>
                                <p class="mt-3 text-[0.62rem] uppercase tracking-[0.22em] text-[#F6EBD4]/60">Samedi 19 décembre 2026</p>
                                <div class="mx-auto mt-6 w-fit rounded-full border border-[#F0D27E]/40 px-4 py-1.5 text-[0.6rem] font-semibold uppercase tracking-[0.2em] text-[#F0D27E]">Je confirme ma présence</div>
                            </div>
                        </div>
                    </div>

                    {{-- Notifications flottantes. --}}
                    <div class="lp-float absolute -left-4 -top-8 w-52 rounded-2xl border border-white/10 bg-white/95 p-3 text-ink-800 shadow-2xl shadow-black/30 backdrop-blur sm:-left-16">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-sage-50 text-sage-700">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                            </span>
                            <div class="min-w-0">
                                <p class="text-xs font-bold">Famille Mensah</p>
                                <p class="text-[0.7rem] text-ink-500">vient à 3 personnes</p>
                            </div>
                        </div>
                    </div>

                    <div class="lp-float-slow absolute -right-3 top-[44%] rounded-2xl border border-white/10 bg-ink-800/90 px-4 py-3 shadow-2xl shadow-black/40 backdrop-blur sm:-right-16">
                        <p class="text-[0.6rem] font-semibold uppercase tracking-[0.2em] text-gold-300">Personnes attendues</p>
                        <p class="mt-1 font-serif text-3xl leading-none text-ivory-50">186</p>
                        <div class="mt-2 h-1.5 w-28 overflow-hidden rounded-full bg-ivory-50/10"><div class="h-full w-3/4 rounded-full bg-gradient-to-r from-gold-400 to-gold-200"></div></div>
                    </div>

                    <div class="lp-float absolute -bottom-5 -left-2 flex items-center gap-2 rounded-full border border-white/10 bg-white/95 py-2 pl-2 pr-4 text-ink-800 shadow-xl shadow-black/30 sm:-left-8" style="animation-delay:-3s">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-[#25D366] text-white">@include('partials.whatsapp-icon', ['class' => 'h-3.5 w-3.5'])</span>
                        <span class="text-[0.7rem] font-semibold">Envoyée à 240 invités</span>
                    </div>
                </div>
            </div>

            <div class="lp-kente relative h-2"></div>
        </section>

        {{-- ================= Ruban des moments ================= --}}
        <section class="overflow-hidden border-b border-ivory-200 bg-ivory-100/70 py-5" aria-label="Tous les moments de votre mariage">
            <div class="lp-marquee flex w-max items-center">
                @foreach (range(1, 2) as $copy)
                    <div class="flex items-center" @if ($copy === 2) aria-hidden="true" @endif>
                        @foreach (['La dot', 'La mairie', 'La bénédiction', 'Le vin d\'honneur', 'La réception', 'La soirée dansante', 'Le retour de noces'] as $moment)
                            <span class="px-7 font-serif text-2xl italic text-ink-700 sm:text-3xl">{{ $moment }}</span>
                            <svg class="h-3 w-3 text-gold-500" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true"><path d="M6 0 12 6 6 12 0 6Z"/></svg>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </section>

        {{-- ================= Avant / avec OuiDay ================= --}}
        <section class="mx-auto max-w-7xl px-5 py-24 sm:px-8 lg:py-32">
            <div class="reveal mx-auto max-w-3xl text-center">
                <p class="eyebrow">Fini le casse-tête</p>
                <h2 class="mt-4 font-serif text-4xl font-medium leading-tight text-ink-900 sm:text-[3.4rem]">Votre mariage mérite mieux qu'une <span class="italic text-gold-600">liste au stylo</span></h2>
            </div>

            <div class="mt-16 grid gap-6 lg:grid-cols-2">
                <div class="reveal rounded-3xl border border-ivory-200 bg-white p-8 sm:p-10">
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-ink-400">Sans OuiDay</p>
                    <ul class="mt-7 space-y-5">
                        @foreach ([
                            'Des cartes imprimées coûteuses, qui se perdent ou n\'arrivent jamais.',
                            'Des dizaines d\'appels : « Tu viens ? Avec combien de personnes ? »',
                            'Aucune idée du nombre de chaises et de plats à prévoir.',
                            'Des personnes non invitées qui se présentent à l\'entrée.',
                        ] as $pain)
                            <li class="flex gap-4 text-ink-500">
                                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-clay-50 text-clay-500">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.3 5.3a1 1 0 0 1 1.4 0L10 8.6l3.3-3.3a1 1 0 1 1 1.4 1.4L11.4 10l3.3 3.3a1 1 0 0 1-1.4 1.4L10 11.4l-3.3 3.3a1 1 0 0 1-1.4-1.4L8.6 10 5.3 6.7a1 1 0 0 1 0-1.4Z"/></svg>
                                </span>
                                <span class="leading-relaxed">{{ $pain }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="reveal pattern-lattice relative overflow-hidden rounded-3xl bg-ink-900 p-8 text-ivory-50 shadow-lift sm:p-10" style="--delay:.12s">
                    <div class="pointer-events-none absolute -right-20 -top-20 h-64 w-64 rounded-full bg-gold-500/25 blur-3xl"></div>
                    <p class="relative text-xs font-bold uppercase tracking-[0.2em] text-gold-300">Avec OuiDay</p>
                    <ul class="relative mt-7 space-y-5">
                        @foreach ([
                            'Chaque invité reçoit son invitation animée, à son nom, sur WhatsApp.',
                            'Il confirme en un geste et indique combien de personnes l\'accompagnent.',
                            'Vous voyez en direct qui a ouvert, qui vient et combien vous serez.',
                            'Le jour J, son billet QR code est scanné à l\'entrée : seuls vos invités entrent.',
                        ] as $gain)
                            <li class="flex gap-4 text-ivory-100/90">
                                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-gold-400/20 text-gold-200">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                                </span>
                                <span class="leading-relaxed">{{ $gain }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </section>

        {{-- ================= Fonctionnalités ================= --}}
        <section id="fonctionnalites" class="scroll-mt-20 border-y border-ivory-200 bg-ivory-100/60">
            <div class="mx-auto max-w-7xl px-5 py-24 sm:px-8 lg:py-32">
                <div class="reveal mx-auto max-w-3xl text-center">
                    <p class="eyebrow">Fonctionnalités</p>
                    <h2 class="mt-4 font-serif text-4xl font-medium leading-tight text-ink-900 sm:text-[3.4rem]">Tout ce qu'il faut, de l'envoi <span class="italic text-gold-600">jusqu'au jour J</span></h2>
                </div>

                <div class="mt-16 grid gap-5 md:grid-cols-6">
                    {{-- Invitation personnelle. --}}
                    <article class="reveal card group relative overflow-hidden p-8 md:col-span-4 sm:p-10">
                        <div class="grid items-center gap-8 sm:grid-cols-[1fr_auto]">
                            <div>
                                <h3 class="font-serif text-3xl text-ink-900">Une invitation à son nom</h3>
                                <p class="mt-3 max-w-md leading-relaxed text-ink-500">« Pour Tonton Komi », « Pour Famille Mensah » : chaque invité reçoit son lien unique et découvre une enveloppe scellée qui s'ouvre sur votre histoire, vos photos et votre musique.</p>
                                <a href="{{ $demoUrl }}" class="mt-6 inline-flex items-center gap-1.5 text-sm font-semibold text-gold-700">Ouvrir l'exemple <span class="transition group-hover:translate-x-1" aria-hidden="true">→</span></a>
                            </div>
                            {{-- Mini message WhatsApp avec l'aperçu du lien. --}}
                            <div class="mx-auto w-64 rounded-2xl bg-[#E7DED3] p-3 shadow-inner">
                                <div class="ml-auto w-56 overflow-hidden rounded-xl rounded-tr-sm bg-[#D9FDD3] p-1 shadow-sm">
                                    @if ($demoPreview)
                                        <img src="{{ $demoPreview }}" alt="Aperçu de l'invitation de Kossi et Ella sur WhatsApp" width="1200" height="630" loading="lazy" decoding="async" class="aspect-[1200/630] w-full rounded-lg object-cover">
                                    @else
                                        <div class="flex aspect-[1200/630] w-full items-center justify-center rounded-lg bg-[#0B2E24] font-['Great_Vibes'] text-2xl text-[#F0D27E]">Kossi &amp; Ella</div>
                                    @endif
                                    <div class="px-2 pb-1 pt-2">
                                        <p class="text-[0.7rem] font-bold leading-tight text-ink-900">Kossi &amp; Ella vous invitent à leur mariage</p>
                                        <p class="mt-0.5 text-[0.62rem] leading-snug text-ink-500">Invitation personnelle pour Famille Mensah</p>
                                        <p class="mt-1.5 text-right text-[0.55rem] text-ink-400">10:42 ✓✓</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </article>

                    {{-- Réponse en un geste. --}}
                    <article class="reveal card p-8 md:col-span-2" style="--delay:.08s">
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between rounded-xl border-2 border-sage-500 bg-sage-50 px-4 py-3 text-sm font-semibold text-sage-700">Je serai là <span>✓</span></div>
                            <div class="rounded-xl border border-ivory-200 px-4 py-3 text-sm text-ink-400">Je ne pourrai pas venir</div>
                            <div class="flex items-center justify-between rounded-xl border border-ivory-200 px-4 py-2.5 text-sm text-ink-600">
                                Accompagnants
                                <span class="flex items-center gap-3 font-semibold"><span class="flex h-7 w-7 items-center justify-center rounded-full bg-ivory-100">−</span>2<span class="flex h-7 w-7 items-center justify-center rounded-full bg-ink-900 text-ivory-50">+</span></span>
                            </div>
                        </div>
                        <h3 class="mt-7 font-serif text-2xl text-ink-900">Réponse en un geste</h3>
                        <p class="mt-2 leading-relaxed text-ink-500">Présence, accompagnants (dans la limite que vous fixez) et un petit mot pour vous.</p>
                    </article>

                    {{-- Programme. --}}
                    <article class="reveal card p-8 md:col-span-2">
                        <ol class="relative space-y-4 border-l border-gold-300 pl-5">
                            @foreach ([['La dot', 'Samedi · 10 h'], ['Bénédiction', 'Samedi · 15 h'], ['Réception', 'Samedi · 19 h 30']] as [$event, $when])
                                <li class="relative">
                                    <span class="absolute -left-[1.6rem] top-1.5 h-2.5 w-2.5 rotate-45 bg-gold-500"></span>
                                    <p class="font-semibold text-ink-800">{{ $event }}</p>
                                    <p class="text-xs text-ink-400">{{ $when }} · <span class="text-gold-700">Itinéraire</span></p>
                                </li>
                            @endforeach
                        </ol>
                        <h3 class="mt-7 font-serif text-2xl text-ink-900">Le programme complet</h3>
                        <p class="mt-2 leading-relaxed text-ink-500">Chaque invité ne voit que ses moments, avec l'itinéraire et l'ajout à son agenda.</p>
                    </article>

                    {{-- Retransmission en ligne. --}}
                    <article class="reveal card p-8 md:col-span-2" style="--delay:.08s">
                        <div class="space-y-2.5">
                            @foreach ([['Cérémonie', 'Samedi · 10 h'], ['Réception', 'Samedi · 19 h 30']] as [$event, $when])
                                <div class="flex items-center justify-between rounded-xl border border-ivory-200 px-4 py-3">
                                    <span><span class="block text-sm font-semibold text-ink-800">{{ $event }}</span><span class="text-xs text-ink-400">{{ $when }}</span></span>
                                    <span class="flex items-center gap-1.5 text-xs font-semibold text-gold-700">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="2.5" y="6" width="13" height="12" rx="2"/><path d="m15.5 10.5 6-3.5v10l-6-3.5"/></svg>
                                        Suivre en direct
                                    </span>
                                </div>
                            @endforeach
                        </div>
                        <h3 class="mt-7 font-serif text-2xl text-ink-900">Suivre en direct</h3>
                        <p class="mt-2 leading-relaxed text-ink-500">Vos proches au loin suivent la cérémonie sur Zoom ou YouTube, en un geste depuis leur invitation.</p>
                    </article>

                    {{-- Livre d'or. --}}
                    <article class="reveal card p-8 md:col-span-2" style="--delay:.16s">
                        <figure class="rounded-2xl bg-ivory-100 p-5">
                            <blockquote class="font-serif text-lg italic leading-snug text-ink-700">« Que Dieu bénisse votre union. Nous serons là pour danser avec vous ! »</blockquote>
                            <figcaption class="mt-3 text-xs font-semibold text-gold-700">Tante Ama</figcaption>
                        </figure>
                        <h3 class="mt-7 font-serif text-2xl text-ink-900">Livre d'or</h3>
                        <p class="mt-2 leading-relaxed text-ink-500">Les mots doux de vos invités, à garder précieusement.</p>
                    </article>

                    {{-- Musique et galerie. --}}
                    <article class="reveal card p-8 md:col-span-2">
                        <div class="grid grid-cols-3 gap-2">
                            <div class="aspect-[3/4] rounded-xl bg-gradient-to-br from-gold-200 to-gold-500"></div>
                            <div class="aspect-[3/4] rounded-xl bg-gradient-to-br from-[#1E6B47] to-[#0B2E24]"></div>
                            <div class="aspect-[3/4] rounded-xl bg-gradient-to-br from-clay-500 to-[#7A3E1D]"></div>
                        </div>
                        <div class="mt-3 flex items-center gap-3 rounded-full bg-ink-900 py-2 pl-2 pr-4 text-ivory-50">
                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-gold-400 text-ink-900"><svg class="ml-0.5 h-3 w-3" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true"><path d="M2 1v10l9-5Z"/></svg></span>
                            <span class="flex h-4 flex-1 items-end gap-[3px]">
                                @foreach ([40, 70, 55, 90, 60, 80, 45, 75, 50, 65, 85, 40] as $h)
                                    <span class="w-[3px] rounded-full bg-gold-300/80" style="height: {{ $h }}%"></span>
                                @endforeach
                            </span>
                        </div>
                        <h3 class="mt-7 font-serif text-2xl text-ink-900">Photos, musique et album</h3>
                        <p class="mt-2 leading-relaxed text-ink-500">Votre chanson, lancée d'un geste. Après la fête, vos invités partagent leurs photos dans votre album.</p>
                    </article>

                    {{-- Tableau de bord. --}}
                    <article class="reveal pattern-lattice relative flex items-center overflow-hidden rounded-2xl bg-ink-900 p-8 text-ivory-50 shadow-lift md:col-span-4 sm:p-10" style="--delay:.08s">
                        <div class="pointer-events-none absolute -bottom-24 -right-16 h-72 w-72 rounded-full bg-gold-500/20 blur-3xl"></div>
                        <div class="relative grid w-full items-center gap-8 sm:grid-cols-[1fr_1.1fr]">
                            <div>
                                <h3 class="font-serif text-3xl">Vos réponses, en direct</h3>
                                <p class="mt-3 leading-relaxed text-ivory-200/75">Qui a reçu, qui a ouvert, qui vient, à quel moment, et avec qui. Un e-mail à chaque réponse, les relances en série sur WhatsApp, le plan de tables et l'export Excel pour le traiteur.</p>
                            </div>
                            <div class="rounded-2xl border border-ivory-50/10 bg-ivory-50/5 p-5 backdrop-blur">
                                <div class="grid grid-cols-3 gap-3 text-center">
                                    @foreach ([['142', 'Confirmés', 'text-[#8FD3A8]'], ['38', 'En attente', 'text-gold-200'], ['12', 'Déclinés', 'text-[#F0A58C]']] as [$n, $label, $color])
                                        <div class="rounded-xl bg-ink-900/60 px-2 py-3">
                                            <p class="font-serif text-3xl leading-none {{ $color }}">{{ $n }}</p>
                                            <p class="mt-1.5 text-[0.62rem] font-semibold uppercase tracking-wider text-ivory-200/60">{{ $label }}</p>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="mt-4 flex h-2 overflow-hidden rounded-full bg-ivory-50/10">
                                    <span class="w-[74%] bg-[#8FD3A8]"></span><span class="w-[20%] bg-gold-300"></span><span class="w-[6%] bg-[#F0A58C]"></span>
                                </div>
                                <p class="mt-3 text-xs text-ivory-200/60"><span class="font-semibold text-ivory-50">186 personnes</span> attendues avec les accompagnants</p>
                            </div>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        {{-- ================= Le jour J ================= --}}
        <section id="jour-j" class="pattern-lattice relative scroll-mt-20 overflow-hidden bg-ink-900 text-ivory-50">
            <div class="pointer-events-none absolute left-1/2 top-0 h-[30rem] w-[60rem] -translate-x-1/2 rounded-full bg-gold-500/10 blur-3xl"></div>

            <div class="relative mx-auto grid max-w-7xl items-center gap-16 px-5 py-24 sm:px-8 lg:grid-cols-2 lg:py-32">
                <div class="reveal">
                    <p class="text-[0.7rem] font-semibold uppercase tracking-[0.24em] text-gold-300">Le jour J</p>
                    <h2 class="mt-4 font-serif text-4xl font-medium leading-tight sm:text-[3.4rem]">À l'entrée, <span class="lp-gold-text italic">seuls vos invités</span> passent</h2>
                    <p class="mt-6 max-w-lg text-lg leading-relaxed text-ivory-200/75">Plus besoin d'un cousin avec une liste papier à la porte. Chaque invité confirmé reçoit son billet, et votre équipe d'accueil le scanne avec un simple téléphone.</p>

                    <ol class="mt-10 space-y-7">
                        @foreach ([
                            ['Le billet', 'Une fois sa présence confirmée, l\'invité reçoit son billet avec un QR code unique et le nombre de personnes attendues. Il peut aussi le télécharger en PDF.'],
                            ['Le scan', 'Votre équipe ouvre le lien d\'accueil, entre le code PIN, et scanne. Plusieurs téléphones peuvent scanner en même temps, sans votre mot de passe.'],
                            ['Le verdict', 'Écran vert : bienvenue, et le nombre de personnes qui entrent. Écran rouge : billet invalide ou déjà utilisé.'],
                        ] as $i => [$title, $text])
                            <li class="flex gap-5">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-gold-300/50 font-serif text-xl italic text-gold-200">{{ $i + 1 }}</span>
                                <div>
                                    <h3 class="font-serif text-2xl">{{ $title }}</h3>
                                    <p class="mt-1.5 leading-relaxed text-ivory-200/70">{{ $text }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>

                {{-- Billet + écran d'accueil. --}}
                <div class="reveal relative mx-auto flex w-full max-w-md items-end justify-center gap-4 sm:gap-6" style="--delay:.15s">
                    {{-- Billet. --}}
                    <div class="lp-float-slow w-[46%] overflow-hidden rounded-2xl bg-[#F8EFDC] text-[#1F1A12] shadow-2xl shadow-black/50">
                        <div class="h-2 bg-[repeating-linear-gradient(90deg,#D9AE45_0_12px,#1A1208_12px_15px,#1E6B47_15px_27px,#1A1208_27px_30px,#B5532A_30px_42px,#1A1208_42px_45px)]"></div>
                        <div class="p-4 text-center">
                            <p class="text-[0.5rem] font-semibold uppercase tracking-[0.25em] text-[#9C7420]">Billet d'entrée</p>
                            <p class="mt-1 font-['Great_Vibes'] text-2xl leading-none text-[#9C7420]">Kossi &amp; Ella</p>
                            <div class="mx-auto mt-3 w-full rounded-lg bg-white p-2.5 text-[#1F1A12] [&_svg]:h-auto [&_svg]:w-full">{!! $sampleQr !!}</div>
                            <p class="mt-3 text-[0.7rem] font-bold">Famille Mensah</p>
                            <p class="text-[0.6rem] text-[#5A4B35]">3 personnes</p>
                        </div>
                        <div class="border-t border-dashed border-[#9C7420]/40 px-4 py-2 text-center text-[0.5rem] uppercase tracking-[0.2em] text-[#5A4B35]">19 · 12 · 2026</div>
                    </div>

                    {{-- Écran d'accueil (scan validé). --}}
                    <div class="lp-float w-[50%] rounded-[2rem] border border-ivory-50/10 bg-ink-800 p-2 shadow-2xl shadow-black/50">
                        <div class="flex aspect-[9/17] flex-col items-center justify-center rounded-[1.6rem] bg-gradient-to-b from-[#2F8A57] to-[#1F6B42] p-4 text-center text-white">
                            <span class="flex h-14 w-14 items-center justify-center rounded-full bg-white/20 ring-8 ring-white/10">
                                <svg class="h-8 w-8" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                            </span>
                            <p class="mt-5 text-[0.6rem] font-semibold uppercase tracking-[0.25em] text-white/75">Bienvenue</p>
                            <p class="mt-1 font-serif text-2xl leading-tight">Famille Mensah</p>
                            <p class="mt-3 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold">3 personnes</p>
                            <p class="mt-6 text-[0.55rem] uppercase tracking-[0.2em] text-white/60">127 / 186 entrés</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ================= Thèmes ================= --}}
        <section id="themes" class="scroll-mt-20">
            <div class="mx-auto max-w-7xl px-5 py-24 sm:px-8 lg:py-32">
                <div class="reveal mx-auto max-w-3xl text-center">
                    <p class="eyebrow">{{ count($themes) }} univers, vos couleurs</p>
                    <h2 class="mt-4 font-serif text-4xl font-medium leading-tight text-ink-900 sm:text-[3.4rem]">Un style qui vous <span class="italic text-gold-600">ressemble</span></h2>
                    <p class="mx-auto mt-5 max-w-xl text-lg text-ink-500">Kente, wax, bogolan, adinkra, chic, minimaliste ou en bord de mer : choisissez votre univers, puis adaptez-le à vos couleurs. Touchez une carte pour ouvrir une vraie invitation.</p>
                </div>

                <div class="mt-16 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($themes as $i => $theme)
                        @php
                            $p = $theme->preview();
                            [$groom, $bride] = $demoCouples[$theme->value] ?? ['K', 'E'];
                        @endphp
                        <a href="{{ $theme->demoUrl() ?? '#tarifs' }}" class="reveal group flex flex-col overflow-hidden rounded-3xl border border-ivory-200 bg-white shadow-soft transition duration-500 hover:-translate-y-1.5 hover:shadow-lift" style="--delay:{{ ($i % 4) * .08 }}s">
                            <div class="relative flex aspect-[4/3.6] flex-col items-center justify-center overflow-hidden px-3 text-center" style="background: {{ $p['bg'] }}">
                                <div class="absolute inset-x-0 top-0 h-2" style="background: {{ $p['band'] }}"></div>
                                <div class="absolute inset-3 top-5 rounded-2xl border sm:inset-4 sm:top-6" style="border-color: {{ $p['fg'] }}33"></div>
                                <p class="relative text-[0.5rem] font-semibold uppercase tracking-[0.28em] sm:text-[0.58rem]" style="color: {{ $p['fg'] }}; opacity: .7">Mariage de</p>
                                <p class="relative mt-1.5 whitespace-nowrap text-[1.45rem] leading-tight transition duration-500 group-hover:scale-105 sm:text-[2.1rem]" style="font-family: {{ $p['font'] }}; color: {{ $p['fg'] }}">{{ $groom }} &amp; {{ $bride }}</p>
                                <p class="relative mt-4 rounded-full border px-3 py-1 text-[0.5rem] font-semibold uppercase tracking-[0.2em] sm:text-[0.58rem]" style="color: {{ $p['fg'] }}; border-color: {{ $p['fg'] }}55">Voir la démo</p>
                            </div>
                            <div class="flex-1 p-4 sm:p-6">
                                <h3 class="font-serif text-xl text-ink-900 sm:text-2xl">{{ $theme->label() }}</h3>
                                <p class="mt-1.5 text-xs leading-relaxed text-ink-500 sm:text-sm">{{ $theme->description() }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ================= Comment ça marche ================= --}}
        <section class="border-y border-ivory-200 bg-ivory-100/60">
            <div class="mx-auto max-w-7xl px-5 py-24 sm:px-8 lg:py-32">
                <div class="reveal mx-auto max-w-3xl text-center">
                    <p class="eyebrow">Comment ça marche</p>
                    <h2 class="mt-4 font-serif text-4xl font-medium leading-tight text-ink-900 sm:text-[3.4rem]">Simple pour vous, <span class="italic text-gold-600">magique</span> pour vos invités</h2>
                </div>

                <div class="relative mt-16 grid gap-10 md:grid-cols-3 md:gap-8">
                    <div class="pointer-events-none absolute left-[16%] right-[16%] top-7 hidden h-px bg-gradient-to-r from-transparent via-gold-300 to-transparent md:block"></div>
                    @foreach ([
                        ['Vous créez votre invitation', 'Vos prénoms, votre histoire, vos photos et votre programme, dans le thème et les couleurs de votre choix. En 5 minutes, ou avec notre équipe (formule Prestige).'],
                        ['Vous l\'envoyez sur WhatsApp', 'Depuis votre espace, chaque invité reçoit son propre lien en un clic, avec votre message. Pas d\'application, pas de compte.'],
                        ['Vous suivez, puis on scanne', 'Les réponses arrivent en direct sur votre tableau de bord. Le jour J, votre équipe d\'accueil scanne les billets.'],
                    ] as $i => [$title, $text])
                        <div class="reveal relative text-center" style="--delay:{{ $i * .12 }}s">
                            <span class="relative mx-auto flex h-14 w-14 items-center justify-center rounded-full border border-gold-300 bg-ivory-50 font-serif text-2xl italic text-gold-600 shadow-soft">{{ $i + 1 }}</span>
                            <h3 class="mt-6 font-serif text-2xl text-ink-900">{{ $title }}</h3>
                            <p class="mx-auto mt-3 max-w-xs leading-relaxed text-ink-500">{{ $text }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ================= Tarifs ================= --}}
        <section id="tarifs" class="scroll-mt-20 mx-auto max-w-7xl px-5 py-24 sm:px-8 lg:py-32">
            <div class="reveal mx-auto max-w-3xl text-center">
                <p class="eyebrow">Tarifs</p>
                <h2 class="mt-4 font-serif text-4xl font-medium leading-tight text-ink-900 sm:text-[3.4rem]">Un prix clair, <span class="italic text-gold-600">payé une seule fois</span></h2>
                <p class="mx-auto mt-5 max-w-xl text-lg text-ink-500">Choisissez votre formule et écrivez-nous sur WhatsApp : nous préparons votre invitation avec vous, puis vous l'envoyez à vos invités.</p>
            </div>

            <div class="mt-16 grid gap-6 lg:grid-cols-3">
                @foreach ($plans as $i => $plan)
                    <article @class([
                        'reveal relative flex flex-col rounded-[1.75rem] p-8 sm:p-9',
                        'pattern-lattice bg-ink-900 text-ivory-50 shadow-lift ring-1 ring-gold-500/40 lg:-my-4 lg:py-12' => $plan->isHighlighted(),
                        'border border-ivory-200 bg-white shadow-soft' => ! $plan->isHighlighted(),
                    ]) style="--delay:{{ $i * .1 }}s">
                        @if ($plan->isHighlighted())
                            <span class="absolute -top-3 left-8 rounded-full bg-gradient-to-r from-gold-300 to-gold-500 px-3 py-1 text-[0.65rem] font-bold uppercase tracking-[0.16em] text-ink-900">Le plus choisi</span>
                        @endif
                        <p @class(['text-xs font-bold uppercase tracking-[0.22em]', 'text-gold-300' => $plan->isHighlighted(), 'text-gold-600' => ! $plan->isHighlighted()])>{{ $plan->label() }}</p>
                        <p class="mt-4 font-serif text-5xl font-medium sm:text-6xl">{{ number_format($plan->price(), 0, ',', ' ') }} <span class="text-xl opacity-60">FCFA</span></p>
                        <p @class(['mt-2', 'text-ivory-200/70' => $plan->isHighlighted(), 'text-ink-500' => ! $plan->isHighlighted()])>{{ $plan->tagline() }}</p>
                        <ul class="mt-8 flex-1 space-y-3.5">
                            @foreach ($plan->features() as $feature)
                                <li class="flex gap-3">
                                    <svg @class(['mt-1 h-4 w-4 shrink-0', 'text-gold-300' => $plan->isHighlighted(), 'text-gold-600' => ! $plan->isHighlighted()]) viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                                    <span @class(['text-ivory-100/90' => $plan->isHighlighted(), 'text-ink-600' => ! $plan->isHighlighted()])>{{ $feature }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <a href="https://wa.me/{{ config('ouiday.contact_whatsapp') }}?text={{ rawurlencode("Bonjour OuiDay ! Je souhaite la formule {$plan->label()} pour mon invitation de mariage.") }}" target="_blank" rel="noopener" @class([
                            'mt-10 inline-flex items-center justify-center rounded-full px-6 py-3.5 text-sm font-semibold transition',
                            'bg-gradient-to-r from-gold-300 to-gold-500 text-ink-900 hover:brightness-110' => $plan->isHighlighted(),
                            'bg-ink-900 text-ivory-50 hover:bg-ink-800' => ! $plan->isHighlighted(),
                        ])>Choisir {{ $plan->label() }}</a>
                    </article>
                @endforeach
            </div>

            <p class="reveal mt-10 text-center text-sm text-ink-500">
                Une question ? <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="font-semibold text-gold-700 underline-offset-4 hover:underline">Écrivez-nous sur WhatsApp</a>
            </p>
        </section>

        {{-- ================= Questions fréquentes ================= --}}
        <section id="faq" class="scroll-mt-20 mx-auto max-w-3xl px-5 py-24 sm:px-8 lg:py-32">
            <div class="reveal text-center">
                <p class="eyebrow">Questions fréquentes</p>
                <h2 class="mt-4 font-serif text-4xl font-medium leading-tight text-ink-900 sm:text-[3.4rem]">Vous vous <span class="italic text-gold-600">demandez</span>…</h2>
            </div>

            <div class="reveal mt-12 divide-y divide-ivory-200 rounded-3xl border border-ivory-200 bg-white px-6 shadow-soft sm:px-8">
                @foreach ($faq as $i => [$question, $answer])
                    <details class="lp-faq group py-1" @if ($i === 0) open @endif>
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-6 py-5 font-serif text-xl text-ink-900 sm:text-[1.35rem]">
                            {{ $question }}
                            <span class="lp-faq-icon flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-gold-300 text-gold-600 transition duration-300">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 4a1 1 0 0 1 1 1v4h4a1 1 0 1 1 0 2h-4v4a1 1 0 1 1-2 0v-4H5a1 1 0 1 1 0-2h4V5a1 1 0 0 1 1-1Z"/></svg>
                            </span>
                        </summary>
                        <p class="pb-6 pr-10 leading-relaxed text-ink-500">{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </section>

        {{-- ================= Appel à l'action final ================= --}}
        <section class="px-5 pb-24 sm:px-8 lg:pb-32">
            <div class="reveal pattern-lattice relative mx-auto max-w-6xl overflow-hidden rounded-[2rem] bg-ink-900 px-6 py-16 text-center text-ivory-50 shadow-lift sm:px-12 sm:py-20">
                <div class="lp-kente absolute inset-x-0 top-0 h-2"></div>
                <div class="pointer-events-none absolute -left-24 -top-24 h-80 w-80 rounded-full bg-gold-500/25 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-32 -right-20 h-96 w-96 rounded-full bg-[#1E6B47]/30 blur-3xl"></div>

                <x-application-logo class="relative mx-auto h-12 w-auto text-gold-300" />
                <h2 class="relative mx-auto mt-6 max-w-3xl font-serif text-4xl font-medium leading-tight sm:text-6xl">Fini les cartes imprimées <span class="lp-gold-text italic">et les surprises</span> le&nbsp;jour&nbsp;J</h2>
                <p class="relative mx-auto mt-6 max-w-xl text-lg text-ivory-200/75">Écrivez-nous sur WhatsApp : nous préparons votre invitation avec vous, et vous l'envoyez à vos invités en quelques minutes.</p>
                <div class="relative mt-10 flex flex-col justify-center gap-3 sm:flex-row">
                    <a href="{{ $demoUrl }}" class="inline-flex items-center justify-center gap-2.5 rounded-full bg-gradient-to-r from-gold-300 via-gold-400 to-gold-500 px-8 py-4 text-base font-semibold text-ink-900 shadow-xl shadow-gold-500/25 transition hover:brightness-110">
                        Voir une invitation
                    </a>
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2.5 rounded-full border border-ivory-50/20 px-8 py-4 text-base font-semibold text-ivory-50 transition hover:border-gold-300 hover:text-gold-200">
                        @include('partials.whatsapp-icon', ['class' => 'h-5 w-5'])
                        Discuter sur WhatsApp
                    </a>
                </div>
            </div>
        </section>

        {{-- ================= Pied de page ================= --}}
        <footer class="border-t border-ivory-200">
            <div class="mx-auto grid max-w-7xl gap-10 px-5 py-14 sm:px-8 md:grid-cols-[1.4fr_1fr_1fr]">
                <div>
                    <x-brand />
                    <p class="mt-4 max-w-sm text-sm leading-relaxed text-ink-500">Invitations de mariage numériques, envoyées sur WhatsApp, avec le suivi des réponses et l'accueil des invités le jour J.</p>
                </div>
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-ink-400">Découvrir</p>
                    <ul class="mt-4 space-y-2.5 text-sm text-ink-600">
                        <li><a href="#fonctionnalites" class="transition hover:text-gold-700">Fonctionnalités</a></li>
                        <li><a href="#jour-j" class="transition hover:text-gold-700">Le jour J</a></li>
                        <li><a href="#themes" class="transition hover:text-gold-700">Thèmes</a></li>
                        <li><a href="#tarifs" class="transition hover:text-gold-700">Tarifs</a></li>
                        <li><a href="#faq" class="transition hover:text-gold-700">Questions fréquentes</a></li>
                    </ul>
                </div>
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-ink-400">Contact</p>
                    <ul class="mt-4 space-y-2.5 text-sm text-ink-600">
                        <li><a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="transition hover:text-gold-700">WhatsApp</a></li>
                        <li><a href="{{ route('login') }}" class="transition hover:text-gold-700">Espace des mariés</a></li>
                        <li>Lomé, Togo</li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-ivory-200">
                <p class="mx-auto max-w-7xl px-5 py-6 text-center text-xs text-ink-400 sm:px-8 sm:text-left">© {{ date('Y') }} OuiDay · Fait avec amour à Lomé, Togo</p>
            </div>
        </footer>

        {{-- Bouton WhatsApp flottant (mobile). --}}
        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" aria-label="Commander sur WhatsApp"
           class="fixed bottom-5 right-5 z-40 flex h-14 w-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-xl shadow-black/25 transition hover:scale-105 sm:hidden">
            @include('partials.whatsapp-icon', ['class' => 'h-7 w-7'])
        </a>

        {{-- Apparition des sections au défilement. --}}
        <script>
            (() => {
                const items = document.querySelectorAll('.reveal');
                if (!('IntersectionObserver' in window)) {
                    items.forEach((el) => el.classList.add('is-visible'));
                    return;
                }
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-visible');
                            observer.unobserve(entry.target);
                        }
                    });
                }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
                items.forEach((el) => observer.observe(el));
            })();
        </script>
    </body>
</html>
