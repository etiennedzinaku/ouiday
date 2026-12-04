{{-- Tableau de bord du mariage : chiffres clés, alertes, réponses par événement, jour J. --}}
@php
    $total = max($stats['total'], 1);
    $answered = $stats['confirmed'] + $stats['declined'];
    $responseRate = (int) round($answered / $total * 100);
    $openRate = (int) round($stats['opened'] / $total * 100);
@endphp

<x-app-layout>
    @if (session('status'))
        <div class="mb-6 rounded-2xl bg-sage-50 px-5 py-4 text-sm font-medium text-sage-700">{{ session('status') }}</div>
    @endif

    {{-- Alertes : liens transférés. --}}
    @if ($sharedAlerts > 0)
        <a href="{{ route('couple.guests.index', ['filtre' => 'transfere']) }}" class="mb-6 flex items-center justify-between gap-4 rounded-2xl bg-amber-50 px-5 py-4 text-sm text-amber-700 ring-1 ring-amber-500/20 transition hover:ring-amber-500/50">
            <span><strong>⚠ {{ $sharedAlerts }} invitation{{ $sharedAlerts > 1 ? 's ont' : ' a' }} été ouverte{{ $sharedAlerts > 1 ? 's' : '' }} sur plusieurs téléphones.</strong> Le lien a peut-être été transféré : vérifiez, et créez un nouveau lien si besoin.</span>
            <span aria-hidden="true">→</span>
        </a>
    @endif

    {{-- Bandeau : les mariés, la date et le compte à rebours. --}}
    <section class="pattern-lattice relative overflow-hidden rounded-[2rem] bg-ink-900 px-6 py-10 text-ivory-50 shadow-lift sm:px-12 sm:py-14">
        <div class="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full bg-gold-500/15 blur-3xl"></div>

        <div class="relative flex flex-col gap-10 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-[0.7rem] font-semibold uppercase tracking-[0.25em] text-gold-300">Le mariage de</p>
                <h1 class="mt-3 font-serif text-5xl font-medium italic leading-none sm:text-7xl">
                    {{ $wedding->groom_name }}<span class="mx-3 not-italic text-gold-400">&amp;</span>{{ $wedding->bride_name }}
                </h1>
                <p class="mt-5 font-serif text-xl text-ivory-200 sm:text-2xl">{{ ucfirst($wedding->wedding_date->translatedFormat('l j F Y')) }}</p>
                @if ($wedding->rsvp_deadline)
                    <p class="mt-2 text-sm text-ink-400">
                        Réponses attendues jusqu'au {{ $wedding->rsvp_deadline->translatedFormat('j F') }}
                        @unless ($wedding->isRsvpOpen()) · <span class="text-clay-500">clôturées</span> @endunless
                    </p>
                @endif
            </div>

            <div class="flex items-end gap-6">
                @if ($daysLeft > 0)
                    <div class="lg:text-right">
                        <p class="font-serif text-7xl font-medium leading-none text-gold-300 sm:text-8xl">{{ $daysLeft }}</p>
                        <p class="mt-2 text-xs uppercase tracking-[0.22em] text-ivory-200">{{ $daysLeft > 1 ? 'jours' : 'jour' }} avant le grand jour</p>
                    </div>
                @elseif ($daysLeft === 0)
                    <p class="font-serif text-5xl italic text-gold-300">C'est aujourd'hui !</p>
                @else
                    <p class="font-serif text-3xl italic text-gold-300">Félicitations aux jeunes mariés</p>
                @endif
            </div>
        </div>
    </section>

    {{-- Chiffres clés. --}}
    <section class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card relative overflow-hidden p-6 sm:col-span-2 lg:col-span-1">
            <p class="eyebrow">Personnes attendues</p>
            <p class="relative mt-3 font-serif text-6xl font-medium text-ink-900">{{ $stats['expected_people'] }}</p>
            <p class="relative mt-1 max-w-[12rem] text-sm text-ink-500">invités confirmés et leurs accompagnants</p>
            <x-application-logo class="pointer-events-none absolute -bottom-5 -right-5 h-24 w-auto text-gold-100/70" />
        </div>

        <div class="card p-6">
            <p class="eyebrow">Réponses reçues</p>
            <p class="mt-3 text-4xl font-semibold text-ink-900">{{ $answered }}<span class="text-xl font-medium text-ink-400"> / {{ $stats['total'] }}</span></p>

            {{-- Répartition confirmés / déclinés / en attente. --}}
            <div class="mt-5 flex h-2.5 overflow-hidden rounded-full bg-ivory-200">
                <div class="bg-sage-500" style="width: {{ $stats['confirmed'] / $total * 100 }}%"></div>
                <div class="bg-clay-500" style="width: {{ $stats['declined'] / $total * 100 }}%"></div>
            </div>
            <div class="mt-4 space-y-1.5 text-sm">
                <p class="flex justify-between"><span class="pill bg-sage-50 text-sage-700">Confirmés</span><span class="font-semibold">{{ $stats['confirmed'] }}</span></p>
                <p class="flex justify-between"><span class="pill bg-clay-50 text-clay-700">Déclinés</span><span class="font-semibold">{{ $stats['declined'] }}</span></p>
                <p class="flex justify-between"><span class="pill bg-amber-50 text-amber-700">En attente</span><span class="font-semibold">{{ $stats['pending'] }}</span></p>
            </div>
        </div>

        <div class="card p-6">
            <p class="eyebrow">Taux de réponse</p>
            <div class="mt-4 flex items-center gap-5">
                {{-- Anneau de progression. --}}
                <svg class="h-24 w-24 -rotate-90" viewBox="0 0 36 36">
                    <circle cx="18" cy="18" r="15.9" fill="none" class="stroke-ivory-200" stroke-width="3"/>
                    <circle cx="18" cy="18" r="15.9" fill="none" class="stroke-gold-500" stroke-width="3" stroke-linecap="round" stroke-dasharray="{{ $responseRate }} 100"/>
                </svg>
                <div>
                    <p class="text-4xl font-semibold text-ink-900">{{ $responseRate }}<span class="text-xl text-ink-400">%</span></p>
                    <p class="text-sm text-ink-500">des invités ont répondu</p>
                </div>
            </div>
        </div>

        <div class="card p-6">
            <p class="eyebrow">Invitations ouvertes</p>
            <p class="mt-3 text-4xl font-semibold text-ink-900">{{ $stats['opened'] }}<span class="text-xl font-medium text-ink-400"> / {{ $stats['total'] }}</span></p>
            <div class="mt-5 h-2.5 overflow-hidden rounded-full bg-ivory-200">
                <div class="h-full rounded-full bg-gradient-to-r from-gold-400 to-gold-600" style="width: {{ $openRate }}%"></div>
            </div>
            <p class="mt-4 text-sm text-ink-500">
                {{ $stats['sent'] }} envoyée(s) sur WhatsApp.
                @if ($stats['total'] - $stats['opened'] > 0)
                    {{ $stats['total'] - $stats['opened'] }} pas encore ouverte(s).
                @else
                    Toutes ont été ouvertes.
                @endif
            </p>
        </div>
    </section>

    {{-- Raccourcis : avant le mariage, l'envoi et les relances ; après, les remerciements et l'album. --}}
    @php
        $shortcuts = $isOver ? [
            ['couple.guests.send', ['groupe' => 'merci'], 'Remercier vos invités', $checkin['guests_in'].' invité(s) venu(s), un message chacun'],
            ['couple.album', [], 'L\'album photo', $photosCount.' photo(s) partagée(s) par vos invités'],
            ['couple.blessings', [], 'Les bénédictions vocales', $blessingsCount.' message(s) de vos proches'],
        ] : [
            ['couple.guests.send', ['groupe' => 'non_envoye'], 'Envoyer les invitations', ($stats['total'] - $stats['sent']).' pas encore envoyée(s)'],
            ['couple.guests.send', ['groupe' => 'en_attente'], 'Relancer les retardataires', $stats['pending'].' en attente de réponse'],
            ['couple.guests.create', [], 'Ajouter un invité', 'ou importer une liste Excel'],
            ['couple.seating', [], 'Plan de tables', 'Placez vos invités dans la salle'],
            ['couple.live', [], 'Le jour J en direct', 'Suivez les arrivées en temps réel'],
            ['couple.blessings', [], 'Les bénédictions vocales', $wedding->voice_blessings_enabled ? $blessingsCount.' message(s) reçu(s)' : 'Option à activer : la voix de vos proches'],
            ['couple.quiz', [], 'Le jeu des mariés', $wedding->quiz_enabled ? $quizCount.' question(s) prête(s)' : 'Option à activer : animez l\'attente'],
        ];

        // Le couple n'a accès qu'à l'envoi des invitations : le reste est préparé par l'équipe.
        $canManage = Auth::user()->can('manageGuests', $wedding);
        if (! $canManage) {
            $shortcuts = array_values(array_filter($shortcuts, fn (array $shortcut) => in_array($shortcut[0], \App\Http\Controllers\Couple\CoupleController::SENDING_ROUTES, true)));
        }
    @endphp
    <section class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($shortcuts as [$route, $params, $label, $hint])
            <a href="{{ route($route, $params) }}" class="card group flex items-center justify-between gap-4 p-5 transition hover:shadow-lift">
                <span>
                    <span class="block font-semibold text-ink-900">{{ $label }}</span>
                    <span class="block text-sm text-ink-500">{{ $hint }}</span>
                </span>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-ivory-100 text-gold-700 transition group-hover:bg-ink-900 group-hover:text-ivory-50">→</span>
            </a>
        @endforeach
    </section>

    {{-- Accueil le jour J : lien et PIN à transmettre au protocole. --}}
    @php
        $checkinMessage = "Bonjour ! Voici l'accès à l'accueil des invités du mariage de {$wedding->couple_names}.\n"
            ."Lien : {$wedding->checkin_url}\nCode PIN : {$wedding->checkin_pin}\n"
            .'Ouvrez le lien le jour J, saisissez le code, puis scannez les QR codes des invités.';
    @endphp
    <section class="card mt-8 flex flex-col gap-6 p-6 sm:p-8 lg:flex-row lg:items-center" x-data="{ copied: false }">
        <div class="flex-1">
            <p class="eyebrow">Le jour J</p>
            <h2 class="mt-2 font-serif text-3xl text-ink-900">L'accueil de vos invités</h2>
            <p class="mt-2 max-w-xl text-ink-500">
                Confiez ce lien et ce code à la personne de l'accueil. Elle scannera le QR code de chaque invité confirmé :
                vous saurez exactement qui est arrivé.
            </p>
            <div class="mt-5 flex flex-wrap items-center gap-3">
                <a href="https://wa.me/?text={{ rawurlencode($checkinMessage) }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 rounded-full bg-[#1F8F55] px-5 py-3 text-sm font-semibold text-white">
                    Envoyer au protocole sur WhatsApp
                </a>
                <button type="button" class="rounded-full border border-ivory-300 px-5 py-3 text-sm font-semibold text-ink-800 hover:border-gold-400"
                        x-on:click="navigator.clipboard.writeText(@js($wedding->checkin_url)); copied = true; setTimeout(() => copied = false, 2000)">
                    <span x-show="!copied">Copier le lien</span><span x-show="copied" x-cloak>Lien copié ✓</span>
                </button>
                <a href="{{ $wedding->checkin_url }}" target="_blank" class="text-sm font-semibold text-gold-700 underline-offset-4 hover:underline">Ouvrir l'accueil</a>
            </div>
        </div>
        <div class="flex gap-4 lg:w-80">
            <div class="flex-1 rounded-2xl bg-ink-900 p-5 text-center text-ivory-50">
                <p class="text-[0.65rem] font-semibold uppercase tracking-[0.2em] text-gold-300">Code PIN</p>
                <p class="mt-2 font-serif text-4xl tracking-[0.18em]">{{ $wedding->checkin_pin }}</p>
            </div>
            <div class="flex-1 rounded-2xl bg-ivory-100 p-5 text-center">
                <p class="text-[0.65rem] font-semibold uppercase tracking-[0.2em] text-gold-700">Entrées</p>
                <p class="mt-2 font-serif text-4xl text-ink-900">{{ $checkin['people_in'] }}<span class="text-xl text-ink-400">/{{ $checkin['expected_people'] }}</span></p>
            </div>
        </div>
    </section>

    <div class="mt-8 grid gap-8 lg:grid-cols-5">
        {{-- Programme en frise chronologique. --}}
        <section class="card p-6 sm:p-8 lg:col-span-3">
            <p class="eyebrow">Programme</p>
            <h2 class="mt-2 font-serif text-3xl text-ink-900">Les grands moments</h2>

            <ol class="relative mt-8 space-y-8 border-s border-gold-200 ps-8">
                @foreach ($events as $event)
                    <li class="relative">
                        <span class="absolute -start-[2.53rem] top-1 flex h-5 w-5 items-center justify-center rounded-full bg-white ring-2 ring-gold-400">
                            <span class="h-2 w-2 rounded-full bg-gold-500"></span>
                        </span>
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-gold-600">
                            {{ ucfirst($event->starts_at->translatedFormat('l j F')) }} · {{ $event->starts_at->format('H\hi') }}
                        </p>
                        <h3 class="mt-1 font-serif text-2xl text-ink-900">{{ $event->title }}</h3>
                        <p class="mt-1 text-sm text-ink-600">{{ $event->venue_name }}@if ($event->address) <span class="text-ink-400">— {{ $event->address }}</span>@endif</p>
                        @php $es = $eventStats[$event->id] ?? ['confirmed' => 0, 'declined' => 0, 'expected_people' => 0]; @endphp
                        <div class="mt-3 flex flex-wrap gap-2 text-xs">
                            <span class="rounded-full bg-ivory-100 px-3 py-1 font-medium text-ink-600">{{ $event->type->label() }}</span>
                            <span class="rounded-full bg-ivory-100 px-3 py-1 font-medium text-ink-600">{{ $event->guests_count }} invité(s) convié(s)</span>
                            {{-- Réponse par événement : le compte exact pour le traiteur. --}}
                            <span class="rounded-full bg-sage-50 px-3 py-1 font-semibold text-sage-700">{{ $es['expected_people'] }} personne{{ $es['expected_people'] > 1 ? 's' : '' }} attendue{{ $es['expected_people'] > 1 ? 's' : '' }}</span>
                            @if ($es['declined'])
                                <span class="rounded-full bg-clay-50 px-3 py-1 font-medium text-clay-700">{{ $es['declined'] }} absent{{ $es['declined'] > 1 ? 's' : '' }}</span>
                            @endif
                            @if ($event->dress_code)
                                <span class="rounded-full bg-gold-100 px-3 py-1 font-medium text-gold-700">{{ $event->dress_code }}</span>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Derniers mots des invités. --}}
        <section class="card p-6 sm:p-8 lg:col-span-2">
            <p class="eyebrow">Mots doux</p>
            <h2 class="mt-2 font-serif text-3xl text-ink-900">Vos invités vous écrivent</h2>

            <div class="mt-6 space-y-4">
                @forelse ($latestMessages as $guest)
                    <figure class="rounded-2xl bg-ivory-100/70 p-5">
                        <blockquote class="font-serif text-lg italic leading-relaxed text-ink-800">«&nbsp;{!! preg_replace('/\s+([!?:;»])/u', '&nbsp;$1', e($guest->message_to_couple)) !!}&nbsp;»</blockquote>
                        <figcaption class="mt-3 flex items-center justify-between text-sm">
                            <span class="font-semibold text-ink-700">{{ $guest->display_name }}</span>
                            @if ($guest->rsvp_status === \App\Enums\RsvpStatus::Confirme)
                                <span class="pill bg-sage-50 text-sage-700">Sera présent(e)</span>
                            @else
                                <span class="pill bg-clay-50 text-clay-700">Absent(e)</span>
                            @endif
                        </figcaption>
                    </figure>
                @empty
                    <p class="text-ink-500">Les messages de vos invités apparaîtront ici.</p>
                @endforelse
            </div>
        </section>
    </div>

    {{-- Préférences : e-mails à chaque réponse ou récapitulatif du soir (réglées par l'équipe). --}}
    @if ($canManage)
    <form method="POST" action="{{ route('couple.settings') }}" class="card mt-8 flex flex-col gap-5 p-6 sm:p-8 lg:flex-row lg:items-center lg:justify-between">
        @csrf @method('PUT')
        <div>
            <p class="eyebrow">Notifications</p>
            <h2 class="mt-2 font-serif text-2xl text-ink-900">Être prévenus des réponses</h2>
            <p class="mt-1 max-w-xl text-sm text-ink-500">Chaque réponse s'affiche dans la cloche, en haut de l'écran. Par e-mail ({{ Auth::user()->email }}), choisissez le rythme qui vous convient.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <select name="notify_mode" aria-label="Fréquence des e-mails" class="rounded-full border-ivory-300 bg-white py-2.5 pl-4 pr-10 text-sm font-semibold text-ink-800 focus:border-gold-400 focus:ring-gold-100">
                @foreach (\App\Enums\NotifyMode::cases() as $mode)
                    <option value="{{ $mode->value }}" @selected($wedding->notify_mode === $mode)>{{ $mode->label() }}</option>
                @endforeach
            </select>
            <x-primary-button class="py-2.5">Enregistrer</x-primary-button>
        </div>
    </form>
    @endif
</x-app-layout>
