{{--
    Scinder une invitation de plusieurs places : une ligne par nouvelle
    invitation (nom, places, numéro facultatif). Le total doit rester égal
    aux places de départ ; la première ligne garde le lien déjà envoyé.
--}}
@php
    $total = $guest->seats();
    $initial = old('parts', [
        ['name' => $guest->display_name, 'seats' => $total - 1, 'phone' => $guest->phone ? \App\Support\PhoneNumber::format($guest->phone) : ''],
        ['name' => '', 'seats' => 1, 'phone' => ''],
    ]);
@endphp

<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('couple.guests.index') }}" class="text-sm font-semibold text-gold-700 hover:underline">← Retour aux invités</a>
        <h1 class="mt-3 font-serif text-4xl font-medium text-ink-900 sm:text-5xl">Scinder <span class="italic text-gold-600">{{ $guest->display_name }}</span></h1>
        <p class="mt-3 max-w-2xl text-ink-500">
            Cette invitation compte <strong class="text-ink-800">{{ $total }} places</strong>@if ($guest->table_name) · {{ $guest->table_name }}@endif.
            Faites-en plusieurs invitations : chacune aura son nom, ses places et son propre QR code. Elles gardent la même table.
        </p>
    </x-slot>

    <form method="POST" action="{{ route('couple.guests.split.store', $guest) }}" class="max-w-3xl"
          x-data="{
              total: {{ $total }},
              parts: @js(array_values($initial)),
              get used() { return this.parts.reduce((sum, part) => sum + (parseInt(part.seats) || 0), 0) },
              add() { if (this.parts.length < this.total) this.parts.push({ name: '', seats: 1, phone: '' }) },
          }">
        @csrf

        @if ($errors->any())
            <div class="mb-5 rounded-2xl bg-clay-50 px-5 py-4 text-sm font-medium text-clay-700">{{ $errors->first() }}</div>
        @endif

        <div class="space-y-3">
            <template x-for="(part, index) in parts" :key="index">
                <div class="card p-4 sm:p-5">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-gold-700">
                            Invitation <span x-text="index + 1"></span>
                            <span x-show="index === 0" class="ml-1 normal-case tracking-normal text-ink-400">· garde le lien déjà envoyé</span>
                        </p>
                        <button type="button" x-show="index > 0" @click="parts.splice(index, 1)" class="rounded-full px-3 py-1.5 text-sm text-clay-700 hover:bg-clay-50">Retirer</button>
                    </div>
                    <div class="mt-3 grid gap-3 sm:grid-cols-[1fr_7rem_11rem]">
                        <label class="block">
                            <span class="text-xs text-ink-500">Nom sur la carte</span>
                            <input type="text" :name="`parts[${index}][name]`" x-model="part.name" required maxlength="150" placeholder="Ex : Yao ATANDJI"
                                   class="mt-1 w-full rounded-xl border-ivory-300 text-sm focus:border-gold-400 focus:ring-gold-100">
                        </label>
                        <label class="block">
                            <span class="text-xs text-ink-500">Places</span>
                            <input type="number" min="1" :max="total" :name="`parts[${index}][seats]`" x-model.number="part.seats" required
                                   class="mt-1 w-full rounded-xl border-ivory-300 text-center text-sm focus:border-gold-400 focus:ring-gold-100">
                        </label>
                        <label class="block">
                            <span class="text-xs text-ink-500">Numéro <span class="text-ink-400">(facultatif)</span></span>
                            <input type="tel" inputmode="tel" :name="`parts[${index}][phone]`" x-model="part.phone" placeholder="90 12 34 56"
                                   class="mt-1 w-full rounded-xl border-ivory-300 text-sm focus:border-gold-400 focus:ring-gold-100">
                        </label>
                    </div>
                </div>
            </template>
        </div>

        <button type="button" @click="add()" x-show="parts.length < total"
                class="mt-3 inline-flex items-center gap-2 rounded-full border border-dashed border-gold-400 px-5 py-3 text-sm font-semibold text-gold-700 hover:bg-gold-50">
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z"/></svg>
            Ajouter une invitation
        </button>

        <div class="mt-6 flex flex-col gap-4 rounded-2xl bg-white p-5 ring-1 ring-ivory-200 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm" :class="used === total ? 'text-sage-700' : 'text-clay-700'">
                <strong x-text="used"></strong> place(s) réparties sur <strong>{{ $total }}</strong>
                <span x-show="used !== total" x-text="used < total ? `· encore ${total - used} à répartir` : `· ${used - total} de trop`"></span>
            </p>
            <button :disabled="used !== total || parts.length < 2"
                    class="rounded-full bg-ink-900 px-6 py-3.5 text-sm font-semibold text-ivory-50 shadow-soft transition hover:bg-ink-800 disabled:opacity-40">
                Scinder en <span x-text="parts.length"></span> invitations
            </button>
        </div>
    </form>
</x-app-layout>
