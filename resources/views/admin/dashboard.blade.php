{{-- Espace admin : tous les mariages et leurs chiffres. --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="eyebrow">Espace administrateur</p>
                <h1 class="mt-2 font-serif text-5xl font-medium text-ink-900">Les <span class="italic text-gold-600">mariages</span></h1>
            </div>
            <a href="{{ route('admin.weddings.create') }}" class="inline-flex items-center gap-2 self-start rounded-full bg-ink-900 px-6 py-3 text-sm font-semibold text-ivory-50 shadow-soft hover:bg-ink-800 sm:self-auto">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z"/></svg>
                Nouveau mariage
            </a>
        </div>
    </x-slot>

    @if (session('status'))
        <div class="mb-6 rounded-2xl bg-sage-50 px-5 py-4 text-sm font-medium text-sage-700">{{ session('status') }}</div>
    @endif

    <section class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([
            ['Mariages actifs', $totals['active']],
            ['À venir', $totals['upcoming']],
            ['Invités au total', $totals['guests']],
            ['Réponses reçues', $totals['answered']],
            ['Formules payées', $totals['paid']],
            ['Encaissé (FCFA)', number_format($totals['revenue'], 0, ',', ' ')],
            ['Organisateurs', $totals['organizers']],
            ['Invitations ouvertes', $totals['opened']],
        ] as [$label, $value])
            <div class="card p-5 sm:p-6">
                <p class="eyebrow">{{ $label }}</p>
                <p class="mt-2 font-serif text-5xl font-medium text-ink-900">{{ $value }}</p>
            </div>
        @endforeach
    </section>

    {{-- Vrais mariages, ou invitations de démonstration (vitrine des thèmes), rangées à part. --}}
    <div class="mt-8 flex flex-wrap items-center justify-between gap-3">
        <h2 class="font-serif text-2xl text-ink-900">{{ $showDemos ? 'Invitations de démonstration' : 'Vos mariages' }}</h2>
        @if ($showDemos)
            <a href="{{ route('admin.dashboard') }}" class="text-sm font-semibold text-gold-700 underline-offset-4 hover:underline">← Retour à vos mariages</a>
        @elseif ($demoCount > 0)
            <a href="{{ route('admin.dashboard', ['demos' => 1]) }}" class="text-sm text-ink-500 underline-offset-4 hover:underline">Démonstrations de la page d'accueil ({{ $demoCount }})</a>
        @endif
    </div>
    @if ($showDemos)
        <p class="mt-2 text-sm text-ink-500">Ce sont les exemples ouverts par « Voir la démo » sur la page d'accueil. Ils ne comptent pas dans vos chiffres : ne les supprimez pas.</p>
    @endif

    <section class="mt-4 space-y-4">
        @forelse ($weddings as $wedding)
            @php
                $answered = $wedding->confirmed_count + $wedding->declined_count;
                $rate = $wedding->guests_count ? round($answered / $wedding->guests_count * 100) : 0;
            @endphp
            <article @class(['card flex flex-col gap-6 p-6 transition hover:shadow-lift lg:flex-row lg:items-center', 'opacity-60' => ! $wedding->is_active])>
                <a href="{{ route('weddings.edit', $wedding) }}" class="flex min-w-0 flex-1 items-center gap-5">
                    @php $swatch = $wedding->theme->preview(); @endphp
                    <span class="relative h-14 w-14 shrink-0 overflow-hidden rounded-2xl ring-1 ring-ivory-200"
                          style="background: {{ $wedding->custom_colors ? 'linear-gradient(135deg, '.($wedding->custom_colors['background'] ?? '#FBF8F2').' 0%, '.($wedding->custom_colors['accent'] ?? '#B08D4A').' 100%)' : $swatch['bg'] }}"
                          title="{{ $wedding->theme->label() }}">
                        <span class="absolute inset-x-0 top-0 h-1.5" style="background: {{ $swatch['band'] }}"></span>
                    </span>
                    <div class="min-w-0">
                        <h2 class="truncate font-serif text-3xl text-ink-900">{{ $wedding->couple_names }}</h2>
                        @if ($wedding->label && $wedding->label !== 'Mariage')
                            <p class="mt-1.5 inline-flex max-w-full rounded-full bg-gold-100 px-3 py-1 text-xs font-semibold text-gold-700" title="{{ $wedding->label }}"><span class="truncate">{{ $wedding->label }}</span></p>
                        @endif
                        <p class="mt-0.5 text-sm text-ink-500">
                            {{ ucfirst($wedding->wedding_date->translatedFormat('l j F Y')) }} · {{ $wedding->theme->label() }}
                        </p>
                        <p class="mt-0.5 truncate text-sm text-ink-400">
                            {{ $wedding->user?->email ?? 'Pas encore de compte couple' }}
                            @if ($wedding->organizer) · organisé par {{ $wedding->organizer->name }} @endif
                        </p>
                        @if ($wedding->isPaid())
                            <p class="mt-2 flex flex-wrap gap-2 text-xs">
                                <span class="pill bg-gold-100 text-gold-700">{{ $wedding->plan->label() }}</span>
                            </p>
                        @endif
                    </div>
                </a>

                <dl class="grid grid-cols-4 gap-4 text-center lg:w-[24rem]">
                    <div><dt class="text-[0.65rem] text-ink-400 sm:text-xs">Événements</dt><dd class="mt-1 text-xl font-semibold">{{ $wedding->events_count }}</dd></div>
                    <div><dt class="text-[0.65rem] text-ink-400 sm:text-xs">Invités</dt><dd class="mt-1 text-xl font-semibold">{{ $wedding->guests_count }}</dd></div>
                    <div><dt class="text-[0.65rem] text-ink-400 sm:text-xs">Confirmés</dt><dd class="mt-1 text-xl font-semibold text-sage-700">{{ $wedding->confirmed_count }}</dd></div>
                    <div><dt class="text-[0.65rem] text-ink-400 sm:text-xs">Ouvertes</dt><dd class="mt-1 text-xl font-semibold">{{ $wedding->opened_count }}</dd></div>
                </dl>

                {{-- Réponses, état et actions. Mettre hors ligne se fait depuis la fiche (Accès), jamais d'un clic ici. --}}
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center lg:w-[25rem] lg:shrink-0">
                    <div class="flex-1">
                        <div class="flex items-center justify-between gap-3 text-xs text-ink-500">
                            <span>Réponses · {{ $rate }}%</span>
                            <span @class(['inline-flex items-center gap-1.5 whitespace-nowrap font-semibold', 'text-sage-700' => $wedding->is_active, 'text-ink-400' => ! $wedding->is_active])>
                                <span @class(['h-1.5 w-1.5 rounded-full', 'bg-sage-500' => $wedding->is_active, 'bg-ink-400' => ! $wedding->is_active])></span>
                                {{ $wedding->is_active ? 'En ligne' : 'Hors ligne' }}
                            </span>
                        </div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-ivory-200">
                            <div class="h-full rounded-full bg-gold-500" style="width: {{ $rate }}%"></div>
                        </div>
                    </div>
                    <div class="flex shrink-0 gap-2">
                        <form method="POST" action="{{ route('admin.weddings.manage', $wedding) }}">
                            @csrf
                            <button class="whitespace-nowrap rounded-full bg-ink-900 px-4 py-2 text-sm font-semibold text-ivory-50 hover:bg-ink-800">Invités</button>
                        </form>
                        <a href="{{ route('weddings.edit', $wedding) }}" class="whitespace-nowrap rounded-full border border-ivory-300 px-4 py-2 text-sm font-semibold text-ink-800 hover:border-gold-400">Fiche du mariage</a>
                    </div>
                </div>
            </article>
        @empty
            <div class="card p-12 text-center">
                <x-application-logo class="mx-auto h-12 w-auto text-gold-300" />
                <p class="mt-5 font-serif text-2xl text-ink-700">Aucun mariage pour l'instant.</p>
                <a href="{{ route('admin.weddings.create') }}" class="mt-5 inline-block rounded-full bg-ink-900 px-6 py-3 text-sm font-semibold text-ivory-50">Créer le premier</a>
            </div>
        @endforelse
    </section>
</x-app-layout>
