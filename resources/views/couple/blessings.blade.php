{{-- Bénédictions vocales, côté mariés : écoute, coups de cœur, téléchargement. --}}
@php
    $favorites = $blessings->where('is_favorite', true)->values();
    $playlist = $favorites->map(fn ($b) => ['name' => $b->guest?->display_name ?? 'Invité', 'url' => route('couple.blessings.play', $b)])->all();
    $totalSeconds = $blessings->sum('duration');
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="eyebrow">{{ $wedding->couple_names }}@if ($wedding->label) · {{ $wedding->label }}@endif</p>
                <h1 class="mt-2 font-serif text-5xl font-medium text-ink-900">Les bénédictions <span class="italic text-gold-600">vocales</span></h1>
                <p class="mt-2 max-w-2xl text-ink-500">La voix de vos proches, à garder pour toujours : une minute pour vous bénir, vous conseiller ou vous taquiner, dans la langue de leur choix. Vous seuls les écoutez.</p>
            </div>
            @if ($blessings->isNotEmpty())
                <a href="{{ route('couple.blessings.download') }}" class="shrink-0 self-start rounded-full bg-ink-900 px-5 py-3 text-sm font-semibold text-ivory-50 shadow-soft hover:bg-ink-800 sm:self-auto">Tout télécharger ({{ $blessings->count() }})</a>
            @endif
        </div>
    </x-slot>

    @if (session('status'))
        <div class="mb-6 rounded-2xl bg-sage-50 px-5 py-4 text-sm font-medium text-sage-700">{{ session('status') }}</div>
    @endif

    {{-- Activer l'option : l'équipe ; le couple écoute et télécharge. --}}
    @can('manageGuests', $wedding)
    <form method="POST" action="{{ route('couple.blessings.toggle') }}" class="card mb-6 flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
        @csrf @method('PUT')
        <input type="hidden" name="enabled" value="{{ $wedding->voice_blessings_enabled ? 0 : 1 }}">
        <div class="flex items-start gap-4">
            <span @class(['mt-1 flex h-3 w-3 shrink-0 rounded-full', 'bg-sage-500' => $wedding->voice_blessings_enabled, 'bg-ivory-300' => ! $wedding->voice_blessings_enabled])></span>
            <div>
                <p class="font-semibold text-ink-900">{{ $wedding->voice_blessings_enabled ? 'Activées sur votre invitation' : 'Désactivées' }}</p>
                <p class="text-sm text-ink-500">
                    {{ $wedding->voice_blessings_enabled
                        ? 'Chaque invité voit un bouton micro sur son invitation, avant comme après le mariage.'
                        : 'Activez l\'option pour que vos invités puissent vous laisser un message vocal depuis leur invitation.' }}
                </p>
            </div>
        </div>
        <button @class([
            'shrink-0 rounded-full px-5 py-3 text-sm font-semibold transition',
            'border border-ivory-300 bg-white text-ink-800 hover:border-gold-400' => $wedding->voice_blessings_enabled,
            'bg-ink-900 text-ivory-50 shadow-soft hover:bg-ink-800' => ! $wedding->voice_blessings_enabled,
        ])>{{ $wedding->voice_blessings_enabled ? 'Désactiver' : 'Activer les bénédictions' }}</button>
    </form>
    @endcan

    @if ($blessings->isEmpty())
        <div class="card px-6 py-16 text-center">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-gold-100 text-gold-700">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-7 w-7" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg>
            </span>
            <p class="mt-5 font-serif text-3xl text-ink-900">Aucune bénédiction pour le moment</p>
            <p class="mx-auto mt-2 max-w-md text-ink-500">Dès qu'un invité enregistre un message depuis son invitation, il apparaît ici, et vous êtes prévenus.</p>
        </div>
    @else
        {{-- Coups de cœur : à faire écouter pendant la soirée, à la suite. --}}
        <section class="pattern-lattice relative mb-6 overflow-hidden rounded-[2rem] bg-ink-900 px-6 py-8 text-ivory-50 shadow-lift sm:px-10"
                 x-data="blessingPlaylist(@js($playlist))">
            <div class="pointer-events-none absolute -right-20 -top-20 h-64 w-64 rounded-full bg-gold-500/15 blur-3xl"></div>
            <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-[0.7rem] font-semibold uppercase tracking-[0.25em] text-gold-300">Pour la soirée</p>
                    <p class="mt-2 font-serif text-3xl">{{ $blessings->count() }} voix · {{ intdiv($totalSeconds, 60) }} min {{ str_pad((string) ($totalSeconds % 60), 2, '0', STR_PAD_LEFT) }}</p>
                    <p class="mt-1 text-sm text-ivory-200/80" x-show="!playing">
                        {{ $favorites->isEmpty() ? 'Marquez vos coups de cœur (★) pour les faire écouter à la suite, au micro de l\'animateur.' : $favorites->count().' coup(s) de cœur prêts à être écoutés à la suite.' }}
                    </p>
                    <p class="mt-1 text-sm text-gold-200" x-show="playing" x-cloak>En lecture : <strong x-text="current"></strong></p>
                </div>
                @if ($favorites->isNotEmpty())
                    <button type="button" x-on:click="toggle()" class="shrink-0 self-start rounded-full bg-gradient-to-b from-gold-300 to-gold-500 px-6 py-3 text-sm font-semibold text-ink-900 shadow-soft sm:self-auto">
                        <span x-show="!playing">Écouter les coups de cœur</span>
                        <span x-show="playing" x-cloak>Arrêter la lecture</span>
                    </button>
                @endif
            </div>
            <audio x-ref="player" x-on:ended="next()" preload="none"></audio>
        </section>

        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($blessings as $blessing)
                @php
                    $name = $blessing->guest?->display_name ?? 'Invité';
                    $initials = collect(preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('');
                @endphp
                <article class="card p-5" x-data="{ sure: false }">
                    <div class="flex items-start gap-4">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-ivory-100 font-serif text-lg text-gold-700">{{ $initials }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-ink-900">{{ $name }}</p>
                            <p class="text-xs text-ink-500">
                                {{ $blessing->created_at->translatedFormat('j F à H\hi') }}
                                @if ($blessing->duration) · {{ $blessing->duration }} s @endif
                                @if ($blessing->guest?->table_name) · {{ $blessing->guest->table_name }} @endif
                            </p>
                        </div>
                        @can('manageGuests', $wedding)
                        <form method="POST" action="{{ route('couple.blessings.favorite', $blessing) }}">
                            @csrf @method('PATCH')
                            <button title="{{ $blessing->is_favorite ? 'Retirer des coups de cœur' : 'Coup de cœur' }}" @class([
                                'flex h-10 w-10 items-center justify-center rounded-full text-lg transition',
                                'bg-gold-100 text-gold-600' => $blessing->is_favorite,
                                'bg-ivory-100 text-ink-400 hover:text-gold-500' => ! $blessing->is_favorite,
                            ])>★</button>
                        </form>
                        @elseif ($blessing->is_favorite)
                            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-gold-100 text-lg text-gold-600" title="Coup de cœur">★</span>
                        @endcan
                    </div>
                    <audio controls preload="none" src="{{ route('couple.blessings.play', $blessing) }}" class="mt-4 w-full"></audio>
                    @can('manageGuests', $wedding)
                    <div class="mt-3 flex justify-end gap-3 text-xs">
                        <button type="button" x-show="!sure" x-on:click="sure = true" class="font-semibold text-clay-700">Supprimer</button>
                        <form method="POST" action="{{ route('couple.blessings.destroy', $blessing) }}" class="flex gap-3" x-show="sure" x-cloak>
                            @csrf @method('DELETE')
                            <button class="font-semibold text-clay-700">Confirmer la suppression</button>
                            <button type="button" x-on:click="sure = false" class="text-ink-500">Annuler</button>
                        </form>
                    </div>
                    @endcan
                </article>
            @endforeach
        </div>
    @endif

    <script>
        window.blessingPlaylist = (items) => ({
            items,
            index: -1,
            playing: false,
            get current() { return this.items[this.index]?.name ?? ''; },
            toggle() {
                if (this.playing) { this.$refs.player.pause(); this.playing = false; this.index = -1; return; }
                this.index = -1;
                this.playing = true;
                this.next();
            },
            next() {
                this.index++;
                if (this.index >= this.items.length) { this.playing = false; this.index = -1; return; }
                this.$refs.player.src = this.items[this.index].url;
                this.$refs.player.play().catch(() => { this.playing = false; });
            },
        });
    </script>
</x-app-layout>
