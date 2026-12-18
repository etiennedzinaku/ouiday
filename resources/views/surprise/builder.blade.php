{{--
    Création d'une carte surprise en mode conversation : une question par
    écran, chaque réponse enregistrée sur le brouillon. Lien privé : seul
    l'expéditeur le connaît.
--}}
@php
    $config = [
        'token' => $card->owner_token,
        'startAt' => session('surprise_missing'),
        'occasion' => $card->occasion->value,
        'screens' => $screens,
        'state' => $state,
        'urls' => [
            'update' => route('surprise.builder.update', $card->owner_token),
            'media' => route('surprise.builder.media.store', $card->owner_token),
        ],
    ];
    $input = 'w-full rounded-2xl border-ivory-50/15 bg-ivory-50/5 px-5 py-4 text-lg text-ivory-50 placeholder:text-ivory-200/30 focus:border-gold-300 focus:ring-gold-300/30';
@endphp
<x-surprise.layout title="Ma carte surprise" :noindex="true">
    <div x-data="surpriseBuilder(@js($config))" class="mx-auto flex min-h-screen max-w-xl flex-col px-5 pb-6 pt-4 sm:px-8">

        {{-- Barre du haut : retour et progression. --}}
        <div class="flex items-center gap-4">
            <button type="button" @click="back()" :class="index === 0 && 'invisible'"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-ivory-200/70 transition hover:text-gold-200" aria-label="Question précédente">
                @include('surprise.partials.icon', ['name' => 'arrow-left', 'class' => 'h-5 w-5'])
            </button>
            <div class="h-1 flex-1 overflow-hidden rounded-full bg-ivory-50/10">
                <div class="h-full rounded-full bg-gradient-to-r from-gold-300 to-gold-500 transition-all duration-500" :style="`width: ${progress}%`"></div>
            </div>
            <span class="w-10 text-right text-xs tabular-nums text-ivory-200/50" x-text="`${index + 1}/${screens.length}`"></span>
        </div>

        <form @submit.prevent="next()" class="mt-10 flex flex-1 flex-col">
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-gold-300"
               x-text="screen.optional ? 'Facultatif' : (screen.key === 'recap' ? 'Récapitulatif' : '{{ $card->occasion->label() }}')"></p>
            <h1 class="mt-3 font-serif text-4xl font-medium leading-tight sm:text-5xl" x-text="question(screen)"></h1>

            <div class="mt-8 flex-1">
                {{-- Prénom du destinataire --}}
                <section x-show="is('recipient')">
                    <label for="recipient" class="sr-only">Son prénom</label>
                    <input id="recipient" type="text" x-model="form.recipient.name" maxlength="40" autocomplete="off" autocapitalize="words" placeholder="Son prénom" class="{{ $input }} font-serif text-3xl">
                    <p class="mt-3 text-sm text-ivory-200/60">Il s'écrira en étoiles sur sa carte.</p>
                </section>

                {{-- Âge = nombre de bougies --}}
                <section x-show="is('age')" x-cloak>
                    <label for="age" class="sr-only">Son âge</label>
                    <div class="flex items-center gap-4">
                        <input id="age" type="number" inputmode="numeric" min="1" max="120" x-model.number="form.age.age" placeholder="25" class="{{ $input }} !w-36 text-center font-serif text-4xl">
                        <span class="text-lg text-ivory-200/70">ans</span>
                    </div>
                    <p class="mt-3 flex items-center gap-2 text-sm text-ivory-200/60">
                        @include('surprise.partials.icon', ['name' => 'candle', 'class' => 'h-4 w-4 text-gold-200'])
                        <span x-text="form.age.age > 0 ? `${form.age.age} bougie${form.age.age > 1 ? 's' : ''} à souffler.` : 'Autant de bougies à souffler.'"></span>
                    </p>
                </section>

                {{-- Fuseau du destinataire --}}
                <section x-show="is('timezone')" x-cloak>
                    <div class="grid grid-cols-2 gap-3">
                        @foreach ($timezones as $timezone => $country)
                            <button type="button" @click="form.timezone.timezone = @js($timezone)"
                                    :class="form.timezone.timezone === @js($timezone) ? 'border-gold-300 bg-ivory-50/10 text-ivory-50' : 'border-ivory-50/10 text-ivory-200/80'"
                                    class="rounded-2xl border px-4 py-4 text-left transition hover:border-gold-300/60">
                                <span class="block font-semibold">{{ $country }}</span>
                            </button>
                        @endforeach
                    </div>
                    <p class="mt-4 flex items-start gap-2 text-sm text-ivory-200/60">
                        @include('surprise.partials.icon', ['name' => 'globe', 'class' => 'mt-0.5 h-4 w-4 shrink-0 text-gold-200'])
                        {{ $card->occasion === \App\Enums\Surprise\Occasion::NewYear ? 'Les feux d\'artifice partiront à minuit chez lui ou chez elle.' : 'L\'heure d\'ouverture sera celle de son pays.' }}
                    </p>
                </section>

                {{-- Date et heure d'ouverture (anniversaire) --}}
                <section x-show="is('opening')" x-cloak>
                    <div class="grid grid-cols-[1fr_auto] gap-3">
                        <div>
                            <label for="opening-date" class="text-sm text-ivory-200/70">Le jour</label>
                            <input id="opening-date" type="date" x-model="form.opening.date" class="{{ $input }} mt-2 [color-scheme:dark]">
                        </div>
                        <div>
                            <label for="opening-time" class="text-sm text-ivory-200/70">À</label>
                            <input id="opening-time" type="time" x-model="form.opening.time" class="{{ $input }} mt-2 w-32 [color-scheme:dark]">
                        </div>
                    </div>
                    <p class="mt-4 flex items-start gap-2 text-sm text-ivory-200/60">
                        @include('surprise.partials.icon', ['name' => 'lock', 'class' => 'mt-0.5 h-4 w-4 shrink-0 text-gold-200'])
                        Avant ce moment, son lien affichera un compte à rebours. Minuit pile ? Laisse 00:00.
                    </p>
                </section>

                {{-- Modules facultatifs --}}
                @foreach ($steps as $step)
                    <section x-show="is(@js($step->key()))" x-cloak>
                        @include($step->builderView(), ['step' => $step, 'input' => $input])
                    </section>
                @endforeach

                {{-- Prénom de l'expéditeur --}}
                <section x-show="is('sender')" x-cloak>
                    <label for="sender" class="sr-only">Ton prénom</label>
                    <input id="sender" type="text" x-model="form.sender.name" maxlength="40" autocomplete="given-name" autocapitalize="words" placeholder="Ton prénom" class="{{ $input }} font-serif text-3xl">
                    <p class="mt-3 text-sm text-ivory-200/60">Pour qu'elle ou il sache de qui vient la surprise.</p>
                </section>

                {{-- Récapitulatif --}}
                <section x-show="is('recap')" x-cloak>
                    <ul class="divide-y divide-ivory-50/10 rounded-3xl border border-ivory-50/10 bg-ivory-50/[0.04]">
                        @foreach ($screens as $screen)
                            @continue($screen['key'] === 'recap')
                            <li class="flex items-center justify-between gap-4 px-5 py-4">
                                <div class="min-w-0">
                                    <p class="text-xs uppercase tracking-[0.18em] text-ivory-200/50">
                                        {{ match ($screen['key']) {
                                            'recipient' => 'Pour',
                                            'age' => 'Âge',
                                            'timezone' => 'Où',
                                            'opening' => 'Ouverture',
                                            'sender' => 'De la part de',
                                            default => $steps[$screen['key']]->label(),
                                        } }}
                                    </p>
                                    <p class="mt-1 truncate text-ivory-50"
                                       x-text="{{ match ($screen['key']) {
                                           'recipient' => 'state.recipient.name',
                                           'age' => "state.age.age ? state.age.age + ' ans' : ''",
                                           'timezone' => \Illuminate\Support\Js::from($timezones).'[state.timezone.timezone]',
                                           'opening' => 'state.openingLabel',
                                           'sender' => 'state.sender.name',
                                           default => 'state.summaries['.\Illuminate\Support\Js::from($screen['key']).'] || (isSkipped('.\Illuminate\Support\Js::from($screen['key']).") ? 'Passé' : '')",
                                       } }} || '—'"></p>
                                </div>
                                <button type="button" @click="go(@js($screen['key']))" class="shrink-0 text-sm font-semibold text-gold-200 underline-offset-4 hover:underline">Modifier</button>
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-8 grid gap-3">
                        <a href="{{ route('surprise.builder.preview', $card->owner_token) }}"
                           class="flex w-full items-center justify-center gap-2 rounded-full border border-gold-300/50 px-7 py-4 font-semibold text-gold-200 transition hover:bg-gold-300/10">
                            @include('surprise.partials.icon', ['name' => 'sparkle', 'class' => 'h-5 w-5'])
                            Voir l'aperçu
                        </a>
                        <a href="{{ $card->status === \App\Enums\Surprise\CardStatus::Draft || $card->status === \App\Enums\Surprise\CardStatus::AwaitingPayment ? route('surprise.payment.show', $card->owner_token) : route('surprise.payment.waiting', $card->owner_token) }}"
                           class="flex w-full items-center justify-center gap-2 rounded-full bg-gradient-to-r from-gold-300 via-gold-400 to-gold-500 px-7 py-4 font-semibold text-ink-900 transition hover:brightness-110">
                            @include('surprise.partials.icon', ['name' => 'wallet', 'class' => 'h-5 w-5'])
                            {{ $card->status === \App\Enums\Surprise\CardStatus::Draft || $card->status === \App\Enums\Surprise\CardStatus::AwaitingPayment ? 'Payer et recevoir le lien' : 'Voir mon paiement' }}
                        </a>
                    </div>
                    <p class="mt-6 flex items-start gap-2 text-sm text-ivory-200/60">
                        @include('surprise.partials.icon', ['name' => 'check', 'class' => 'mt-0.5 h-4 w-4 shrink-0 text-gold-200'])
                        Ta carte est enregistrée sur ce téléphone : tu peux fermer cette page et revenir plus tard.
                    </p>
                </section>
            </div>

            <p x-show="error" x-cloak x-text="error" role="alert" class="mb-4 rounded-2xl border border-clay-500/40 bg-clay-500/10 px-5 py-3 text-sm"></p>

            {{-- Boutons du bas --}}
            <div x-show="screen.key !== 'recap'" class="mt-6 flex items-center gap-3">
                <button type="button" x-show="screen.optional" @click="skip()" :disabled="saving"
                        class="rounded-full px-6 py-4 font-semibold text-ivory-200/70 transition hover:text-ivory-50 disabled:opacity-40">
                    Passer
                </button>
                <button type="submit" :disabled="saving"
                        class="flex flex-1 items-center justify-center gap-2 rounded-full bg-gradient-to-r from-gold-300 via-gold-400 to-gold-500 px-7 py-4 font-semibold text-ink-900 transition hover:brightness-110 disabled:opacity-60">
                    <span x-text="saving ? 'Enregistrement…' : 'Suivant'"></span>
                </button>
            </div>
        </form>
    </div>
</x-surprise.layout>
