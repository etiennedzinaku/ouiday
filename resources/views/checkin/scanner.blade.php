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
          data-admit-url="{{ route('checkin.admit', [$wedding->checkin_key, '__ID__']) }}"
          data-data-url="{{ route('checkin.data', $wedding->checkin_key) }}"
          data-sync-url="{{ route('checkin.sync', $wedding->checkin_key) }}"
          data-sw-url="{{ route('checkin.sw', $wedding->checkin_key) }}"
          data-scope="{{ route('checkin.show', $wedding->checkin_key) }}"
          data-wedding="{{ $wedding->id }}">

        <header class="flex items-start justify-between gap-4">
            <div>
                <p class="text-[0.65rem] font-semibold uppercase tracking-[0.28em] text-gold-300">Accueil</p>
                <h1 class="font-serif text-3xl italic leading-tight">{{ $wedding->couple_names }}</h1>
            </div>
            <form method="POST" action="{{ route('checkin.lock', $wedding->checkin_key) }}" data-lock>
                @csrf
                <button class="rounded-full border border-white/20 px-4 py-2 text-xs text-ivory-200/80">Verrouiller</button>
            </form>
        </header>

        {{-- Réseau : sans connexion, les entrées sont notées sur le téléphone puis envoyées au retour du réseau. --}}
        <p class="mt-3 inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-semibold
                  data-[state=online]:bg-sage-500/20 data-[state=online]:text-sage-50
                  data-[state=pending]:bg-gold-500/20 data-[state=pending]:text-gold-200
                  data-[state=offline]:bg-clay-500/25 data-[state=offline]:text-clay-50
                  before:h-2 before:w-2 before:rounded-full before:bg-current before:content-['']"
           data-net data-state="online" role="status" aria-live="polite">En ligne</p>

        {{-- Entrées à vérifier après synchronisation (même invité entré sur deux téléphones). --}}
        <section class="mt-3 rounded-2xl bg-amber-500/15 p-4 text-sm text-amber-50 ring-1 ring-amber-500/30" data-conflicts hidden>
            <div class="flex items-center justify-between gap-3">
                <p class="font-semibold">À vérifier</p>
                <button type="button" class="text-xs text-amber-50/70 underline" data-conflicts-clear>Effacer</button>
            </div>
            <ul class="mt-1 divide-y divide-white/10"></ul>
        </section>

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
        <p class="mt-2 text-base text-white/80" data-r-events></p>
        <p class="mt-6 text-lg text-white/90" data-r-message></p>
        {{-- Le résultat reste affiché jusqu'à ce que l'accueil passe au suivant. --}}
        <button type="button" data-r-next
                class="mt-12 inline-flex min-h-16 w-full max-w-xs items-center justify-center gap-3 rounded-full bg-white px-8 py-4 text-lg font-bold text-ink-900 shadow-xl shadow-black/20 transition active:scale-95">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M7 12h10"/></svg>
            Scanner le suivant
        </button>
    </div>
@endsection
