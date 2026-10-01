{{-- Tableau de bord du couple (la gestion des invités arrive en phase 4). --}}
@php
    $total = max($stats['total'], 1);
    $answered = $stats['confirmed'] + $stats['declined'];
    $responseRate = (int) round($answered / $total * 100);
    $openRate = (int) round($stats['opened'] / $total * 100);
@endphp

<x-app-layout>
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
                @if ($stats['total'] - $stats['opened'] > 0)
                    {{ $stats['total'] - $stats['opened'] }} invité(s) n'ont pas encore ouvert leur lien.
                @else
                    Tous vos invités ont ouvert leur invitation.
                @endif
            </p>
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
                        <div class="mt-3 flex flex-wrap gap-2 text-xs">
                            <span class="rounded-full bg-ivory-100 px-3 py-1 font-medium text-ink-600">{{ $event->type->label() }}</span>
                            <span class="rounded-full bg-ivory-100 px-3 py-1 font-medium text-ink-600">{{ $event->guests_count }} invité(s) convié(s)</span>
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
</x-app-layout>
