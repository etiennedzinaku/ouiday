{{-- Accueil : scanner des QR codes, saisie manuelle et recherche par nom. --}}
@extends('checkin.layout')

@push('head')
    @vite('resources/js/checkin.js')
@endpush

@section('content')
    @php $pct = $stats['expected_people'] ? min(100, round($stats['people_in'] / $stats['expected_people'] * 100)) : 0; @endphp

    <main class="mx-auto max-w-md px-4 pb-16 pt-6"
          data-checkin
          data-scan-url="{{ route('checkin.scan', $wedding->checkin_key) }}"
          data-search-url="{{ route('checkin.search', $wedding->checkin_key) }}"
          data-admit-url="{{ route('checkin.admit', [$wedding->checkin_key, '__ID__']) }}">

        <header class="flex items-start justify-between gap-4">
            <div>
                <p class="text-[0.65rem] font-semibold uppercase tracking-[0.28em] text-gold-300">Accueil</p>
                <h1 class="font-serif text-3xl italic leading-tight">{{ $wedding->couple_names }}</h1>
            </div>
            <form method="POST" action="{{ route('checkin.lock', $wedding->checkin_key) }}">
                @csrf
                <button class="rounded-full border border-white/20 px-4 py-2 text-xs text-ivory-200/80">Verrouiller</button>
            </form>
        </header>

        {{-- Compteur des entrées. --}}
        <section class="mt-5 rounded-3xl bg-white/5 p-5 ring-1 ring-white/10">
            <div class="flex items-end justify-between">
                <div>
                    <p class="font-serif text-5xl leading-none"><span data-people-in>{{ $stats['people_in'] }}</span><span class="text-2xl text-ivory-200/50"> / <span data-expected>{{ $stats['expected_people'] }}</span></span></p>
                    <p class="mt-1 text-xs text-ivory-200/60">personnes entrées · <span data-guests-in>{{ $stats['guests_in'] }}</span> invitation(s) scannée(s)</p>
                </div>
            </div>
            <div class="mt-4 h-2 overflow-hidden rounded-full bg-white/10">
                <div class="h-full rounded-full bg-gradient-to-r from-gold-400 to-gold-500 transition-all duration-500" style="width: {{ $pct }}%" data-progress></div>
            </div>
        </section>

        {{-- Caméra. --}}
        <section class="mt-5">
            <div class="relative aspect-square overflow-hidden rounded-3xl bg-black ring-1 ring-white/10" data-camera>
                <video class="h-full w-full object-cover" playsinline muted data-video></video>
                {{-- Viseur. --}}
                <div class="pointer-events-none absolute inset-[18%] rounded-3xl border-2 border-gold-300/80 shadow-[0_0_0_9999px_rgba(0,0,0,.35)]"></div>
                <div class="absolute inset-0 flex flex-col items-center justify-center gap-3 p-6 text-center [.is-on_&]:hidden">
                    <button type="button" class="rounded-full bg-gradient-to-r from-gold-400 to-gold-500 px-7 py-4 font-semibold text-ink-900" data-start>
                        Démarrer le scan
                    </button>
                    <p class="text-sm text-ivory-200/70" data-camera-msg>Visez le QR code de l'invité, le reste est automatique.</p>
                </div>
            </div>
        </section>

        {{-- Saisie manuelle. --}}
        <form class="mt-5 flex gap-2" data-manual>
            <input type="text" autocomplete="off" autocapitalize="characters" placeholder="Code (ex : ABCD-EFGH-JKLM)"
                   class="min-w-0 flex-1 rounded-2xl border-0 bg-white/10 px-4 py-3 tracking-widest text-ivory-50 placeholder:tracking-normal placeholder:text-ivory-200/40 focus:ring-2 focus:ring-gold-400">
            <button class="rounded-2xl bg-white/15 px-5 font-semibold">Valider</button>
        </form>

        {{-- Recherche par nom. --}}
        <section class="mt-5 overflow-hidden rounded-3xl bg-ivory-50 text-ink-900">
            <label class="block px-4 pt-4 text-xs font-semibold uppercase tracking-[0.16em] text-gold-700" for="search">Invité sans QR code ?</label>
            <input id="search" type="search" placeholder="Rechercher un nom…" data-search
                   class="mx-4 mb-3 mt-2 w-[calc(100%-2rem)] rounded-xl border-ivory-300 px-4 py-3 focus:border-gold-400 focus:ring-gold-100">
            <ul class="divide-y divide-ivory-200" data-search-results></ul>
        </section>
    </main>

    {{-- Résultat du scan, plein écran. --}}
    <div class="fixed inset-0 z-50 flex flex-col items-center justify-center p-8 text-center
                data-[status=ok]:bg-sage-500 data-[status=deja]:bg-amber-500 data-[status=refuse]:bg-clay-500 data-[status=inconnu]:bg-clay-700"
         data-result hidden>
        <p class="text-sm font-semibold uppercase tracking-[0.3em] text-white/80" data-r-title></p>
        <p class="mt-4 font-serif text-5xl font-semibold leading-tight text-white" data-r-name></p>
        <p class="mt-4 text-3xl font-semibold text-white" data-r-people></p>
        <p class="mt-2 text-xl text-white/90" data-r-table></p>
        <p class="mt-6 text-lg text-white/90" data-r-message></p>
        <p class="mt-10 text-sm text-white/70">Touchez l'écran pour continuer</p>
    </div>
@endsection
