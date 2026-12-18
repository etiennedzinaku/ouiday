{{-- Accueil : saisie du code PIN du mariage. --}}
@extends('checkin.layout')

@section('content')
    <main class="mx-auto flex min-h-screen max-w-sm flex-col justify-center px-6 py-12 text-center">
        <x-application-logo class="mx-auto h-12 w-auto text-gold-300" />
        <p class="mt-6 text-[0.7rem] font-semibold uppercase tracking-[0.28em] text-gold-300">Accueil des invités{{ $wedding->label ? ' · '.$wedding->label : '' }}</p>
        <h1 class="mt-2 font-serif text-4xl italic">{{ $wedding->couple_names }}</h1>
        <p class="mt-1 text-sm text-ivory-200/70">{{ ucfirst($wedding->wedding_date->translatedFormat('l j F Y')) }}</p>

        <form method="POST" action="{{ route('checkin.unlock', $wedding->checkin_key) }}" class="mt-10">
            @csrf
            <label for="pin" class="block text-sm text-ivory-200/80">Code PIN communiqué par les mariés</label>
            <input id="pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code" required autofocus
                   class="mt-3 w-full rounded-2xl border-0 bg-white/10 px-4 py-4 text-center font-serif text-4xl tracking-[0.5em] text-ivory-50 placeholder:text-ivory-200/30 focus:ring-2 focus:ring-gold-400"
                   placeholder="••••••">
            @error('pin')
                <p class="mt-3 text-sm text-clay-500">{{ $message }}</p>
            @enderror
            <button type="submit" class="mt-6 w-full rounded-full bg-gradient-to-r from-gold-400 to-gold-500 px-6 py-4 font-semibold text-ink-900">
                Ouvrir l'accueil
            </button>
        </form>

        <p class="mt-10 text-xs text-ivory-200/50">Après 5 essais erronés, patientez une minute.</p>
    </main>
@endsection
