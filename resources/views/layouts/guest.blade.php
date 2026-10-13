<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.brand-head')
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen lg:grid lg:grid-cols-[1.05fr_1fr]">

            {{-- Panneau vitrine (grand écran) : la promesse OuiDay, en un coup d'œil. --}}
            <aside class="pattern-lattice relative hidden overflow-hidden bg-ink-900 lg:flex lg:flex-col lg:justify-between lg:p-14">
                <div class="pointer-events-none absolute -right-32 -top-32 h-[28rem] w-[28rem] rounded-full bg-gold-500/10 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-40 -left-24 h-[24rem] w-[24rem] rounded-full bg-gold-400/10 blur-3xl"></div>

                <a href="/" class="relative"><x-brand dark /></a>

                {{-- Aperçu d'une carte d'invitation. --}}
                <div class="relative mx-auto w-full max-w-sm">
                    <div class="absolute inset-0 translate-x-5 translate-y-5 rotate-3 rounded-[1.75rem] border border-gold-500/20"></div>
                    <div class="relative rounded-[1.75rem] bg-ivory-50 px-10 py-12 text-center shadow-2xl ring-1 ring-gold-300/60">
                        <div class="absolute inset-3 rounded-[1.35rem] border border-gold-300/70"></div>
                        <p class="eyebrow">Ensemble pour la vie</p>
                        <p class="mt-5 font-serif text-5xl italic leading-tight text-ink-900">Kossi<span class="mx-2 not-italic text-gold-500">&amp;</span>Ella</p>
                        <div class="gold-rule my-6 text-[0.6rem]">◆</div>
                        <p class="font-serif text-xl text-ink-700">Samedi 19 décembre 2026</p>
                        <p class="mt-1 text-xs uppercase tracking-[0.2em] text-ink-500">Lomé · Togo</p>
                        <div class="mx-auto mt-8 flex h-14 w-14 items-center justify-center rounded-full bg-gradient-to-br from-gold-400 to-gold-600 font-serif text-lg italic text-white shadow-lg ring-4 ring-gold-100">K&amp;E</div>
                    </div>
                </div>

                <div class="relative">
                    <p class="max-w-md font-serif text-3xl leading-snug text-ivory-50">
                        Le plus beau jour mérite <span class="italic text-gold-300">la plus belle</span> des invitations.
                    </p>
                    <p class="mt-4 max-w-md text-sm leading-relaxed text-ink-400">
                        Invitations animées envoyées sur WhatsApp, réponses suivies en temps réel.
                    </p>
                </div>
            </aside>

            {{-- Formulaire. --}}
            <main class="flex min-h-screen flex-col px-6 py-10 sm:px-12 lg:min-h-0 lg:justify-center lg:px-20">
                <a href="/" class="mb-14 lg:hidden"><x-brand /></a>

                <div @class(["mx-auto w-full", "max-w-md" => ! ($wide ?? false), "max-w-xl" => $wide ?? false])>
                    {{ $slot }}
                </div>

                <p class="mx-auto mt-16 w-full max-w-md text-xs text-ink-400">
                    © {{ date('Y') }} OuiDay · Lomé, Togo
                </p>
            </main>
        </div>
    </body>
</html>
