{{--
    Paiement d'une carte surprise : Flooz ou T-Money envoyé directement à
    OuiDay, puis déclaration de l'ID de transaction (capture facultative).
--}}
@php
    use App\Enums\Surprise\RejectionReason;
    use App\Support\PhoneNumber;

    $fcfa = fn (int $amount) => number_format($amount, 0, ',', ' ').' F';
    $local = fn (?string $number) => $number ? preg_replace('/^\+228 /', '', PhoneNumber::format('+'.$number)) : null;
    $input = 'w-full rounded-2xl border-ivory-50/15 bg-ivory-50/5 px-5 py-4 text-lg text-ivory-50 placeholder:text-ivory-200/30 focus:border-gold-300 focus:ring-gold-300/30';
    $rejected = $lastPayment && $lastPayment->status === \App\Enums\Surprise\PaymentStatus::Rejected ? $lastPayment : null;
@endphp
<x-surprise.layout title="Paiement" :noindex="true">
    <div class="mx-auto max-w-xl px-5 pb-12 pt-4 sm:px-8">
        <div class="flex items-center justify-between">
            <a href="{{ route('surprise.builder.edit', $card->owner_token) }}" class="flex h-10 w-10 items-center justify-center rounded-full text-ivory-200/70 transition hover:text-gold-200" aria-label="Retour à ma carte">
                @include('surprise.partials.icon', ['name' => 'arrow-left', 'class' => 'h-5 w-5'])
            </a>
            <x-brand dark class="scale-90" />
            <span class="w-10"></span>
        </div>

        <p class="mt-10 text-xs font-semibold uppercase tracking-[0.24em] text-gold-300">Dernière étape</p>
        <h1 class="mt-3 font-serif text-4xl font-medium leading-tight sm:text-5xl">Le paiement de ta carte pour {{ $card->recipient_name }}</h1>

        @if (session('status'))
            <p class="mt-6 rounded-2xl border border-gold-300/30 bg-gold-300/10 px-5 py-3 text-sm">{{ session('status') }}</p>
        @endif

        {{-- Refus précédent : ce qu'il faut corriger. --}}
        @if ($rejected)
            <div class="mt-6 flex gap-3 rounded-2xl border border-clay-500/40 bg-clay-500/10 px-5 py-4 text-sm leading-relaxed" role="alert">
                @include('surprise.partials.icon', ['name' => 'alert', 'class' => 'mt-0.5 h-5 w-5 shrink-0 text-clay-500'])
                <div>
                    @switch($rejected->rejection_reason)
                        @case(RejectionReason::IdNotFound)
                            Nous n'avons pas trouvé l'ID <strong>{{ $rejected->transaction_id }}</strong>. Vérifie ton SMS et corrige-le ci-dessous.
                            @break
                        @case(RejectionReason::WrongAmount)
                            Nous avons reçu <strong>{{ $fcfa((int) $rejected->amount_received) }}</strong> : il manque <strong>{{ $fcfa($due) }}</strong>. Envoie ce qui manque, puis indique le nouvel ID.
                            @break
                        @case(RejectionReason::DuplicateId)
                            L'ID <strong>{{ $rejected->transaction_id }}</strong> avait déjà été utilisé. Vérifie le SMS de ton paiement.
                            @break
                        @default
                            Ton paiement n'a pas pu être validé.
                    @endswitch
                    @if ($rejected->rejection_note)
                        <span class="mt-1 block text-ivory-200/70">« {{ $rejected->rejection_note }} »</span>
                    @endif
                </div>
            </div>
        @endif

        {{-- Prix --}}
        <section class="mt-8 rounded-3xl border border-ivory-50/10 bg-ivory-50/[0.04] p-6">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <p class="text-sm text-ivory-200/60">{{ $alreadyReceived > 0 ? 'Reste à payer' : 'À payer' }}</p>
                    <p class="mt-1 flex items-baseline gap-3">
                        @if ($alreadyReceived === 0 && $price < $listPrice)
                            <span class="font-serif text-2xl text-ivory-200/40 line-through">{{ $fcfa($listPrice) }}</span>
                        @endif
                        <span class="sky-gold font-serif text-6xl font-medium">{{ $fcfa($due) }}</span>
                    </p>
                </div>
                @if ($isLaunch && $card->promoCode)
                    <div x-data="countdown(@js($launchEndsAt->toIso8601String()))" class="text-right text-xs text-ivory-200/60">
                        Offre de lancement<br>
                        encore <span class="tabular-nums text-gold-200" x-text="`${days} j ${pad(hours)} h ${pad(minutes)} min`"></span>
                    </div>
                @endif
            </div>

            @if ($canChangeCode)
                <div class="mt-5 border-t border-ivory-50/10 pt-5">
                    @if ($card->promoCode)
                        <form method="POST" action="{{ route('surprise.payment.code.remove', $card->owner_token) }}" class="flex items-center justify-between gap-3 text-sm">
                            @csrf @method('DELETE')
                            <span class="flex items-center gap-2 text-gold-200">@include('surprise.partials.icon', ['name' => 'check', 'class' => 'h-4 w-4']) Code {{ $card->promoCode->code }} appliqué</span>
                            <button class="text-ivory-200/60 underline-offset-4 hover:underline">Retirer</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('surprise.payment.code', $card->owner_token) }}" x-data="{ open: @js($errors->has('code')) }">
                            @csrf
                            <button type="button" x-show="!open" @click="open = true" class="text-sm font-semibold text-gold-200 underline-offset-4 hover:underline">
                                J'ai un code{{ $isLaunch ? ' : ma carte à '.$fcfa((int) config('surprise.launch.price_with_code')) : '' }}
                            </button>
                            <div x-show="open" x-cloak class="flex gap-2">
                                <input name="code" type="text" value="{{ old('code') }}" maxlength="16" autocapitalize="characters" placeholder="TONCODE" aria-label="Code promo"
                                       class="min-w-0 flex-1 rounded-full border-ivory-50/15 bg-ivory-50/5 px-5 py-3 uppercase tracking-[0.15em] text-ivory-50 placeholder:text-ivory-200/30 focus:border-gold-300 focus:ring-gold-300/30">
                                <button class="rounded-full border border-gold-300/50 px-5 text-sm font-semibold text-gold-200">Appliquer</button>
                            </div>
                            @error('code') <p class="mt-2 text-sm text-clay-500">{{ $message }}</p> @enderror
                        </form>
                    @endif
                </div>
            @endif
        </section>

        {{-- 1. Envoyer l'argent --}}
        <section class="mt-10">
            <h2 class="flex items-center gap-3 font-serif text-2xl">
                <span class="flex h-8 w-8 items-center justify-center rounded-full border border-gold-300/40 font-sans text-sm text-gold-200">1</span>
                Envoie {{ $fcfa($due) }} sur l'un de ces numéros
            </h2>
            <div class="mt-5 grid gap-3">
                @foreach ($networks as $network)
                    @if ($number = $local($network->receivingNumber()))
                        <div x-data="{ copied: false }" class="flex items-center justify-between gap-4 rounded-2xl border border-ivory-50/10 bg-ivory-50/[0.04] px-5 py-4">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-ivory-200/60">{{ $network->label() }}</p>
                                <p class="mt-1 text-2xl font-semibold tabular-nums tracking-wider">{{ $number }}</p>
                            </div>
                            <button type="button" @click="navigator.clipboard?.writeText(@js(str_replace(' ', '', $number))); copied = true; setTimeout(() => copied = false, 2000)"
                                    class="flex items-center gap-2 rounded-full border border-ivory-50/15 px-4 py-2 text-sm font-semibold text-ivory-100 transition hover:border-gold-300/50">
                                @include('surprise.partials.icon', ['name' => 'copy', 'class' => 'h-4 w-4'])
                                <span x-text="copied ? 'Copié' : 'Copier'">Copier</span>
                            </button>
                        </div>
                    @endif
                @endforeach
            </div>
        </section>

        {{-- 2. Déclarer le paiement --}}
        <form method="POST" action="{{ route('surprise.payment.store', $card->owner_token) }}" enctype="multipart/form-data" class="mt-10"
              x-data="{ network: @js(old('network', $rejected?->network?->value)), file: null, help: false }">
            @csrf
            <h2 class="flex items-center gap-3 font-serif text-2xl">
                <span class="flex h-8 w-8 items-center justify-center rounded-full border border-gold-300/40 font-sans text-sm text-gold-200">2</span>
                Indique ton paiement
            </h2>

            @if ($errors->hasAny(['network', 'transaction_id', 'payer_phone', 'screenshot']))
                <div class="mt-5 rounded-2xl border border-clay-500/40 bg-clay-500/10 px-5 py-3 text-sm" role="alert">
                    {{ $errors->first('transaction_id') ?: $errors->first('payer_phone') ?: $errors->first('network') ?: $errors->first('screenshot') }}
                    @if (str_contains($errors->first('payer_phone').$errors->first('transaction_id'), 'bloqué'))
                        <a href="https://wa.me/{{ config('surprise.whatsapp_business') }}" class="mt-2 block font-semibold text-gold-200 underline">Nous écrire sur WhatsApp</a>
                    @endif
                </div>
            @endif

            <fieldset class="mt-5">
                <legend class="text-sm text-ivory-200/70">Réseau utilisé</legend>
                <div class="mt-2 grid grid-cols-2 gap-3">
                    @foreach ($networks as $network)
                        <label :class="network === @js($network->value) ? 'border-gold-300 bg-ivory-50/10' : 'border-ivory-50/10'" class="cursor-pointer rounded-2xl border px-4 py-4 text-center font-semibold transition">
                            <input type="radio" name="network" value="{{ $network->value }}" x-model="network" class="sr-only">
                            {{ $network->label() }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div class="mt-5">
                <div class="flex items-center justify-between">
                    <label for="transaction_id" class="text-sm text-ivory-200/70">ID de transaction (dans le SMS)</label>
                    <button type="button" @click="help = !help" class="text-xs font-semibold text-gold-200">Où le trouver ?</button>
                </div>
                <input id="transaction_id" name="transaction_id" type="text" value="{{ old('transaction_id', $rejected && $rejected->rejection_reason !== RejectionReason::WrongAmount ? $rejected->transaction_id : '') }}" maxlength="60" autocomplete="off" autocapitalize="characters" spellcheck="false"
                       placeholder="ex : CI261218.2014.A47309" class="{{ $input }} mt-2 font-mono tracking-wide">
                <div x-show="help" x-cloak x-transition class="mt-3">@include('surprise.partials.sms-example')</div>
            </div>

            <div class="mt-5">
                <label for="payer_phone" class="text-sm text-ivory-200/70">Numéro qui a envoyé l'argent</label>
                <input id="payer_phone" name="payer_phone" type="tel" inputmode="tel" value="{{ old('payer_phone', $rejected ? $local(ltrim($rejected->payer_phone, '+')) : '') }}" maxlength="20" autocomplete="tel" placeholder="90 12 34 56" class="{{ $input }} mt-2 tabular-nums">
            </div>

            {{-- Capture du SMS, facultative. --}}
            <label class="mt-5 flex cursor-pointer items-center gap-4 rounded-2xl border border-dashed border-gold-300/40 px-5 py-4 transition hover:bg-ivory-50/5">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-gold-300/10 text-gold-200">@include('surprise.partials.icon', ['name' => 'camera', 'class' => 'h-5 w-5'])</span>
                <span class="min-w-0 flex-1 text-sm">
                    <span class="block font-semibold text-ivory-50" x-text="file ? file : 'Ajoute la capture du SMS'">Ajoute la capture du SMS</span>
                    <span class="block text-ivory-200/60">Facultatif : ta carte sera validée plus vite.</span>
                </span>
                <input type="file" name="screenshot" accept="image/*" class="sr-only" @change="file = $event.target.files[0]?.name || null">
            </label>

            <button type="submit" class="mt-8 w-full rounded-full bg-gradient-to-r from-gold-300 via-gold-400 to-gold-500 px-7 py-4 font-semibold text-ink-900 transition hover:brightness-110">
                J'ai payé, vérifier mon paiement
            </button>
            <p class="mt-4 text-center text-sm text-ivory-200/60">Validation en général sous 30 min, entre 7h et 22h.</p>
        </form>

        <p class="mt-10 text-center text-sm text-ivory-200/50">
            Tu as déjà payé sur un autre téléphone ?
            <a href="{{ route('surprise.recover') }}" class="font-semibold text-gold-200 underline-offset-4 hover:underline">Retrouver ma carte</a>
        </p>
    </div>
</x-surprise.layout>
