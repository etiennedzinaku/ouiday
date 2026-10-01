{{--
    Page d'accueil publique de OuiDay.
    (Open Graph et optimisations de performance : phase 6.)
--}}
@php
    $whatsappUrl = 'https://wa.me/'.config('ouiday.contact_whatsapp').'?text='
        .rawurlencode('Bonjour OuiDay ! Je souhaite une invitation de mariage numérique.');

    // Le lien de démo n'apparaît que lorsque la page invité existe (phase 2).
    $demoUrl = Route::has('invitation.show')
        ? route('invitation.show', config('ouiday.demo_tokens.royal_kente'))
        : null;
@endphp
<!DOCTYPE html>
<html lang="fr">
    <head>
        @include('partials.brand-head', ['title' => 'Invitations de mariage numériques au Togo'])
        <meta name="description" content="OuiDay : des invitations de mariage animées, envoyées sur WhatsApp, avec le suivi des réponses de vos invités en temps réel. Lomé, Togo.">
    </head>
    <body class="font-sans antialiased">

        {{-- En-tête. --}}
        <header class="absolute inset-x-0 top-0 z-30">
            <div class="mx-auto flex h-20 max-w-7xl items-center justify-between px-5 sm:px-8">
                <a href="/"><x-brand dark /></a>
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-full border border-ivory-50/20 px-5 py-2.5 text-sm font-semibold text-ivory-50 transition hover:border-gold-300 hover:text-gold-200">Mon espace</a>
                @else
                    <a href="{{ route('login') }}" class="rounded-full border border-ivory-50/20 px-5 py-2.5 text-sm font-semibold text-ivory-50 transition hover:border-gold-300 hover:text-gold-200">Se connecter</a>
                @endauth
            </div>
        </header>

        {{-- Bandeau principal. --}}
        <section class="pattern-lattice relative overflow-hidden bg-ink-900 pb-24 pt-32 text-ivory-50 sm:pt-40 lg:pb-32">
            <div class="pointer-events-none absolute -right-40 top-0 h-[36rem] w-[36rem] rounded-full bg-gold-500/15 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-48 -left-32 h-[30rem] w-[30rem] rounded-full bg-gold-400/10 blur-3xl"></div>

            <div class="relative mx-auto grid max-w-7xl items-center gap-16 px-5 sm:px-8 lg:grid-cols-[1.1fr_1fr]">
                <div>
                    <p class="text-[0.7rem] font-semibold uppercase tracking-[0.28em] text-gold-300">Invitations de mariage · Lomé</p>
                    <h1 class="mt-6 font-serif text-5xl font-medium leading-[1.05] sm:text-7xl">
                        Dites <span class="italic text-gold-300">oui</span>,<br>
                        on s'occupe de <span class="italic text-gold-300">l'invitation</span>.
                    </h1>
                    <p class="mt-7 max-w-xl text-lg leading-relaxed text-ivory-200/80">
                        Une invitation animée et personnalisée pour chaque invité, envoyée sur WhatsApp.
                        Vos proches confirment en un geste, et vous savez enfin <strong class="font-semibold text-ivory-50">combien de personnes viendront vraiment</strong>.
                    </p>

                    <div class="mt-10 flex flex-col gap-3 sm:flex-row">
                        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2.5 rounded-full bg-gradient-to-r from-gold-400 to-gold-500 px-7 py-4 text-base font-semibold text-ink-900 shadow-lg shadow-gold-500/20 transition hover:from-gold-300 hover:to-gold-400">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38a9.9 9.9 0 0 0 4.74 1.21c5.46 0 9.91-4.45 9.91-9.91S17.5 2 12.04 2Zm5.8 14.13c-.24.69-1.42 1.32-1.96 1.37-.5.05-1.13.07-1.82-.11-.42-.13-.96-.31-1.65-.61-2.9-1.25-4.79-4.17-4.94-4.36-.14-.19-1.18-1.57-1.18-3s.75-2.13 1.02-2.42c.26-.29.58-.36.77-.36h.55c.18 0 .42-.07.65.5.24.58.82 2.01.89 2.15.07.15.12.32.02.51-.1.19-.14.31-.29.48-.14.17-.3.38-.43.51-.14.14-.29.3-.13.59.17.29.74 1.22 1.58 1.97 1.09.97 2 1.27 2.29 1.42.29.14.46.12.63-.07.17-.19.72-.84.92-1.13.19-.29.38-.24.65-.14.26.1 1.68.79 1.97.94.29.14.48.22.55.34.07.12.07.69-.17 1.37Z"/></svg>
                            Commander mon invitation
                        </a>
                        @if ($demoUrl)
                            <a href="{{ $demoUrl }}" class="inline-flex items-center justify-center rounded-full border border-ivory-50/25 px-7 py-4 text-base font-semibold text-ivory-50 transition hover:border-gold-300 hover:text-gold-200">
                                Voir une invitation
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Aperçu : un téléphone affichant l'enveloppe d'invitation. --}}
                <div class="relative mx-auto w-full max-w-[19rem]">
                    <div class="absolute -inset-10 rounded-full bg-gold-500/10 blur-2xl"></div>
                    <div class="relative rounded-[2.75rem] border border-ivory-50/10 bg-ink-800 p-3 shadow-2xl">
                        <div class="overflow-hidden rounded-[2.2rem] bg-[#16302A]">
                            {{-- Écran : bande kente + enveloppe scellée. --}}
                            <div class="h-3 bg-[repeating-linear-gradient(90deg,#C9A227_0_14px,#16302A_14px_20px,#7A3E1D_20px_34px,#16302A_34px_40px)]"></div>
                            <div class="px-6 pb-10 pt-10 text-center">
                                <p class="text-[0.6rem] font-semibold uppercase tracking-[0.3em] text-gold-300">Pour Famille Mensah</p>
                                <div class="relative mx-auto mt-8 aspect-[4/3] w-full">
                                    <div class="absolute inset-0 rounded-xl bg-ivory-100 shadow-xl"></div>
                                    {{-- Rabat de l'enveloppe. --}}
                                    <div class="absolute inset-0 rounded-xl bg-ivory-200 [clip-path:polygon(0_100%,50%_45%,100%_100%)]"></div>
                                    <div class="absolute inset-0 rounded-t-xl bg-ivory-300 [clip-path:polygon(0_0,100%_0,50%_58%)]"></div>
                                    {{-- Sceau de cire. --}}
                                    <div class="absolute left-1/2 top-[48%] flex h-14 w-14 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-gradient-to-br from-gold-400 to-gold-700 font-serif text-lg italic text-white shadow-lg ring-4 ring-gold-200/40">K&amp;E</div>
                                </div>
                                <p class="mt-8 font-serif text-3xl italic text-ivory-50">Kossi &amp; Ella</p>
                                <p class="mt-2 text-xs text-ivory-200/70">Touchez l'enveloppe pour l'ouvrir</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Comment ça marche. --}}
        <section class="mx-auto max-w-7xl px-5 py-24 sm:px-8">
            <p class="eyebrow text-center">Comment ça marche</p>
            <h2 class="mt-3 text-center font-serif text-4xl font-medium text-ink-900 sm:text-5xl">Simple pour vous, <span class="italic text-gold-600">magique</span> pour vos invités</h2>

            <div class="mt-16 grid gap-6 md:grid-cols-3">
                @foreach ([
                    ['1', 'Nous créons votre invitation', 'Vos prénoms, votre histoire, votre programme (dot, mairie, église, réception) dans le thème de votre choix.'],
                    ['2', 'Vous l\'envoyez sur WhatsApp', 'Chaque invité reçoit son propre lien, à son nom. Pas d\'application à installer, pas de compte à créer.'],
                    ['3', 'Vous suivez les réponses', 'Qui a ouvert, qui vient, avec combien d\'accompagnants : tout s\'affiche en temps réel sur votre tableau de bord.'],
                ] as [$n, $title, $text])
                    <div class="card p-8">
                        <span class="flex h-12 w-12 items-center justify-center rounded-full border border-gold-300 font-serif text-2xl italic text-gold-600">{{ $n }}</span>
                        <h3 class="mt-6 font-serif text-2xl text-ink-900">{{ $title }}</h3>
                        <p class="mt-3 leading-relaxed text-ink-500">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Les thèmes. --}}
        <section class="border-y border-ivory-200 bg-ivory-100/60">
            <div class="mx-auto max-w-7xl px-5 py-24 sm:px-8">
                <p class="eyebrow text-center">Trois univers</p>
                <h2 class="mt-3 text-center font-serif text-4xl font-medium text-ink-900 sm:text-5xl">Un style qui vous <span class="italic text-gold-600">ressemble</span></h2>

                <div class="mt-16 grid gap-6 md:grid-cols-3">
                    @foreach ([
                        [\App\Enums\WeddingTheme::RoyalKente, 'bg-[#16302A]', 'bg-[repeating-linear-gradient(90deg,#C9A227_0_12px,#16302A_12px_17px,#7A3E1D_17px_29px,#16302A_29px_34px)]', 'text-[#E9C46A]'],
                        [\App\Enums\WeddingTheme::EleganceOr, 'bg-[#F7F1E5]', 'bg-gradient-to-r from-[#E9DCC0] via-[#B98E3E] to-[#E9DCC0]', 'text-[#8A6A2F]'],
                        [\App\Enums\WeddingTheme::JardinFloral, 'bg-[#FBEFF1]', 'bg-gradient-to-r from-[#F6D6DA] via-[#C7B8E0] to-[#DDE8D5]', 'text-[#9C5B6E]'],
                    ] as [$theme, $bg, $band, $accent])
                        {{-- Chaque carte ouvre l'invitation de démonstration du thème. --}}
                        <a href="{{ route('invitation.show', config('ouiday.demo_tokens.'.$theme->value)) }}" class="card group block overflow-hidden transition duration-300 hover:-translate-y-1 hover:shadow-lift">
                            <div class="{{ $bg }} relative flex aspect-[5/3] flex-col items-center justify-center">
                                <div class="{{ $band }} absolute inset-x-0 top-0 h-2.5"></div>
                                <p class="font-serif text-4xl italic {{ $accent }}">{{ ['royal_kente' => 'K & E', 'elegance_or' => 'Y & A', 'jardin_floral' => 'E & D'][$theme->value] }}</p>
                                <p class="mt-2 text-[0.6rem] font-semibold uppercase tracking-[0.3em] {{ $accent }} opacity-80">Voir la démo</p>
                            </div>
                            <div class="p-7">
                                <h3 class="font-serif text-2xl text-ink-900">{{ $theme->label() }}</h3>
                                <p class="mt-2 text-ink-500">{{ $theme->description() }}</p>
                                <p class="mt-4 text-sm font-semibold text-gold-700">Ouvrir l'invitation <span class="inline-block transition group-hover:translate-x-1">→</span></p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Appel à l'action final. --}}
        <section class="mx-auto max-w-4xl px-5 py-24 text-center sm:px-8">
            <x-application-logo class="mx-auto h-12 w-auto text-gold-500" />
            <h2 class="mt-6 font-serif text-4xl font-medium text-ink-900 sm:text-5xl">Fini les cartes imprimées <span class="italic text-gold-600">et les surprises</span> le&nbsp;jour&nbsp;J</h2>
            <p class="mx-auto mt-5 max-w-2xl text-lg text-ink-500">Écrivez-nous sur WhatsApp : nous préparons votre invitation avec vous.</p>
            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="mt-10 inline-flex items-center gap-2.5 rounded-full bg-ink-900 px-8 py-4 text-base font-semibold text-ivory-50 shadow-lift transition hover:bg-ink-800">
                Discuter sur WhatsApp
            </a>
        </section>

        <footer class="border-t border-ivory-200">
            <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-5 py-8 text-sm text-ink-400 sm:flex-row sm:px-8">
                <x-brand />
                <p>© {{ date('Y') }} OuiDay · Fait avec amour à Lomé, Togo</p>
            </div>
        </footer>
    </body>
</html>
