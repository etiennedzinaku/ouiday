{{-- Ajout ou modification d'un invité. --}}
@php $editing = $guest->exists; @endphp

<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('couple.guests.index') }}" class="text-sm font-semibold text-gold-700 hover:underline">← Retour aux invités</a>
        <h1 class="mt-3 font-serif text-5xl font-medium text-ink-900">
            @if ($editing) Modifier <span class="italic text-gold-600">{{ $guest->display_name }}</span>
            @else Ajouter un <span class="italic text-gold-600">invité</span>
            @endif
        </h1>
    </x-slot>

    <form method="POST" action="{{ $editing ? route('couple.guests.update', $guest) : route('couple.guests.store') }}" class="grid gap-6 lg:grid-cols-5">
        @csrf
        @if ($editing) @method('PUT') @endif

        <section class="card space-y-6 p-6 sm:p-8 lg:col-span-3">
            <div>
                <x-input-label for="full_name" value="Nom complet" />
                <x-text-input id="full_name" name="full_name" class="mt-2 block w-full" :value="old('full_name', $guest->full_name)" required autofocus placeholder="Ex : Famille Mensah Kodjo" />
                <p class="mt-1.5 text-xs text-ink-400">Pour vous : il apparaît dans votre liste et dans l'export.</p>
                <x-input-error :messages="$errors->get('full_name')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="display_name" value="Nom affiché sur l'invitation" />
                <x-text-input id="display_name" name="display_name" class="mt-2 block w-full" :value="old('display_name', $guest->display_name)" placeholder="Ex : Famille Mensah, Tante Yawa, Afi" />
                <p class="mt-1.5 text-xs text-ink-400">Ce que l'invité lira sur l'enveloppe : « Pour Famille Mensah ». Laissez vide pour reprendre le nom complet.</p>
                <x-input-error :messages="$errors->get('display_name')" class="mt-2" />
            </div>

            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <x-input-label for="phone" value="Téléphone WhatsApp" />
                    <x-text-input id="phone" name="phone" type="tel" inputmode="tel" class="mt-2 block w-full" :value="old('phone', $guest->phone ? \App\Support\PhoneNumber::format($guest->phone) : '')" placeholder="90 12 34 56" />
                    <p class="mt-1.5 text-xs text-ink-400">Numéro togolais ou étranger (avec +33, +1…).</p>
                    <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="table_name" value="Table (facultatif)" />
                    <x-text-input id="table_name" name="table_name" class="mt-2 block w-full" :value="old('table_name', $guest->table_name)" placeholder="Ex : Table 3 · Karité" />
                    <x-input-error :messages="$errors->get('table_name')" class="mt-2" />
                </div>
            </div>

            <div x-data="{ n: {{ (int) old('max_companions', $guest->max_companions) }} }">
                <x-input-label value="Accompagnants autorisés" />
                <div class="mt-2 flex items-center gap-4">
                    <button type="button" x-on:click="n = Math.max(0, n - 1)" class="h-12 w-12 rounded-full border border-ivory-300 text-xl text-ink-700 hover:border-gold-400">−</button>
                    <input type="number" name="max_companions" x-model.number="n" min="0" max="20" class="w-20 rounded-xl border-ivory-300 text-center font-serif text-2xl focus:border-gold-400 focus:ring-gold-100">
                    <button type="button" x-on:click="n = Math.min(20, n + 1)" class="h-12 w-12 rounded-full border border-ivory-300 text-xl text-ink-700 hover:border-gold-400">+</button>
                    <p class="text-sm text-ink-500" x-text="n === 0 ? 'Invitation individuelle' : 'Jusqu\'à ' + (n + 1) + ' personnes au total'"></p>
                </div>
                <x-input-error :messages="$errors->get('max_companions')" class="mt-2" />
            </div>
        </section>

        <aside class="space-y-6 lg:col-span-2">
            <section class="card p-6 sm:p-8">
                <p class="eyebrow">Programme</p>
                <h2 class="mt-2 font-serif text-2xl text-ink-900">Convié(e) à</h2>
                <div class="mt-5 space-y-3">
                    @forelse ($wedding->events as $event)
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-ivory-200 p-4 transition has-[:checked]:border-gold-400 has-[:checked]:bg-gold-100/40">
                            <input type="checkbox" name="events[]" value="{{ $event->id }}" class="mt-0.5 h-5 w-5 rounded-md border-ivory-300 text-gold-500 focus:ring-gold-300"
                                   @checked(in_array($event->id, old('events', $selectedEvents)))>
                            <span>
                                <span class="block font-semibold text-ink-900">{{ $event->title }}</span>
                                <span class="block text-sm text-ink-500">{{ ucfirst($event->starts_at->translatedFormat('l j F · H\hi')) }} · {{ $event->venue_name }}</span>
                            </span>
                        </label>
                    @empty
                        <p class="text-sm text-ink-500">Le programme n'est pas encore renseigné par l'équipe OuiDay.</p>
                    @endforelse
                </div>
                <x-input-error :messages="$errors->get('events')" class="mt-2" />
            </section>

            <div class="flex flex-col gap-3">
                <x-primary-button class="w-full py-4 text-base">{{ $editing ? 'Enregistrer les modifications' : 'Ajouter cet invité' }}</x-primary-button>
                <a href="{{ route('couple.guests.index') }}" class="text-center text-sm font-semibold text-ink-500 hover:text-ink-900">Annuler</a>
            </div>
        </aside>
    </form>
</x-app-layout>
