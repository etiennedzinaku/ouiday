{{-- Espace organisateur (wedding planner) : tous ses mariages, et la création d'un nouveau. --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="eyebrow">{{ Auth::user()->name }}</p>
                <h1 class="mt-2 font-serif text-5xl font-medium text-ink-900">Vos <span class="italic text-gold-600">mariages</span></h1>
                <p class="mt-2 text-ink-500">{{ $upcoming->count() }} à venir · {{ $past->count() }} passé{{ $past->count() > 1 ? 's' : '' }}</p>
            </div>
            <a href="#nouveau" class="inline-flex items-center gap-2 self-start rounded-full bg-ink-900 px-6 py-3 text-sm font-semibold text-ivory-50 shadow-soft hover:bg-ink-800 sm:self-auto">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z"/></svg>
                Nouveau mariage
            </a>
        </div>
    </x-slot>

    @if (session('status'))
        <div class="mb-6 rounded-2xl bg-sage-50 px-5 py-4 text-sm font-medium text-sage-700">{{ session('status') }}</div>
    @endif

    @foreach (['À venir' => $upcoming, 'Passés' => $past] as $title => $weddings)
        @continue($weddings->isEmpty() && $title === 'Passés')
        <section class="mb-10">
            <h2 class="mb-4 font-serif text-3xl text-ink-900">{{ $title }}</h2>

            @if ($weddings->isEmpty())
                <div class="card px-6 py-12 text-center">
                    <x-application-logo class="mx-auto h-12 w-auto text-gold-300" />
                    <p class="mt-5 font-serif text-2xl text-ink-900">Aucun mariage pour l'instant</p>
                    <p class="mt-2 text-ink-500">Créez le premier ci-dessous : il démarre en version d'essai.</p>
                </div>
            @else
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($weddings as $wedding)
                        @php
                            $answered = $wedding->guests_count - $wedding->pending_count;
                            $rate = $wedding->guests_count ? round($answered / $wedding->guests_count * 100) : 0;
                            $days = (int) now()->startOfDay()->diffInDays($wedding->wedding_date->copy()->startOfDay(), false);
                        @endphp
                        <article @class(['card flex flex-col p-6 transition', 'ring-2 ring-gold-400' => $currentId === $wedding->id])>
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-gold-600">{{ ucfirst($wedding->wedding_date->translatedFormat('D j F Y')) }}</p>
                                    <h3 class="mt-1 truncate font-serif text-3xl text-ink-900">{{ $wedding->couple_names }}</h3>
                                </div>
                                @if ($days >= 0)
                                    <span class="shrink-0 rounded-full bg-ivory-100 px-3 py-1 text-xs font-semibold text-ink-600">{{ $days === 0 ? 'Aujourd\'hui' : 'J-'.$days }}</span>
                                @endif
                            </div>

                            <div class="mt-5 grid grid-cols-3 gap-2 text-center">
                                <div class="rounded-xl bg-ivory-100/70 py-3"><p class="font-serif text-2xl text-ink-900">{{ $wedding->guests_count }}</p><p class="text-[0.7rem] text-ink-500">invités</p></div>
                                <div class="rounded-xl bg-sage-50 py-3"><p class="font-serif text-2xl text-sage-700">{{ $wedding->confirmed_count }}</p><p class="text-[0.7rem] text-ink-500">confirmés</p></div>
                                <div class="rounded-xl bg-ivory-100/70 py-3"><p class="font-serif text-2xl text-ink-900">{{ $rate }}%</p><p class="text-[0.7rem] text-ink-500">ont répondu</p></div>
                            </div>

                            <p class="mt-4 flex flex-wrap gap-2 text-xs">
                                <span @class(['pill', 'bg-sage-50 text-sage-700' => $wedding->isPaid(), 'bg-amber-50 text-amber-700' => ! $wedding->isPaid()])>
                                    {{ $wedding->isPaid() ? 'Formule '.$wedding->plan->label() : 'Version d\'essai' }}
                                </span>
                                <span class="pill bg-ivory-100 text-ink-600">{{ $wedding->user ? 'Couple connecté' : 'Pas encore de compte couple' }}</span>
                            </p>

                            <div class="mt-6 flex flex-wrap gap-2 pt-1">
                                <form method="POST" action="{{ route('organizer.weddings.select', $wedding) }}" class="flex-1">
                                    @csrf
                                    <button class="w-full rounded-full bg-ink-900 px-5 py-2.5 text-sm font-semibold text-ivory-50 hover:bg-ink-800">Gérer</button>
                                </form>
                                <a href="{{ route('weddings.edit', $wedding) }}" class="rounded-full border border-ivory-300 px-5 py-2.5 text-sm font-semibold text-ink-800 hover:border-gold-400">Invitation</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    @endforeach

    {{-- Nouveau mariage. --}}
    <section id="nouveau" class="scroll-mt-24">
        <h2 class="mb-4 font-serif text-3xl text-ink-900">Nouveau <span class="italic text-gold-600">mariage</span></h2>
        <form method="POST" action="{{ route('organizer.weddings.store') }}" class="card space-y-8 p-6 sm:p-10">
            @csrf
            @include('weddings.partials.setup-fields')
            <p class="text-sm text-ink-500">Le mariage démarre en version d'essai ({{ config('ouiday.trial_max_guests') }} invitations). Vous pourrez créer le compte du couple depuis sa fiche, pour qu'il suive ses réponses.</p>
            <x-primary-button class="w-full py-4 text-base sm:w-auto">Créer le mariage</x-primary-button>
        </form>
    </section>
</x-app-layout>
