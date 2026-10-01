{{-- Import de la liste d'invités depuis Excel / CSV. --}}
<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('couple.guests.index') }}" class="text-sm font-semibold text-gold-700 hover:underline">← Retour aux invités</a>
        <h1 class="mt-3 font-serif text-5xl font-medium text-ink-900">Importer vos <span class="italic text-gold-600">invités</span></h1>
        <p class="mt-2 text-ink-500">Toute votre liste en une fois, depuis Excel ou Google Sheets.</p>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-5">
        {{-- Étape 1 : le modèle. --}}
        <section class="card p-6 sm:p-8 lg:col-span-2">
            <span class="flex h-10 w-10 items-center justify-center rounded-full border border-gold-300 font-serif text-xl italic text-gold-600">1</span>
            <h2 class="mt-4 font-serif text-2xl text-ink-900">Remplissez le modèle</h2>
            <p class="mt-2 text-sm text-ink-500">Une ligne par invitation, avec ces colonnes :</p>
            <dl class="mt-4 space-y-3 text-sm">
                <div><dt class="font-mono text-xs text-gold-700">nom</dt><dd class="text-ink-600">Nom complet <span class="text-clay-700">(obligatoire)</span></dd></div>
                <div><dt class="font-mono text-xs text-gold-700">nom_affiché</dt><dd class="text-ink-600">Nom sur l'enveloppe : « Tante Yawa », « Famille Mensah »</dd></div>
                <div><dt class="font-mono text-xs text-gold-700">téléphone</dt><dd class="text-ink-600">Numéro WhatsApp, ex : 90 12 34 56</dd></div>
                <div><dt class="font-mono text-xs text-gold-700">accompagnants_max</dt><dd class="text-ink-600">0 pour une invitation individuelle</dd></div>
                <div><dt class="font-mono text-xs text-gold-700">table</dt><dd class="text-ink-600">Facultatif</dd></div>
            </dl>
            <a href="{{ route('couple.guests.template') }}" class="mt-6 inline-flex items-center gap-2 rounded-full border border-ivory-300 px-5 py-3 text-sm font-semibold text-ink-800 hover:border-gold-400">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M10.75 2.75a.75.75 0 0 0-1.5 0v8.61L6.3 8.24a.75.75 0 1 0-1.1 1.02l4.25 4.5a.75.75 0 0 0 1.1 0l4.25-4.5a.75.75 0 1 0-1.1-1.02l-2.95 3.12V2.75Z"/><path d="M3.5 12.75a.75.75 0 0 0-1.5 0v2.5A2.75 2.75 0 0 0 4.75 18h10.5A2.75 2.75 0 0 0 18 15.25v-2.5a.75.75 0 0 0-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5Z"/></svg>
                Télécharger le modèle Excel
            </a>
        </section>

        {{-- Étape 2 : l'envoi. --}}
        <form method="POST" action="{{ route('couple.guests.import.store') }}" enctype="multipart/form-data" class="card p-6 sm:p-8 lg:col-span-3"
              x-data="{ name: '' }">
            @csrf
            <span class="flex h-10 w-10 items-center justify-center rounded-full border border-gold-300 font-serif text-xl italic text-gold-600">2</span>
            <h2 class="mt-4 font-serif text-2xl text-ink-900">Envoyez votre fichier</h2>

            <label class="mt-5 flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-ivory-300 px-6 py-10 text-center transition hover:border-gold-400 hover:bg-ivory-100/50">
                <svg class="h-10 w-10 text-gold-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M12 16V4m0 0-4 4m4-4 4 4M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                <span class="mt-3 font-semibold text-ink-900" x-text="name || 'Choisir un fichier'"></span>
                <span class="mt-1 text-sm text-ink-500">Excel (.xlsx, .xls) ou CSV · 5 Mo maximum</span>
                <input type="file" name="file" accept=".xlsx,.xls,.csv" class="sr-only" required x-on:change="name = $event.target.files[0]?.name || ''">
            </label>
            <x-input-error :messages="$errors->get('file')" class="mt-2" />

            @if ($wedding->events->isNotEmpty())
                <p class="mt-6 text-xs font-semibold uppercase tracking-[0.14em] text-ink-500">Convier ces invités à</p>
                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                    @foreach ($wedding->events as $event)
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-ivory-200 p-3 text-sm has-[:checked]:border-gold-400 has-[:checked]:bg-gold-100/40">
                            <input type="checkbox" name="events[]" value="{{ $event->id }}" checked class="h-5 w-5 rounded-md border-ivory-300 text-gold-500 focus:ring-gold-300">
                            <span><span class="block font-semibold text-ink-900">{{ $event->title }}</span><span class="text-ink-500">{{ $event->starts_at->translatedFormat('D j M') }}</span></span>
                        </label>
                    @endforeach
                </div>
                <p class="mt-2 text-xs text-ink-400">Vous pourrez ajuster invité par invité ensuite.</p>
            @endif

            <p class="mt-6 rounded-xl bg-ivory-100 px-4 py-3 text-sm text-ink-600">
                Les doublons (même téléphone) sont ignorés : vous pouvez réimporter un fichier complété sans risque.
            </p>

            <x-primary-button class="mt-6 w-full py-4 text-base">Importer la liste</x-primary-button>
        </form>
    </div>
</x-app-layout>
