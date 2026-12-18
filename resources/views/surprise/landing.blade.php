{{--
    Présentation des cartes surprises (anniversaire, nouvel an).
    Le lien ?code=XXXX applique un code promo, gardé pour la création.
--}}
@php
    $fcfa = fn (int $amount) => number_format($amount, 0, ',', ' ').' F';
    $features = [
        ['candle', 'Des bougies à souffler', 'Pour de vrai, dans le micro du téléphone. Les bougies s\'éteignent une à une.'],
        ['balloon', 'Des ballons photos', 'Ils flottent quand on penche le téléphone. On les éclate pour découvrir vos souvenirs.'],
        ['pen', 'Un mot écrit à la main', 'Écris avec ton doigt : ton message se réécrit trait par trait sous ses yeux.'],
        ['question', 'Le quiz « Tu te souviens ? »', 'Trois questions sur vous deux. Les bonnes réponses ouvrent le cadeau.'],
        ['gift', 'Une boîte à secouer', 'Elle libère un ticket : « Bon pour une soirée ciné samedi 20h ». Il ne reste qu\'à accepter.'],
        ['mic', 'Un vocal caché', 'Ta voix, gardée pour la fin. Et sa réponse vocale, rien que pour toi.'],
        ['lock', 'Fermée jusqu\'à minuit', 'Avant l\'heure, le lien affiche un compte à rebours. Impossible de tricher.'],
        ['firework', 'Feux d\'artifice du nouvel an', 'Au douzième coup, le ciel s\'embrase. On secoue le téléphone pour en relancer.'],
    ];
