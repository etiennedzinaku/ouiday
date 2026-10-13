{{-- Le jour J en direct : arrivées en temps réel, sur le téléphone des mariés. --}}
<x-app-layout>
    <div x-data="liveBoard(@js($initial), @js(route('couple.live.data')))" x-init="start()" class="space-y-6">
        <section class="pattern-lattice relative overflow-hidden rounded-[2rem] bg-ink-900 px-6 py-10 text-ivory-50 shadow-lift sm:px-12">
            <div class="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full bg-gold-500/15 blur-3xl"></div>
            <div class="relative flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="flex items-center gap-2 text-[0.7rem] font-semibold uppercase tracking-[0.25em] text-gold-300">
                        <span class="relative flex h-2.5 w-2.5"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-sage-500 opacity-75"></span><span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-sage-500"></span></span>
                        En direct · mis à jour à <span x-text="data.updated_at"></span>
                    </p>
                    <p class="mt-4 font-serif text-7xl font-medium leading-none sm:text-8xl">
                        <span x-text="data.stats.people_in">{{ $initial['stats']['people_in'] }}</span><span class="text-4xl text-ivory-200/50 sm:text-5xl"> / <span x-text="data.stats.expected_people">{{ $initial['stats']['expected_people'] }}</span></span>
                    </p>
                    <p class="mt-3 text-ivory-200/80">personnes arrivées · <span x-text="data.stats.guests_in"></span> invitation(s) scannée(s) · <span x-text="data.missing"></span> invité(s) confirmé(s) pas encore là</p>
                </div>
                <a href="{{ $wedding->checkin_url }}" target="_blank" class="inline-flex items-center gap-2 self-start rounded-full border border-white/20 px-5 py-3 text-sm font-semibold hover:bg-white/10 lg:self-auto">Ouvrir l'accueil (scanner)</a>
            </div>
            <div class="relative mt-8 h-3 overflow-hidden rounded-full bg-white/10">
                <div class="h-full rounded-full bg-gradient-to-r from-gold-400 to-gold-500 transition-all duration-700" :style="`width: ${percent}%`"></div>
            </div>
        </section>

        <div class="grid gap-6 lg:grid-cols-5">
            {{-- Dernières arrivées. --}}
            <section class="card p-6 sm:p-8 lg:col-span-2">
                <p class="eyebrow">À l'instant</p>
                <h2 class="mt-2 font-serif text-3xl text-ink-900">Dernières arrivées</h2>
                <ul class="mt-6 space-y-3">
                    <template x-for="arrival in data.arrivals" :key="arrival.name + arrival.at">
                        <li class="flex items-center justify-between gap-3 rounded-2xl bg-ivory-100/70 px-4 py-3">
                            <span class="min-w-0">
                                <span class="block truncate font-semibold text-ink-900" x-text="arrival.name"></span>
                                <span class="block text-xs text-ink-500" x-text="[arrival.people + ' pers.', arrival.table].filter(Boolean).join(' · ')"></span>
                            </span>
                            <span class="shrink-0 font-serif text-xl text-gold-700" x-text="arrival.at"></span>
                        </li>
                    </template>
                    <li x-show="!data.arrivals.length" class="rounded-2xl bg-ivory-100/70 px-4 py-6 text-center text-sm text-ink-500">Personne n'est encore arrivé. Les entrées scannées à l'accueil s'afficheront ici.</li>
                </ul>
            </section>

            {{-- Remplissage des tables. --}}
            <section class="card p-6 sm:p-8 lg:col-span-3">
                <p class="eyebrow">Dans la salle</p>
                <h2 class="mt-2 font-serif text-3xl text-ink-900">Les tables</h2>
                <div class="mt-6 grid gap-3 sm:grid-cols-2">
                    <template x-for="table in data.tables" :key="table.name">
                        <div class="rounded-2xl border border-ivory-200 p-4">
                            <div class="flex items-baseline justify-between gap-2">
                                <span class="truncate font-semibold text-ink-900" x-text="table.name"></span>
                                <span class="shrink-0 text-sm text-ink-500"><strong class="text-ink-900" x-text="table.arrived"></strong> / <span x-text="table.expected"></span></span>
                            </div>
                            <div class="mt-3 h-2 overflow-hidden rounded-full bg-ivory-200">
                                <div class="h-full rounded-full transition-all duration-700" :class="table.arrived >= table.expected ? 'bg-sage-500' : 'bg-gold-500'" :style="`width: ${table.expected ? Math.min(100, Math.round(table.arrived / table.expected * 100)) : 0}%`"></div>
                            </div>
                        </div>
                    </template>
                </div>
                <p x-show="!data.tables.length" class="mt-6 text-sm text-ink-500">
                    Placez vos invités sur le <a href="{{ route('couple.seating') }}" class="font-semibold text-gold-700 hover:underline">plan de tables</a> pour suivre le remplissage de chaque table.
                </p>
            </section>
        </div>
    </div>

    <script>
        window.liveBoard = (initial, url) => ({
            data: initial,
            get percent() {
                const s = this.data.stats;
                return s.expected_people ? Math.min(100, Math.round(s.people_in / s.expected_people * 100)) : 0;
            },
            start() {
                // Mise à jour toutes les 10 secondes, en pause quand l'écran est caché.
                setInterval(async () => {
                    if (document.hidden) return;
                    try {
                        const response = await fetch(url, { headers: { Accept: 'application/json' } });
                        if (response.ok) this.data = await response.json();
                    } catch (e) { /* réseau coupé : on réessaie au prochain tour */ }
                }, 10000);
            },
        });
    </script>
</x-app-layout>
