{{--
    Réception à part : choisir ses invités dans la liste du mariage (avec
    leur numéro). Recherche par nom, cases à cocher, places ajustables ;
    les invités déjà dans la réception sont grisés.
--}}
<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('couple.guests.index') }}" class="text-sm font-semibold text-gold-700 hover:underline">← Invités de la réception</a>
        <p class="eyebrow mt-4">{{ $wedding->couple_names }} · {{ $wedding->label ?: 'Réception' }}</p>
        <h1 class="mt-2 font-serif text-4xl font-medium text-ink-900 sm:text-5xl">Ajouter depuis la liste <span class="italic text-gold-600">du mariage</span></h1>
        <p class="mt-3 max-w-2xl text-ink-500">Cochez les invités du mariage qui viennent aussi à la {{ Str::lower($wedding->label ?: 'réception') }}. Ils sont ajoutés avec leur numéro et recevront la carte avec leur billet QR. Ajustez le nombre de places si besoin.</p>
    </x-slot>

    @php
        $rows = $guests->values();
    @endphp

    <form method="POST" action="{{ route('couple.guests.from-parent.store') }}"
          x-data="{
              q: '',
              picked: [],
              rows: @js($rows),
              get visible() { const t = this.q.toLowerCase().trim(); return this.rows.filter(r => !t || r.name.toLowerCase().includes(t) || (r.full_name || '').toLowerCase().includes(t) || (r.phone || '').replace(/\s/g, '').includes(t.replace(/\s/g, ''))) },
              get available() { return this.visible.filter(r => !r.already) },
              toggleAll() { const ids = this.available.map(r => r.id); const all = ids.every(id => this.picked.includes(id)); this.picked = all ? this.picked.filter(id => !ids.includes(id)) : [...new Set([...this.picked, ...ids])] },
          }" class="pb-28">
        @csrf

        @if ($errors->any())
            <div class="mb-5 rounded-2xl bg-clay-50 px-5 py-4 text-sm font-medium text-clay-700">{{ $errors->first() }}</div>
        @endif

        <div class="sticky top-[4.5rem] z-20 -mx-4 mb-4 flex flex-col gap-3 bg-ivory-50/95 px-4 py-3 backdrop-blur sm:flex-row sm:items-center">
            <label class="relative flex-1">
                <span class="sr-only">Rechercher un invité</span>
                <svg class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 3.47 9.77l3.13 3.13a.75.75 0 1 0 1.06-1.06l-3.13-3.13A5.5 5.5 0 0 0 9 3.5ZM5 9a4 4 0 1 1 8 0 4 4 0 0 1-8 0Z" clip-rule="evenodd"/></svg>
                <input type="search" x-model="q" placeholder="Nom ou numéro…" class="w-full rounded-full border-ivory-300 py-3 pl-11 pr-4 text-sm focus:border-gold-400 focus:ring-gold-100">
            </label>
            <button type="button" @click="toggleAll()" class="shrink-0 rounded-full border border-ivory-300 bg-white px-5 py-3 text-sm font-semibold text-ink-800 hover:border-gold-400">
                Tout cocher <span x-text="`(${available.length})`"></span>
            </button>
        </div>

        <ul class="card divide-y divide-ivory-200 overflow-hidden">
            <template x-for="row in visible" :key="row.id">
                <li :class="row.already ? 'bg-ivory-100/60' : ''">
                    <label class="flex cursor-pointer items-center gap-4 px-4 py-3.5 sm:px-6" :class="row.already && 'cursor-default'">
                        <input type="checkbox" name="guests[]" :value="row.id" x-model.number="picked" :disabled="row.already"
                               class="h-6 w-6 shrink-0 rounded-md border-ivory-300 text-gold-500 focus:ring-gold-300 disabled:opacity-30">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-semibold text-ink-900" x-text="row.name"></span>
                            <span class="block truncate text-sm text-ink-500">
                                <span x-text="row.phone || 'Sans numéro'" :class="!row.phone && 'text-clay-700'"></span>
                                <template x-if="row.already"><span class="ml-2 font-semibold text-sage-700">· Déjà dans la réception</span></template>
                            </span>
                        </span>
                        <span class="flex shrink-0 items-center gap-2 text-sm text-ink-500" x-show="!row.already">
                            <input type="number" min="1" max="21" :name="`seats[${row.id}]`" :value="row.seats" :disabled="!picked.includes(row.id)"
                                   class="w-16 rounded-xl border-ivory-300 py-2 text-center text-sm focus:border-gold-400 focus:ring-gold-100 disabled:bg-ivory-100 disabled:text-ink-400"
                                   :aria-label="`Places pour ${row.name}`">
                            <span class="hidden sm:inline">place(s)</span>
                        </span>
                    </label>
                </li>
            </template>
            <li x-show="!visible.length" class="px-6 py-10 text-center text-sm text-ink-500">Aucun invité ne correspond.</li>
        </ul>

        {{-- Barre d'ajout, toujours visible. --}}
        <div class="fixed inset-x-0 bottom-0 z-30 border-t border-ivory-200 bg-white/95 px-4 pb-[max(1rem,env(safe-area-inset-bottom))] pt-4 backdrop-blur">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 sm:px-4">
                <p class="text-sm text-ink-600"><strong class="text-ink-900" x-text="picked.length">0</strong> invité(s) coché(s)</p>
                <button :disabled="!picked.length" class="rounded-full bg-ink-900 px-6 py-3.5 text-sm font-semibold text-ivory-50 shadow-soft transition hover:bg-ink-800 disabled:opacity-40">
                    Ajouter à la {{ Str::lower($wedding->label ?: 'réception') }}
                </button>
            </div>
        </div>
    </form>
</x-app-layout>