@endphp
<x-surprise.layout title="Cartes surprises d'anniversaire et de nouvel an"
                   description="Crée en 5 minutes une carte animée qu'on souffle, qu'on secoue et qui s'ouvre à minuit. Envoie-la sur WhatsApp. Paiement Flooz ou T-Money.">

    {{-- En-tête --}}
    <header class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-5 py-5 sm:px-8">
        <a href="{{ route('home') }}" aria-label="OuiDay, accueil"><x-brand dark /></a>
        <a href="{{ route('surprise.start') }}" class="rounded-full bg-gradient-to-r from-gold-300 to-gold-500 px-5 py-2.5 text-sm font-semibold text-ink-900 shadow-lg shadow-gold-500/20 transition hover:brightness-110">Créer ma carte</a>
    </header>

    @if ($invalidCode)
        <div class="mx-auto mt-2 max-w-6xl px-5 sm:px-8">
            <p class="rounded-2xl border border-clay-500/40 bg-clay-500/10 px-5 py-3 text-sm text-ivory-100">Le code « {{ $invalidCode }} » n'existe pas. Vérifie l'orthographe, ou continue sans code.</p>
        </div>
    @elseif ($promoCode && $price < $listPrice)
        <div class="mx-auto mt-2 max-w-6xl px-5 sm:px-8">
            <p class="flex items-center gap-3 rounded-2xl border border-gold-300/30 bg-gold-300/10 px-5 py-3 text-sm text-ivory-100">
                @include('surprise.partials.icon', ['name' => 'check', 'class' => 'h-5 w-5 shrink-0 text-gold-300'])
                <span>Code <strong class="font-semibold text-gold-200">{{ $promoCode->code }}</strong> appliqué : ta carte est à <strong class="font-semibold text-gold-200">{{ $fcfa($price) }}</strong> au lieu de {{ $fcfa($listPrice) }}.</span>
            </p>
        </div>
    @endif

    {{-- Bandeau principal --}}
    <section class="mx-auto grid max-w-6xl items-center gap-12 px-5 pb-16 pt-10 sm:px-8 lg:grid-cols-[1.1fr_1fr] lg:pb-24 lg:pt-16">
        <div>
            <p class="inline-flex items-center gap-2 rounded-full border border-gold-300/25 bg-gold-300/10 px-4 py-1.5 text-[0.7rem] font-semibold uppercase tracking-[0.24em] text-gold-200">
                @include('surprise.partials.icon', ['name' => 'sparkle', 'class' => 'h-3.5 w-3.5'])
                Anniversaire · Nouvel an
            </p>
            <h1 class="mt-7 font-serif text-[2.8rem] font-medium leading-[1.02] tracking-tight sm:text-6xl lg:text-7xl">
                Une carte qu'on <span class="sky-gold italic">souffle</span>,
                qu'on <span class="sky-gold italic">secoue</span>,
                qui s'ouvre à <span class="sky-gold italic">minuit</span>.
            </h1>
            <p class="mt-6 max-w-xl text-lg leading-relaxed text-ivory-200/80">
                Tu la crées en 5 minutes avec tes photos, ta voix et ton écriture.
                Tu l'envoies sur WhatsApp. Elle reste fermée jusqu'au moment choisi,
                puis la surprise commence : <strong class="font-semibold text-ivory-50">rien que vous deux</strong>.
            </p>
            <div class="mt-9 flex flex-col gap-3 sm:flex-row sm:items-center">
                <a href="{{ route('surprise.start') }}" class="group inline-flex items-center justify-center gap-2.5 rounded-full bg-gradient-to-r from-gold-300 via-gold-400 to-gold-500 px-7 py-4 text-base font-semibold text-ink-900 shadow-xl shadow-gold-500/25 transition hover:brightness-110">
                    Créer ma carte
                    <span class="transition group-hover:translate-x-1" aria-hidden="true">→</span>
                </a>
                <p class="text-sm text-ivory-200/70">
                    @if ($price < $listPrice)
                        <span class="text-ivory-200/50 line-through">{{ $fcfa($listPrice) }}</span>
                        <strong class="ml-1 text-lg font-semibold text-gold-200">{{ $fcfa($price) }}</strong>
                    @else
                        <strong class="text-lg font-semibold text-gold-200">{{ $fcfa($listPrice) }}</strong>
                    @endif
                    · Flooz ou T-Money
                </p>
            </div>

            {{-- Cartes commencées sur ce téléphone. --}}
            <div x-data="myCards" x-show="cards.length" x-cloak class="mt-8">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-300/80">Sur ce téléphone</p>
                <ul class="mt-3 space-y-2">
                    <template x-for="card in cards.slice(0, 3)" :key="card.token">
                        <li>
                            <a :href="card.url" class="flex items-center justify-between gap-3 rounded-2xl border border-ivory-50/10 bg-ivory-50/5 px-4 py-3 text-sm transition hover:border-gold-300/40">
                                <span x-text="label(card)"></span>
                                <span class="text-gold-200" aria-hidden="true">→</span>
                            </a>
                        </li>
                    </template>
                </ul>
            </div>
        </div>

        {{-- Téléphone : le prénom s'écrit en étoiles au-dessus des bougies. --}}
        <div class="relative mx-auto w-full max-w-[20rem]">
            <div class="absolute -inset-10 rounded-full bg-[#6E56CF]/25 blur-3xl" aria-hidden="true"></div>
            <div class="relative mx-auto w-[16.5rem] rounded-[2.9rem] border border-ivory-50/10 bg-gradient-to-b from-[#1B1F3B] to-[#0E1129] p-2.5 shadow-2xl shadow-black/60 sm:w-[18rem]">
                <div class="absolute left-1/2 top-4 z-10 h-5 w-20 -translate-x-1/2 rounded-full bg-black/70"></div>
                <div class="sky relative h-[31rem] overflow-hidden rounded-[2.35rem]">
                    <div class="sky-stars" aria-hidden="true"></div>
                    <div class="relative flex h-full flex-col items-center px-6 pt-16 text-center">
                        <p class="text-[0.6rem] font-semibold uppercase tracking-[0.3em] text-gold-200/80">Joyeux anniversaire</p>
                        <p class="mt-4 font-serif text-6xl italic text-[#FFF4D6]" aria-label="Afi">
                            @foreach (str_split('Afi') as $i => $letter)
                                <span class="sky-letter" style="animation-delay: {{ 0.5 + $i * 0.45 }}s">{{ $letter }}</span>
                            @endforeach
                        </p>
                        <svg class="mt-2 h-10 w-40 text-gold-200/50" viewBox="0 0 160 40" fill="none" stroke="currentColor" stroke-width=".8" aria-hidden="true"><path d="M8 30 40 12l30 14 28-18 26 10 28-8"/><g fill="#FFF4D6" stroke="none"><circle cx="8" cy="30" r="1.6"/><circle cx="40" cy="12" r="2"/><circle cx="70" cy="26" r="1.4"/><circle cx="98" cy="8" r="2.2"/><circle cx="124" cy="18" r="1.5"/><circle cx="152" cy="10" r="1.8"/></g></svg>

                        {{-- Gâteau et bougies. --}}
                        <div class="mt-auto mb-14 w-full">
                            <div class="flex items-end justify-center gap-3">
                                @foreach (range(1, 5) as $i)
                                    <div class="flex flex-col items-center">
                                        <svg class="sky-flame h-5 w-3" viewBox="0 0 12 20" style="animation-delay: -{{ $i * 0.3 }}s" aria-hidden="true"><path d="M6 0C9 5 11 8 11 12.5A5 5 0 0 1 1 12.5C1 8 3 5 6 0Z" fill="#F6C453"/><path d="M6 7c1.6 2.6 2.4 4 2.4 6A2.4 2.4 0 0 1 3.6 13c0-2 .8-3.4 2.4-6Z" fill="#FFF4D6"/></svg>
                                        <div class="h-10 w-2 rounded-sm bg-[repeating-linear-gradient(180deg,#FDFBF7_0_5px,#D4B26A_5px_8px)]"></div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="mx-auto h-14 w-44 rounded-t-xl bg-gradient-to-b from-[#F8EFDC] to-[#E2C98E] shadow-lg shadow-black/40"></div>
                            <p class="mt-5 flex items-center justify-center gap-2 text-[0.65rem] font-semibold uppercase tracking-[0.2em] text-ivory-200/70">
                                @include('surprise.partials.icon', ['name' => 'mic', 'class' => 'h-3.5 w-3.5'])
                                Souffle pour éteindre
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Ce qui attend ton ami(e) --}}
    <section class="border-t border-ivory-50/5 py-16 sm:py-24">
        <div class="mx-auto max-w-6xl px-5 sm:px-8">
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-gold-300">Ce qui l'attend</p>
            <h2 class="mt-3 max-w-2xl font-serif text-4xl font-medium sm:text-5xl">Pas une carte qu'on regarde. Une carte qu'on <span class="sky-gold italic">vit</span>.</h2>
            <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($features as [$icon, $title, $text])
                    <article class="rounded-3xl border border-ivory-50/10 bg-ivory-50/[0.04] p-6 backdrop-blur-sm">
                        <span class="flex h-11 w-11 items-center justify-center rounded-full border border-gold-300/30 text-gold-200">
                            @include('surprise.partials.icon', ['name' => $icon, 'class' => 'h-5 w-5'])
                        </span>
                        <h3 class="mt-5 font-serif text-2xl text-ivory-50">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-ivory-200/70">{{ $text }}</p>
                    </article>
                @endforeach
            </div>
            <p class="mt-8 text-sm text-ivory-200/60">Couleurs et détails sont tirés de son prénom et de la date : aucune carte ne ressemble à une autre.</p>
        </div>
    </section>

    {{-- Comment ça marche --}}
    <section class="border-t border-ivory-50/5 py-16 sm:py-24">
        <div class="mx-auto max-w-6xl px-5 sm:px-8">
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-gold-300">Comment ça marche</p>
            <h2 class="mt-3 font-serif text-4xl font-medium sm:text-5xl">Trois étapes, aucun compte.</h2>
            <ol class="mt-12 grid gap-6 md:grid-cols-3">
                @foreach ([
                    ['phone', 'Tu crées', 'Une question par écran : son prénom, son âge, le jour d\'ouverture, puis tes photos, ton mot, ta voix. Tout est enregistré au fur et à mesure.'],
                    ['wallet', 'Tu paies', 'Par Flooz ou T-Money, directement depuis ton téléphone. Ta carte est validée en général en moins de 30 minutes.'],
                    ['send', 'Tu envoies', 'Tu reçois son lien cadeau à envoyer sur WhatsApp, et ton lien privé pour voir quand la carte est ouverte.'],
                ] as $step => [$icon, $title, $text])
                    <li class="relative rounded-3xl border border-ivory-50/10 p-7">
                        <span class="font-serif text-6xl italic text-gold-300/30">{{ $step + 1 }}</span>
                        <span class="absolute right-7 top-8 text-gold-200">@include('surprise.partials.icon', ['name' => $icon, 'class' => 'h-6 w-6'])</span>
                        <h3 class="mt-2 font-serif text-3xl">{{ $title }}</h3>
                        <p class="mt-3 text-sm leading-relaxed text-ivory-200/70">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Prix et offre de lancement --}}
    <section class="border-t border-ivory-50/5 py-16 sm:py-24">
        <div class="mx-auto grid max-w-6xl items-center gap-10 px-5 sm:px-8 lg:grid-cols-2">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-gold-300">Prix</p>
                @if ($isLaunch)
                    <h2 class="mt-3 font-serif text-4xl font-medium sm:text-5xl">Offre de lancement</h2>
                    <p class="mt-5 flex items-baseline gap-4">
                        <span class="font-serif text-3xl text-ivory-200/40 line-through">{{ $fcfa($listPrice) }}</span>
                        <span class="sky-gold font-serif text-7xl font-medium">{{ $fcfa($codePrice) }}</span>
                    </p>
                    <p class="mt-3 text-ivory-200/70">avec un code promo, jusqu'au {{ $launchEndsAt->locale('fr')->translatedFormat('j F Y') }}.</p>

                    <div x-data="countdown(@js($launchEndsAt->toIso8601String()))" class="mt-7 flex gap-3" aria-label="Temps restant avant la fin de l'offre">
                        @foreach (['days' => 'jours', 'hours' => 'heures', 'minutes' => 'min', 'seconds' => 's'] as $unit => $label)
                            <div class="w-[4.5rem] rounded-2xl border border-ivory-50/10 bg-ivory-50/5 py-3 text-center">
                                <p class="font-serif text-3xl tabular-nums lining-nums text-ivory-50" x-text="pad({{ $unit }})">00</p>
                                <p class="text-[0.6rem] uppercase tracking-[0.2em] text-ivory-200/60">{{ $label }}</p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <h2 class="mt-3 font-serif text-4xl font-medium sm:text-5xl">{{ $fcfa($listPrice) }} la carte</h2>
                    <p class="mt-3 text-ivory-200/70">ou {{ $fcfa($codePrice) }} avec le code d'un ami.</p>
                @endif
            </div>

            <div class="rounded-3xl border border-ivory-50/10 bg-ivory-50/[0.04] p-7 sm:p-9">
                @if ($promoCode)
                    <p class="flex items-center gap-2 font-semibold text-gold-200">
                        @include('surprise.partials.icon', ['name' => 'check', 'class' => 'h-5 w-5'])
                        Code {{ $promoCode->code }} appliqué
                    </p>
                    <p class="mt-2 text-sm text-ivory-200/70">Il sera appliqué à la carte que tu vas créer.</p>
                @else
                    <form method="GET" action="{{ route('surprise.landing') }}">
                        <label for="code" class="font-semibold text-ivory-50">Tu as un code ?</label>
                        <p class="mt-1 text-sm text-ivory-200/60">Le code d'un ami (ex : KOFI47) ou un code promo.</p>
                        <div class="mt-4 flex gap-2">
                            <input id="code" name="code" type="text" autocomplete="off" autocapitalize="characters" maxlength="16" placeholder="TONCODE"
                                   class="min-w-0 flex-1 rounded-full border-ivory-50/15 bg-ivory-50/5 px-5 py-3 uppercase tracking-[0.15em] text-ivory-50 placeholder:text-ivory-200/30 focus:border-gold-300 focus:ring-gold-300/30">
                            <button class="rounded-full border border-gold-300/50 px-5 text-sm font-semibold text-gold-200 transition hover:bg-gold-300/10">Appliquer</button>
                        </div>
                    </form>
                @endif
                <a href="{{ route('surprise.start') }}" class="mt-7 flex w-full items-center justify-center gap-2 rounded-full bg-gradient-to-r from-gold-300 via-gold-400 to-gold-500 px-7 py-4 font-semibold text-ink-900 transition hover:brightness-110">
                    Créer ma carte
                    <span aria-hidden="true">→</span>
                </a>
            </div>
        </div>
    </section>

    <footer class="border-t border-ivory-50/5 py-10">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-4 px-5 text-sm text-ivory-200/50 sm:flex-row sm:px-8">
            <p>OuiDay · Fait avec amour à Lomé</p>
            <a href="{{ route('surprise.recover') }}" class="transition hover:text-gold-200">J'ai déjà payé</a>
            <a href="{{ route('home') }}" class="flex items-center gap-2 transition hover:text-gold-200">
                @include('surprise.partials.icon', ['name' => 'rings', 'class' => 'h-4 w-4'])
                Invitations de mariage
            </a>
        </div>
    </footer>
</x-surprise.layout>
