{{-- « J'ai déjà payé » : retrouver sa carte avec le numéro payeur et l'ID de transaction. --}}
@php
    $input = 'w-full rounded-2xl border-ivory-50/15 bg-ivory-50/5 px-5 py-4 text-lg text-ivory-50 placeholder:text-ivory-200/30 focus:border-gold-300 focus:ring-gold-300/30';
@endphp
<x-surprise.layout title="Retrouver ma carte" :noindex="true">
    <div class="mx-auto max-w-xl px-5 pb-12 pt-4 sm:px-8">
        <div class="flex items-center justify-between">
            <a href="{{ route('surprise.landing') }}" class="flex h-10 w-10 items-center justify-center rounded-full text-ivory-200/70 transition hover:text-gold-200" aria-label="Retour">
                @include('surprise.partials.icon', ['name' => 'arrow-left', 'class' => 'h-5 w-5'])
            </a>
            <x-brand dark class="scale-90" />
            <span class="w-10"></span>
        </div>

        <p class="mt-12 text-xs font-semibold uppercase tracking-[0.24em] text-gold-300">J'ai déjà payé</p>
        <h1 class="mt-3 font-serif text-4xl font-medium sm:text-5xl">Retrouver ma carte</h1>
        <p class="mt-4 text-ivory-200/70">Indique le numéro qui a payé et l'ID de transaction reçu par SMS.</p>

        <form method="POST" action="{{ route('surprise.recover.find') }}" class="mt-8 space-y-5">
            @csrf
            @if ($errors->any())
                <p class="rounded-2xl border border-clay-500/40 bg-clay-500/10 px-5 py-3 text-sm" role="alert">{{ $errors->first() }}</p>
            @endif
            <div>
                <label for="payer_phone" class="text-sm text-ivory-200/70">Numéro qui a payé</label>
                <input id="payer_phone" name="payer_phone" type="tel" inputmode="tel" value="{{ old('payer_phone') }}" maxlength="20" placeholder="90 12 34 56" class="{{ $input }} mt-2">
            </div>
            <div>
                <label for="transaction_id" class="text-sm text-ivory-200/70">ID de transaction</label>
                <input id="transaction_id" name="transaction_id" type="text" value="{{ old('transaction_id') }}" maxlength="60" autocapitalize="characters" spellcheck="false" class="{{ $input }} mt-2 font-mono">
            </div>
            <button type="submit" class="w-full rounded-full bg-gradient-to-r from-gold-300 via-gold-400 to-gold-500 px-7 py-4 font-semibold text-ink-900 transition hover:brightness-110">Retrouver ma carte</button>
        </form>
    </div>
</x-surprise.layout>
