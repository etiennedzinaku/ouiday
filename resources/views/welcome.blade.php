{{--
    Page d'accueil publique de OuiDay (landing page), direction « faire-part
    de luxe » : papier ivoire, encre, or en petites touches, vraies photos.

    Elle doit vendre en quelques secondes, sur un téléphone en 3G : photos
    servies à la bonne taille (srcset), une vraie invitation à toucher dans
    le téléphone de l'ouverture (ordinateur), une barre d'action fixe en bas
    sur téléphone. Animations légères, coupées si l'utilisateur le demande.
--}}
@php
    use App\Enums\WeddingTheme;

    $whatsappUrl = 'https://wa.me/'.config('ouiday.contact_whatsapp').'?text='
        .rawurlencode('Bonjour OuiDay ! Je souhaite une invitation de mariage numérique.');

    $demoUrl = route('invitation.show', config('ouiday.demo_tokens.royal_kente'));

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

    /*
     | Photos libres de droits (licence Unsplash), hébergées sur OuiDay en
     | WebP (public/images/accueil), en 4 tailles : chaque écran charge la
     | sienne. Les visages et les tenues sont africains : la page doit
     | ressembler aux mariés qui la visitent.
     */
    $photos = [
        'hero' => ['ouverture', 'Les mariés enlacés sous un arbre, le jour de leur mariage'],
        'traditional' => ['traditions', 'Couple en tenue traditionnelle le jour de leur mariage'],
        'phone' => ['invitee', 'Une invitée en robe wax sourit en regardant son téléphone'],
        'party' => ['fete', 'Invités qui dansent avec des cierges magiques lors d\'une soirée de mariage'],
        'rings' => ['alliances', 'Les mains des mariés et leurs alliances'],
    ];
    $photoWidths = [480, 800, 1200, 1800];
    $photo = function (string $key, int $width) use ($photos, $photoWidths) {
        $size = collect($photoWidths)->first(fn ($w) => $w >= $width) ?? end($photoWidths);

        return asset("images/accueil/{$photos[$key][0]}-{$size}.webp");
    };
    $srcset = fn (string $key) => collect($photoWidths)->map(fn ($w) => asset("images/accueil/{$photos[$key][0]}-{$w}.webp")." {$w}w")->join(', ');

    $includes = [
        ['envelope', 'Une invitation à son nom', '« Pour Tonton Komi », « Pour Famille Mensah » : chaque invité ouvre son enveloppe, votre histoire, vos photos et votre musique.'],
        ['check', 'Une réponse en un geste', 'Il confirme, indique ses accompagnants dans la limite que vous fixez, et vous laisse un mot.'],
        ['calendar', 'Le programme de chacun', 'La dot, la mairie, l\'église, la réception : chaque invité ne voit que ses moments, avec l\'itinéraire.'],
        ['chart', 'Les réponses en direct', 'Qui a ouvert, qui vient, avec qui. Relances WhatsApp en série et export Excel pour le traiteur.'],
        ['live', 'Suivre en direct', 'Vos proches de la diaspora suivent la cérémonie sur Zoom ou YouTube, depuis leur invitation.'],
        ['heart', 'Livre d\'or et album', 'Les mots doux de vos invités, puis leurs photos de la fête, rassemblées dans votre album.'],
    ];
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

        {{-- La photo d'ouverture arrive en premier. --}}
        <link rel="preload" as="image" href="{{ $photo('hero', 1200) }}" imagesrcset="{{ $srcset('hero') }}" imagesizes="(min-width: 1024px) 48vw, 100vw">

        {{-- Polices d'écriture des thèmes, pour les aperçus. --}}
        @include('partials.fonts', ['set' => 'picker'])

        <script>document.documentElement.classList.add('js')</script>
    </head>
    <body class="bg-[#FBF8F2] font-sans text-ink-800 antialiased">

        {{-- ================= En-tête ================= --}}
        {{-- Le menu mobile est hors de l'en-tête : le flou de l'en-tête (backdrop-filter) le limiterait sinon à la hauteur de la barre. --}}
        <div x-data="{ scrolled: false, open: false }"
             x-init="scrolled = window.scrollY > 16"
             @scroll.window.passive="scrolled = window.scrollY > 16"
             @keydown.escape.window="open = false"
             x-effect="document.documentElement.classList.toggle('overflow-hidden', open)">
        <header :class="scrolled ? 'bg-[#FBF8F2]/90 shadow-[0_1px_0_rgba(28,23,20,.08)] backdrop-blur-md' : 'bg-transparent'"
                class="fixed inset-x-0 top-0 z-50 transition-colors duration-300">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-2 px-4 min-[360px]:gap-3 min-[360px]:px-5 sm:h-20 sm:gap-6 sm:px-8">
                <a href="{{ route('home') }}" aria-label="OuiDay, accueil"><x-brand /></a>

                <nav class="hidden items-center gap-9 text-[0.95rem] text-ink-600 lg:flex" aria-label="Sections">
                    <a href="#comment" class="transition hover:text-ink-900">Comment ça marche</a>
                    <a href="#jour-j" class="transition hover:text-ink-900">Le jour J</a>
                    <a href="#themes" class="transition hover:text-ink-900">Thèmes</a>
                    <a href="#tarifs" class="transition hover:text-ink-900">Tarifs</a>
                    <a href="#faq" class="transition hover:text-ink-900">Questions</a>
                </nav>

                <div class="flex items-center gap-1 sm:gap-2">
                    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full border border-ink-900/15 px-3.5 py-2 text-sm font-semibold text-ink-800 transition hover:border-ink-900/40 hover:text-ink-900 sm:border-transparent sm:px-3 sm:text-[0.95rem] sm:font-normal sm:text-ink-600">
                        <svg class="hidden h-4 w-4 min-[360px]:block sm:hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="8" r="3.6"/><path stroke-linecap="round" d="M4.8 20c.9-3.6 3.8-5.6 7.2-5.6s6.3 2 7.2 5.6"/></svg>
                        @auth Mon espace @else <span class="sm:hidden">Connexion</span><span class="hidden sm:inline">Se connecter</span> @endauth
                    </a>
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="hidden items-center gap-2 rounded-full bg-ink-900 px-5 py-2.5 text-sm font-semibold text-ivory-50 transition hover:bg-ink-700 sm:inline-flex">
                        @include('partials.whatsapp-icon', ['class' => 'h-4 w-4'])
                        Créer mon invitation
                    </a>
                    <button type="button" @click="open = true" :aria-expanded="open" aria-controls="menu-mobile" aria-label="Ouvrir le menu" class="flex h-11 w-11 items-center justify-center rounded-full text-ink-900 lg:hidden">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" d="M4 8h16M4 16h16"/></svg>
                    </button>
                </div>
            </div>
        </header>

            {{-- Menu mobile plein écran. --}}
            <div id="menu-mobile" x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-[60] overflow-y-auto flex flex-col bg-[#FBF8F2] px-6 pb-8 pt-4 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu">
                <div class="flex h-12 items-center justify-between">
                    <x-brand />
                    <button type="button" @click="open = false" aria-label="Fermer le menu" class="flex h-11 w-11 items-center justify-center rounded-full text-ink-900">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
                    </button>
                </div>
                <nav class="mt-10 flex flex-col" @click="open = false" aria-label="Sections">
                    @foreach (['#comment' => 'Comment ça marche', '#jour-j' => 'Le jour J', '#themes' => 'Thèmes', '#tarifs' => 'Tarifs', '#faq' => 'Questions'] as $href => $label)
                        <a href="{{ $href }}" class="border-b border-ink-900/10 py-4 font-serif text-[2rem] leading-none text-ink-900">{{ $label }}</a>
                    @endforeach
                </nav>
                <div class="mt-auto grid gap-3">
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="flex items-center justify-center gap-2 rounded-full bg-ink-900 py-4 text-base font-semibold text-ivory-50">
                        @include('partials.whatsapp-icon', ['class' => 'h-5 w-5'])
                        Créer mon invitation
                    </a>
                    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="rounded-full border border-ink-900/15 py-4 text-center text-base font-semibold text-ink-900">{{ auth()->check() ? 'Mon espace' : 'Se connecter' }}</a>
                </div>
            </div>
        </div>

        <main>
            {{-- ================= Ouverture ================= --}}
            <section class="relative overflow-hidden pt-24 sm:pt-28 lg:pt-32">
                <div class="mx-auto grid max-w-7xl items-center gap-12 px-5 sm:px-8 lg:grid-cols-12 lg:gap-12">
                    <div class="lx-rise lg:col-span-6 lg:pb-16">
                        <p class="flex items-center gap-3 text-[0.72rem] font-semibold uppercase tracking-[0.32em] text-gold-600">
                            <span class="h-px w-10 bg-gold-500/60"></span>
                            Invitations de mariage
                        </p>
                        <h1 class="mt-7 font-serif text-[3.1rem] font-light leading-[0.98] tracking-[-0.02em] text-ink-900 sm:text-[4.2rem] lg:text-[4rem] xl:text-[4.7rem]">
                            Dites <em class="text-gold-600">oui</em>.<br>
                            Pour l'invitation, on s'occupe de <em class="text-gold-600">tout</em>.
                        </h1>
                        <p class="mt-7 max-w-lg text-lg leading-relaxed text-ink-600">
                            Une invitation animée, au nom de chaque invité, envoyée sur WhatsApp.
                            Vos proches confirment en un geste, et le jour J, seuls vos invités entrent.
                        </p>

                        <div class="mt-9 flex flex-col gap-3 sm:flex-row sm:items-center">
                            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="group inline-flex items-center justify-center gap-3 rounded-full bg-ink-900 px-7 py-4 text-base font-semibold text-ivory-50 shadow-[0_18px_40px_-18px_rgba(28,23,20,.6)] transition hover:bg-ink-700">
                                @include('partials.whatsapp-icon', ['class' => 'h-5 w-5 text-[#7FE3A6]'])
                                Créer mon invitation
                            </a>
                            <a href="{{ $demoUrl }}" class="group inline-flex items-center justify-center gap-2 rounded-full border border-ink-900/15 px-7 py-4 text-base font-semibold text-ink-900 transition hover:border-ink-900/40">
                                Voir une vraie invitation
                                <span class="transition group-hover:translate-x-1" aria-hidden="true">→</span>
                            </a>
                        </div>
                        <p class="mt-4 text-sm text-ink-400">Vous nous écrivez sur WhatsApp, nous préparons tout avec vous.</p>

                        <ul class="mt-10 flex max-w-lg flex-wrap gap-x-7 gap-y-3 border-t border-ink-900/10 pt-6 text-sm text-ink-600">
                            @foreach (['Sans application', 'Sur WhatsApp', 'Billet QR', 'Clé en main'] as $point)
                                <li class="flex items-center gap-2">
                                    <svg class="h-3.5 w-3.5 shrink-0 text-gold-500" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true"><path d="M6 0 7.4 4.6 12 6 7.4 7.4 6 12 4.6 7.4 0 6 4.6 4.6Z"/></svg>
                                    {{ $point }}
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    {{-- Photo + vraie invitation à toucher dans le téléphone. --}}
                    <div class="relative lg:col-span-6 lg:pb-16">
                        <figure class="lx-rise relative ml-auto h-[26rem] overflow-hidden rounded-[2rem] sm:h-[34rem] lg:h-[40rem] lg:w-[88%] lg:rounded-[2.5rem]" style="--delay:.1s">
                            <img src="{{ $photo('hero', 1200) }}" srcset="{{ $srcset('hero') }}" sizes="(min-width: 1024px) 48vw, 100vw"
                                 alt="{{ $photos['hero'][1] }}" class="lx-zoom h-full w-full object-cover object-[78%_center] sm:object-[62%_center]" fetchpriority="high" decoding="async">
                            <div class="absolute inset-0 bg-gradient-to-t from-ink-900/55 via-transparent to-transparent"></div>
                            <figcaption class="absolute bottom-5 right-6 hidden text-right sm:block font-serif text-xl italic text-ivory-50/90 lg:bottom-8 lg:right-8 lg:text-2xl">
                                « Le plus beau jour, <br class="hidden sm:inline">sans le casse-tête. »
                            </figcaption>
                        </figure>

                        {{-- Téléphone : la vraie démo, chargée sur ordinateur ; un aperçu à toucher sur téléphone. --}}
                        <div class="lx-rise absolute -bottom-10 left-3 w-[7.5rem] sm:left-8 sm:w-[11rem] lg:-left-6 lg:bottom-6 lg:w-[15.5rem] xl:w-[16.5rem]" style="--delay:.35s">
                            <div class="relative rounded-[2.4rem] bg-ink-900 p-2 shadow-[0_40px_80px_-30px_rgba(28,23,20,.75)] ring-1 ring-black/10 lg:rounded-[3rem] lg:p-2.5">
                                <div class="absolute left-1/2 top-3 z-10 h-4 w-16 -translate-x-1/2 rounded-full bg-ink-900 lg:top-4 lg:h-6 lg:w-24"></div>
                                <div class="relative aspect-[9/19] overflow-hidden rounded-[2rem] bg-[#0B2E24] lg:rounded-[2.5rem]" data-live-phone data-src="{{ $demoUrl }}">
                                    {{-- Aperçu (et lien) en attendant l'invitation, ou sur petit écran. --}}
                                    <a href="{{ $demoUrl }}" class="absolute inset-0 flex flex-col items-center justify-center bg-[#0B2E24] px-4 text-center" data-live-cover>
                                        <span class="absolute inset-x-0 top-0 h-2 bg-[repeating-linear-gradient(90deg,#D9AE45_0_10px,#1A1208_10px_13px,#1E6B47_13px_23px,#1A1208_23px_26px,#B5532A_26px_36px,#1A1208_36px_39px)]"></span>
                                        <span class="text-[0.5rem] font-semibold uppercase tracking-[0.3em] text-[#F0D27E] lg:text-[0.6rem]">Pour Famille Mensah</span>
                                        <span class="mt-3 font-['Great_Vibes'] text-[1.6rem] leading-none text-[#F0D27E] lg:text-[2.6rem]">{{ $demoCouple ?? 'Kossi & Ella' }}</span>
                                        <span class="mt-3 rounded-full border border-[#F0D27E]/40 px-3 py-1 text-[0.45rem] font-semibold uppercase tracking-[0.2em] text-[#F0D27E] lg:text-[0.55rem]">Ouvrir l'invitation</span>
                                    </a>
                                </div>
                            </div>
                            <p class="mt-4 hidden items-center gap-2 text-sm text-ink-600 lg:flex">
                                <svg class="h-5 w-5 -rotate-12 text-gold-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="M20 16c-4 1-9 0-12-4"/><path d="m8 7 0 5 5 0"/></svg>
                                <span><strong class="font-semibold text-ink-900">Touchez-la :</strong> c'est une vraie invitation.</span>
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- ================= Comment ça marche ================= --}}
            <section id="comment" class="scroll-mt-20 pb-24 pt-32 sm:pb-32 lg:pt-24">
                <div class="mx-auto grid max-w-7xl gap-14 px-5 sm:px-8 lg:grid-cols-12 lg:gap-16">
                    <div class="lg:col-span-5">
                        <div class="lx-reveal lg:sticky lg:top-28">
                            <p class="text-[0.72rem] font-semibold uppercase tracking-[0.32em] text-gold-600">Comment ça marche</p>
                            <h2 class="mt-5 font-serif text-5xl font-light leading-[1.02] tracking-tight text-ink-900 sm:text-6xl">Trois étapes. <em class="text-gold-600">Zéro</em> stress.</h2>
                            <figure class="mt-10 hidden overflow-hidden rounded-[2rem] lg:block">
                                <img src="{{ $photo('phone', 800) }}" srcset="{{ $srcset('phone') }}" sizes="40vw" alt="{{ $photos['phone'][1] }}" class="aspect-[4/5] w-full object-cover object-[50%_30%]" loading="lazy" decoding="async">
                            </figure>
                        </div>
                    </div>

                    <ol class="lg:col-span-7 lg:pt-24">
                        @foreach ([
                            ['Vous nous écrivez', 'Sur WhatsApp : vos prénoms, la date, vos moments (dot, mairie, église, réception), votre liste d\'invités. Une photo de la liste papier suffit.', 'Le jour même'],
                            ['Nous préparons votre invitation', 'Votre histoire, vos photos, votre musique, dans le thème et les couleurs de votre choix. Vous validez, nous ajustons.', 'En 24 à 48 h'],
                            ['Vous l\'envoyez, ils répondent', 'Chaque invité reçoit son lien sur WhatsApp, à son nom. Vous suivez les réponses en direct, et le jour J, votre équipe scanne les billets.', 'Jusqu\'au jour J'],
                        ] as $i => [$title, $text, $when])
                            <li class="lx-reveal group grid grid-cols-[auto_1fr] gap-x-6 border-t border-ink-900/10 py-10 first:border-t-0 first:pt-0 sm:gap-x-10" style="--delay:{{ $i * .08 }}s">
                                <span class="font-serif text-6xl font-light italic leading-none text-gold-500/70 sm:text-7xl">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-[0.22em] text-ink-400">{{ $when }}</p>
                                    <h3 class="mt-2 font-serif text-3xl text-ink-900 sm:text-4xl">{{ $title }}</h3>
                                    <p class="mt-3 max-w-xl text-lg leading-relaxed text-ink-600">{{ $text }}</p>
                                    @if ($i === 2)
                                        {{-- Ce que reçoit l'invité sur WhatsApp. --}}
                                        <div class="mt-6 max-w-sm rounded-2xl rounded-tl-sm bg-[#DCF8C6] p-2 shadow-[0_18px_40px_-24px_rgba(28,23,20,.45)]">
                                            @if ($demoPreview)
                                                <img src="{{ $demoPreview }}" alt="Aperçu WhatsApp d'une invitation OuiDay" width="1200" height="630" loading="lazy" decoding="async" class="w-full rounded-xl">
                                            @endif
                                            <p class="px-2 pt-2 text-sm font-semibold text-ink-900">{{ $demoCouple ?? 'Kossi & Ella' }} vous invitent à leur mariage</p>
                                            <p class="px-2 text-xs text-ink-500">Invitation personnelle pour Famille Mensah</p>
                                            <p class="px-2 pb-1 text-right text-[0.65rem] text-ink-400">10:42</p>
                                        </div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                        <li class="lx-reveal mt-2 overflow-hidden rounded-[2rem] lg:hidden">
                            <img src="{{ $photo('phone', 800) }}" srcset="{{ $srcset('phone') }}" sizes="100vw" alt="{{ $photos['phone'][1] }}" class="aspect-[4/3] w-full object-cover object-[50%_25%]" loading="lazy" decoding="async">
                        </li>
                    </ol>
                </div>
            </section>

            {{-- ================= Tout est inclus ================= --}}
            <section class="bg-white py-24 sm:py-32">
                <div class="mx-auto max-w-7xl px-5 sm:px-8">
                    <div class="lx-reveal flex flex-col justify-between gap-8 lg:flex-row lg:items-end">
                        <div>
                            <p class="text-[0.72rem] font-semibold uppercase tracking-[0.32em] text-gold-600">Tout est inclus</p>
                            <h2 class="mt-5 max-w-2xl font-serif text-5xl font-light leading-[1.02] tracking-tight text-ink-900 sm:text-6xl">De l'envoi <em class="text-gold-600">jusqu'au</em> dernier invité.</h2>
                        </div>
                        <a href="{{ $demoUrl }}" class="group inline-flex items-center gap-2 self-start text-base font-semibold text-ink-900 underline decoration-gold-400 decoration-2 underline-offset-8 lg:self-auto">
                            Ouvrir l'invitation d'exemple
                            <span class="transition group-hover:translate-x-1" aria-hidden="true">→</span>
                        </a>
                    </div>

                    <div class="mt-16 grid gap-px overflow-hidden rounded-[2rem] bg-ink-900/10 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($includes as $i => [$icon, $title, $text])
                            <article class="lx-reveal bg-white p-8 sm:p-10" style="--delay:{{ ($i % 3) * .06 }}s">
                                <span class="flex h-12 w-12 items-center justify-center rounded-full border border-gold-400/50 text-gold-600">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        @switch($icon)
                                            @case('envelope') <rect x="3" y="5.5" width="18" height="13" rx="2"/><path d="m3.5 7 8.5 6 8.5-6"/> @break
                                            @case('check') <circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.8 2.8L16.5 9.5"/> @break
                                            @case('calendar') <rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/> @break
                                            @case('chart') <path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/> @break
                                            @case('live') <rect x="3" y="6" width="13" height="12" rx="2"/><path d="m16 10.5 5-3v9l-5-3"/> @break
                                            @case('heart') <path d="M12 20s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.4a4.3 4.3 0 0 1 7.5 2.4C19.5 15.4 12 20 12 20Z"/> @break
                                        @endswitch
                                    </svg>
                                </span>
                                <h3 class="mt-6 font-serif text-[1.75rem] leading-tight text-ink-900">{{ $title }}</h3>
                                <p class="mt-3 leading-relaxed text-ink-600">{{ $text }}</p>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- ================= Le jour J ================= --}}
            <section id="jour-j" class="scroll-mt-20 bg-ink-900 py-24 text-ivory-50 sm:py-32">
                <div class="mx-auto grid max-w-7xl items-center gap-14 px-5 sm:px-8 lg:grid-cols-2 lg:gap-20">
                    <div class="lx-reveal relative order-2 lg:order-1">
                        <figure class="overflow-hidden rounded-[2rem]">
                            <img src="{{ $photo('party', 1200) }}" srcset="{{ $srcset('party') }}" sizes="(min-width: 1024px) 45vw, 100vw" alt="{{ $photos['party'][1] }}" class="aspect-[4/5] w-full object-cover sm:aspect-[5/4] lg:aspect-[4/5]" loading="lazy" decoding="async">
                        </figure>
                        {{-- Écran de l'accueil quand le billet est valide. --}}
                        <div class="absolute -bottom-8 right-4 w-56 rounded-3xl bg-sage-500 p-5 text-center text-white shadow-2xl shadow-black/40 sm:right-8 sm:w-64">
                            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-white/20">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
                            </span>
                            <p class="mt-3 text-[0.65rem] font-semibold uppercase tracking-[0.28em] text-white/80">Bienvenue</p>
                            <p class="mt-1 font-serif text-2xl">Famille Mensah</p>
                            <p class="mt-1 text-sm text-white/85">3 personnes · Table Baobab</p>
                        </div>
                    </div>

                    <div class="lx-reveal order-1 lg:order-2">
                        <p class="text-[0.72rem] font-semibold uppercase tracking-[0.32em] text-gold-300">Le jour J</p>
                        <h2 class="mt-5 font-serif text-5xl font-light leading-[1.02] tracking-tight sm:text-6xl">À l'entrée, <em class="text-gold-300">seuls vos invités</em> passent.</h2>
                        <p class="mt-6 max-w-lg text-lg leading-relaxed text-ivory-200/75">Plus de cousin avec une liste papier à la porte. Chaque invité confirmé reçoit son billet, et votre équipe le scanne avec un simple téléphone.</p>
                        <ol class="mt-10 space-y-6">
                            @foreach ([
                                ['Le billet', 'Un QR code unique, avec le nombre de personnes attendues. Aussi en PDF.'],
                                ['Le scan', 'Lien d\'accueil et code PIN : plusieurs téléphones scannent en même temps, même sans réseau.'],
                                ['Le verdict', 'Écran vert, bienvenue. Écran rouge, billet invalide ou déjà utilisé.'],
                            ] as $i => [$title, $text])
                                <li class="flex gap-5">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-gold-300/40 font-serif text-lg italic text-gold-200">{{ $i + 1 }}</span>
                                    <div>
                                        <h3 class="font-semibold text-ivory-50">{{ $title }}</h3>
                                        <p class="mt-1 text-ivory-200/70">{{ $text }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </div>
            </section>

            {{-- ================= Thèmes ================= --}}
            <section id="themes" class="scroll-mt-20 overflow-hidden py-24 sm:py-32" x-data="{ scroll(direction) { $refs.rail.scrollBy({ left: direction * $refs.rail.clientWidth * .8, behavior: 'smooth' }) } }">
                <div class="mx-auto max-w-7xl px-5 sm:px-8">
                    <div class="lx-reveal flex flex-col justify-between gap-8 sm:flex-row sm:items-end">
                        <div>
                            <p class="text-[0.72rem] font-semibold uppercase tracking-[0.32em] text-gold-600">{{ count($themes) }} univers, vos couleurs</p>
                            <h2 class="mt-5 max-w-2xl font-serif text-5xl font-light leading-[1.02] tracking-tight text-ink-900 sm:text-6xl">Un style qui vous <em class="text-gold-600">ressemble</em>.</h2>
                            <p class="mt-5 max-w-xl text-lg text-ink-600">Kente, wax, bogolan, adinkra, chic, minimaliste ou en bord de mer. Touchez une carte pour ouvrir une vraie invitation.</p>
                        </div>
                        <div class="hidden gap-2 sm:flex">
                            <button type="button" @click="scroll(-1)" class="flex h-12 w-12 items-center justify-center rounded-full border border-ink-900/15 text-ink-900 transition hover:border-ink-900/40" aria-label="Thèmes précédents">←</button>
                            <button type="button" @click="scroll(1)" class="flex h-12 w-12 items-center justify-center rounded-full border border-ink-900/15 text-ink-900 transition hover:border-ink-900/40" aria-label="Thèmes suivants">→</button>
                        </div>
                    </div>
                </div>

                <div x-ref="rail" class="lx-rail mt-12 flex snap-x snap-mandatory scroll-px-5 sm:scroll-px-8 xl:scroll-px-[calc(50vw_-_38rem)] gap-5 overflow-x-auto scroll-smooth px-5 pb-6 sm:px-8 xl:px-[calc(50vw_-_38rem)]">
                    @foreach ($themes as $theme)
                        @php
                            $p = $theme->preview();
                            [$groom, $bride] = $demoCouples[$theme->value] ?? ['K', 'E'];
                        @endphp
                        <a href="{{ $theme->demoUrl() ?? '#tarifs' }}" class="group w-[15.5rem] shrink-0 snap-start sm:w-[17rem]">
                            <div class="relative flex aspect-[3/4] flex-col items-center justify-center overflow-hidden rounded-[1.75rem] p-6 text-center shadow-[0_24px_50px_-30px_rgba(28,23,20,.5)] transition duration-500 group-hover:-translate-y-1" style="background: {{ $p['bg'] }}">
                                <span class="absolute inset-x-0 top-0 h-2" style="background: {{ $p['band'] }}"></span>
                                <span class="absolute inset-3 rounded-[1.25rem] border" style="border-color: {{ $p['fg'] }}33"></span>
                                <p class="text-[0.6rem] font-semibold uppercase tracking-[0.3em]" style="color: {{ $p['fg'] }}; opacity: .7">Mariage de</p>
                                <p class="mt-3 text-4xl leading-tight" style="font-family: {{ $p['font'] }}; color: {{ $p['fg'] }}">{{ $groom }} &amp; {{ $bride }}</p>
                                <p class="mt-6 rounded-full border px-4 py-1.5 text-[0.6rem] font-semibold uppercase tracking-[0.2em] opacity-0 transition group-hover:opacity-100 group-focus-visible:opacity-100" style="color: {{ $p['fg'] }}; border-color: {{ $p['fg'] }}55">Voir la démo</p>
                            </div>
                            <h3 class="mt-4 font-serif text-2xl text-ink-900">{{ $theme->label() }}</h3>
                            <p class="mt-1 text-sm leading-relaxed text-ink-500">{{ $theme->description() }}</p>
                        </a>
                    @endforeach
                </div>
                <p class="mt-2 px-5 text-sm text-ink-400 sm:hidden">Faites glisser pour voir les {{ count($themes) }} thèmes →</p>
            </section>

            {{-- ================= Vos traditions ================= --}}
            <section class="bg-white py-24 sm:py-32" aria-label="Vos traditions">
                <div class="mx-auto grid max-w-7xl items-center gap-12 px-5 sm:px-8 lg:grid-cols-12 lg:gap-16">
                    <figure class="lx-reveal overflow-hidden rounded-[2rem] lg:col-span-7">
                        <img src="{{ $photo('traditional', 1400) }}" srcset="{{ $srcset('traditional') }}" sizes="(min-width: 1024px) 55vw, 100vw" alt="{{ $photos['traditional'][1] }}" class="aspect-[4/3] w-full object-cover object-[50%_30%]" loading="lazy" decoding="async">
                    </figure>
                    <div class="lx-reveal lg:col-span-5" style="--delay:.1s">
                        <svg class="h-10 w-10 text-gold-400" viewBox="0 0 40 40" fill="currentColor" aria-hidden="true"><path d="M8 30c-3 0-5-2.4-5-6 0-6 4-12 10-15l1.4 2C10 14 8 17 8 20c3 0 6 2 6 5s-2.5 5-6 5Zm18 0c-3 0-5-2.4-5-6 0-6 4-12 10-15l1.4 2C28 14 26 17 26 20c3 0 6 2 6 5s-2.5 5-6 5Z"/></svg>
                        <p class="mt-6 font-serif text-4xl font-light italic leading-tight text-ink-900 sm:text-5xl">Du wax au kente, de la dot à la réception : vos traditions, à votre image.</p>
                        <p class="mt-6 text-lg leading-relaxed text-ink-600">Chaque thème se règle à vos couleurs, en français ou en anglais pour vos invités de la diaspora, avec le mot d'accueil dans votre langue.</p>
                    </div>
                </div>
            </section>

            {{-- ================= Tarifs ================= --}}
            <section id="tarifs" class="scroll-mt-20 py-24 sm:py-32">
                <div class="mx-auto max-w-7xl px-5 sm:px-8">
                    <div class="lx-reveal mx-auto max-w-2xl text-center">
                        <p class="text-[0.72rem] font-semibold uppercase tracking-[0.32em] text-gold-600">Tarifs</p>
                        <h2 class="mt-5 font-serif text-5xl font-light leading-[1.02] tracking-tight text-ink-900 sm:text-6xl">Un prix clair, <em class="text-gold-600">payé une seule fois</em>.</h2>
                        <p class="mt-5 text-lg text-ink-600">Choisissez votre formule et écrivez-nous sur WhatsApp : nous préparons votre invitation avec vous.</p>
                    </div>

                    <div class="mt-16 grid gap-5 lg:grid-cols-3 lg:items-stretch">
                        @foreach ($plans as $i => $plan)
                            <article @class([
                                'lx-reveal relative flex flex-col rounded-[2rem] p-8 sm:p-10',
                                'bg-ink-900 text-ivory-50 shadow-[0_40px_80px_-40px_rgba(28,23,20,.8)]' => $plan->isHighlighted(),
                                'border border-ink-900/10 bg-white' => ! $plan->isHighlighted(),
                            ]) style="--delay:{{ $i * .08 }}s">
                                <div class="flex items-center justify-between gap-4">
                                    <p @class(['text-xs font-bold uppercase tracking-[0.24em]', 'text-gold-300' => $plan->isHighlighted(), 'text-gold-600' => ! $plan->isHighlighted()])>{{ $plan->label() }}</p>
                                    @if ($plan->isHighlighted())
                                        <span class="rounded-full border border-gold-300/40 px-3 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.18em] text-gold-200">Le plus choisi</span>
                                    @endif
                                </div>
                                <p class="mt-6 font-serif text-6xl font-light tracking-tight">{{ number_format($plan->price(), 0, ',', ' ') }} <span @class(['font-sans text-base font-medium', 'text-ivory-200/60' => $plan->isHighlighted(), 'text-ink-400' => ! $plan->isHighlighted()])>FCFA</span></p>
                                <p @class(['mt-2', 'text-ivory-200/70' => $plan->isHighlighted(), 'text-ink-500' => ! $plan->isHighlighted()])>{{ $plan->tagline() }}</p>
                                <ul @class(['mt-8 flex-1 space-y-3 border-t pt-8', 'border-ivory-50/10' => $plan->isHighlighted(), 'border-ink-900/10' => ! $plan->isHighlighted()])>
                                    @foreach ($plan->features() as $feature)
                                        <li class="flex gap-3">
                                            <svg @class(['mt-1 h-4 w-4 shrink-0', 'text-gold-300' => $plan->isHighlighted(), 'text-gold-500' => ! $plan->isHighlighted()]) viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                                            <span @class(['text-ivory-100/90' => $plan->isHighlighted(), 'text-ink-600' => ! $plan->isHighlighted()])>{{ $feature }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                                <a href="https://wa.me/{{ config('ouiday.contact_whatsapp') }}?text={{ rawurlencode("Bonjour OuiDay ! Je souhaite la formule {$plan->label()} pour mon invitation de mariage.") }}" target="_blank" rel="noopener" @class([
                                    'mt-10 inline-flex items-center justify-center gap-2 rounded-full px-6 py-4 text-sm font-semibold transition',
                                    'bg-ivory-50 text-ink-900 hover:bg-white' => $plan->isHighlighted(),
                                    'border border-ink-900/15 text-ink-900 hover:border-ink-900/40' => ! $plan->isHighlighted(),
                                ])>
                                    Choisir {{ $plan->label() }}
                                </a>
                            </article>
                        @endforeach
                    </div>
                    <p class="mt-10 text-center text-ink-600">Une question avant de choisir ? <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="font-semibold text-ink-900 underline decoration-gold-400 decoration-2 underline-offset-4">Écrivez-nous sur WhatsApp</a></p>
                </div>
            </section>

            {{-- ================= Questions fréquentes ================= --}}
            <section id="faq" class="scroll-mt-20 border-t border-ink-900/10 bg-white py-24 sm:py-32">
                <div class="mx-auto grid max-w-7xl gap-12 px-5 sm:px-8 lg:grid-cols-12">
                    <div class="lx-reveal lg:col-span-4">
                        <p class="text-[0.72rem] font-semibold uppercase tracking-[0.32em] text-gold-600">Questions fréquentes</p>
                        <h2 class="mt-5 font-serif text-5xl font-light leading-[1.02] tracking-tight text-ink-900">Vous vous <em class="text-gold-600">demandez</em>…</h2>
                        <p class="mt-5 text-ink-600">Une autre question ? Nous répondons sur WhatsApp, en général dans l'heure.</p>
                        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="mt-6 inline-flex items-center gap-2 rounded-full border border-ink-900/15 px-5 py-3 text-sm font-semibold text-ink-900 transition hover:border-ink-900/40">
                            @include('partials.whatsapp-icon', ['class' => 'h-4 w-4 text-[#25D366]'])
                            Poser ma question
                        </a>
                    </div>
                    <div class="lg:col-span-8">
                        @foreach ($faq as $i => [$question, $answer])
                            <details class="lp-faq group border-b border-ink-900/10" @if ($i === 0) open @endif>
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-6 py-6 text-left font-serif text-2xl text-ink-900">
                                    {{ $question }}
                                    <span class="lp-faq-icon flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-ink-900/15 text-ink-600 transition" aria-hidden="true">+</span>
                                </summary>
                                <p class="max-w-2xl pb-7 text-lg leading-relaxed text-ink-600">{{ $answer }}</p>
                            </details>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- ================= Appel final ================= --}}
            <section class="relative overflow-hidden bg-ink-900">
                <img src="{{ $photo('rings', 1800) }}" srcset="{{ $srcset('rings') }}" sizes="100vw" alt="{{ $photos['rings'][1] }}" class="absolute inset-0 h-full w-full object-cover opacity-55" loading="lazy" decoding="async">
                <div class="absolute inset-0 bg-gradient-to-t from-ink-900 via-ink-900/50 to-ink-900/30"></div>
                <div class="relative mx-auto max-w-4xl px-5 py-32 text-center sm:px-8 sm:py-44">
                    <h2 class="lx-reveal font-serif text-5xl font-light leading-[1.02] tracking-tight text-ivory-50 sm:text-7xl">Votre <em class="text-gold-200">oui</em> mérite une invitation à sa hauteur.</h2>
                    <p class="lx-reveal mx-auto mt-6 max-w-xl text-lg text-ivory-200/85">Écrivez-nous sur WhatsApp : nous préparons votre invitation avec vous, et vous l'envoyez à vos invités en quelques minutes.</p>
                    <div class="lx-reveal mt-10 flex flex-col justify-center gap-3 sm:flex-row">
                        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-3 rounded-full bg-ivory-50 px-8 py-4 text-base font-semibold text-ink-900 transition hover:bg-white">
                            @include('partials.whatsapp-icon', ['class' => 'h-5 w-5 text-[#1F8F55]'])
                            Créer mon invitation
                        </a>
                        <a href="{{ $demoUrl }}" class="inline-flex items-center justify-center rounded-full border border-ivory-50/30 px-8 py-4 text-base font-semibold text-ivory-50 transition hover:border-ivory-50/60">Voir une vraie invitation</a>
                    </div>
                </div>
            </section>
        </main>

        {{-- ================= Pied de page ================= --}}
        <footer class="bg-ink-900 pb-28 text-ivory-200/70 sm:pb-12">
            <div class="h-[3px] bg-[repeating-linear-gradient(90deg,#D9AE45_0_22px,#1A1208_22px_26px,#1E6B47_26px_48px,#1A1208_48px_52px,#B5532A_52px_74px,#1A1208_74px_78px)] opacity-80" aria-hidden="true"></div>
            <div class="mx-auto grid max-w-7xl gap-10 px-5 pt-14 sm:px-8 md:grid-cols-[2fr_1fr_1fr]">
                <div>
                    <x-brand dark />
                    <p class="mt-5 max-w-sm leading-relaxed">Invitations de mariage numériques, envoyées sur WhatsApp, avec le suivi des réponses et l'accueil des invités le jour J.</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.22em] text-gold-300">Découvrir</p>
                    <ul class="mt-4 space-y-2.5">
                        <li><a href="#comment" class="transition hover:text-ivory-50">Comment ça marche</a></li>
                        <li><a href="#jour-j" class="transition hover:text-ivory-50">Le jour J</a></li>
                        <li><a href="#themes" class="transition hover:text-ivory-50">Thèmes</a></li>
                        <li><a href="#tarifs" class="transition hover:text-ivory-50">Tarifs</a></li>
                        <li><a href="#faq" class="transition hover:text-ivory-50">Questions fréquentes</a></li>
                    </ul>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.22em] text-gold-300">Contact</p>
                    <ul class="mt-4 space-y-2.5">
                        <li><a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="transition hover:text-ivory-50">WhatsApp</a></li>
                        <li><a href="{{ route('login') }}" class="transition hover:text-ivory-50">Se connecter</a></li>
                        <li>Lomé, Togo</li>
                    </ul>
                </div>
            </div>
            <p class="mx-auto mt-14 max-w-7xl border-t border-ivory-50/10 px-5 pt-6 text-sm sm:px-8">© {{ date('Y') }} OuiDay · Fait avec amour à Lomé, Togo · Photos : Unsplash</p>
        </footer>

        {{-- Barre d'action fixe sur téléphone, après l'ouverture. --}}
        <div class="fixed inset-x-0 bottom-0 z-40 translate-y-full border-t border-ink-900/10 bg-[#FBF8F2]/95 px-4 pb-[max(0.75rem,env(safe-area-inset-bottom))] pt-3 backdrop-blur-md transition-transform duration-300 data-[shown]:translate-y-0 sm:hidden" data-sticky-cta>
            <div class="flex gap-2">
                <a href="{{ $demoUrl }}" class="flex-1 rounded-full border border-ink-900/15 py-3.5 text-center text-sm font-semibold text-ink-900">Voir un exemple</a>
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="flex flex-[1.4] items-center justify-center gap-2 rounded-full bg-ink-900 py-3.5 text-sm font-semibold text-ivory-50">
                    @include('partials.whatsapp-icon', ['class' => 'h-4 w-4 text-[#7FE3A6]'])
                    Créer mon invitation
                </a>
            </div>
        </div>

        <script>
            (() => {
                const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                // Apparition douce au défilement : déclenchée avant d'arriver, jamais de trou vide.
                const items = document.querySelectorAll('.lx-reveal');
                if ('IntersectionObserver' in window && !reduce) {
                    const observer = new IntersectionObserver((entries) => {
                        entries.forEach((entry) => {
                            if (entry.isIntersecting) {
                                entry.target.classList.add('is-in');
                                observer.unobserve(entry.target);
                            }
                        });
                    }, { rootMargin: '0px 0px 15% 0px', threshold: 0 });
                    items.forEach((el) => observer.observe(el));
                } else {
                    items.forEach((el) => el.classList.add('is-in'));
                }

                // Barre d'action fixe (téléphone) une fois l'ouverture passée.
                const bar = document.querySelector('[data-sticky-cta]');
                const toggleBar = () => bar && bar.toggleAttribute('data-shown', window.scrollY > window.innerHeight * 0.7);
                window.addEventListener('scroll', toggleBar, { passive: true });
                toggleBar();

                // Vraie invitation dans le téléphone de l'ouverture, sur grand écran seulement.
                const phone = document.querySelector('[data-live-phone]');
                if (phone && window.matchMedia('(min-width: 1024px)').matches) {
                    const load = () => {
                        const frame = document.createElement('iframe');
                        frame.src = phone.dataset.src;
                        frame.title = 'Invitation de démonstration';
                        frame.loading = 'lazy';
                        frame.className = 'absolute left-0 top-0 origin-top-left border-0';
                        const fit = () => {
                            const scale = phone.clientWidth / 390;
                            frame.style.width = '390px';
                            frame.style.height = `${phone.clientHeight / scale}px`;
                            frame.style.transform = `scale(${scale})`;
                        };
                        fit();
                        window.addEventListener('resize', fit);
                        frame.addEventListener('load', () => phone.querySelector('[data-live-cover]')?.remove());
                        phone.append(frame);
                    };
                    'requestIdleCallback' in window ? requestIdleCallback(load, { timeout: 2000 }) : setTimeout(load, 1200);
                }

                // Léger effet de profondeur sur la photo pleine largeur.
                const parallax = document.querySelector('.lx-parallax');
                if (parallax && !reduce) {
                    const move = () => {
                        const box = parallax.parentElement.getBoundingClientRect();
                        if (box.bottom < 0 || box.top > window.innerHeight) return;
                        const progress = (window.innerHeight - box.top) / (window.innerHeight + box.height);
                        parallax.style.transform = `translate3d(0, ${-progress * 16}%, 0)`;
                    };
                    window.addEventListener('scroll', () => requestAnimationFrame(move), { passive: true });
                    move();
                }
            })();
        </script>
    </body>
</html>
