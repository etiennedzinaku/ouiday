{{-- Accueil admin (la gestion complète des mariages arrive en phase 5). --}}
@php
    // Pastille de couleur représentant chaque thème.
    $swatches = [
        'royal_kente' => 'from-[#C9A227] via-[#1F5135] to-[#7A3E1D]',
        'elegance_or' => 'from-[#F7F1E5] via-[#E9DCC0] to-[#B98E3E]',
        'jardin_floral' => 'from-[#F6D6DA] via-[#E8EEDF] to-[#C7B8E0]',
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">Espace administrateur</p>
        <h1 class="mt-2 font-serif text-5xl font-medium text-ink-900">Les <span class="italic text-gold-600">mariages</span></h1>
    </x-slot>

    <section class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([
            ['Mariages actifs', $totals['active']],
            ['À venir', $totals['upcoming']],
            ['Invités au total', $totals['guests']],
            ['Réponses reçues', $totals['answered']],
        ] as [$label, $value])
            <div class="card p-5 sm:p-6">
                <p class="eyebrow">{{ $label }}</p>
                <p class="mt-2 font-serif text-5xl font-medium text-ink-900">{{ $value }}</p>
            </div>
        @endforeach
    </section>

    <section class="mt-8 space-y-4">
        @forelse ($weddings as $wedding)
            @php
                $answered = $wedding->confirmed_count + $wedding->declined_count;
                $rate = $wedding->guests_count ? round($answered / $wedding->guests_count * 100) : 0;
            @endphp
            <article class="card flex flex-col gap-6 p-6 transition hover:shadow-lift lg:flex-row lg:items-center">
                <div class="flex min-w-0 flex-1 items-center gap-5">
                    <span class="h-14 w-14 shrink-0 rounded-2xl bg-gradient-to-br {{ $swatches[$wedding->theme->value] ?? '' }} ring-1 ring-ivory-200" title="{{ $wedding->theme->label() }}"></span>
                    <div class="min-w-0">
                        <h2 class="truncate font-serif text-3xl text-ink-900">{{ $wedding->couple_names }}</h2>
                        <p class="mt-0.5 text-sm text-ink-500">
                            {{ ucfirst($wedding->wedding_date->translatedFormat('l j F Y')) }} · Thème {{ $wedding->theme->label() }}
                        </p>
                        <p class="mt-0.5 truncate text-sm text-ink-400">{{ $wedding->user?->email ?? 'Aucun compte couple' }}</p>
                    </div>
                </div>

                <dl class="grid grid-cols-4 gap-4 text-center lg:w-[26rem]">
                    <div><dt class="text-xs text-ink-400">Événements</dt><dd class="mt-1 text-xl font-semibold">{{ $wedding->events_count }}</dd></div>
                    <div><dt class="text-xs text-ink-400">Invités</dt><dd class="mt-1 text-xl font-semibold">{{ $wedding->guests_count }}</dd></div>
                    <div><dt class="text-xs text-ink-400">Confirmés</dt><dd class="mt-1 text-xl font-semibold text-sage-700">{{ $wedding->confirmed_count }}</dd></div>
                    <div><dt class="text-xs text-ink-400">Ouvertes</dt><dd class="mt-1 text-xl font-semibold">{{ $wedding->opened_count }}</dd></div>
                </dl>

                <div class="flex items-center gap-4 lg:w-48">
                    <div class="flex-1">
                        <div class="flex justify-between text-xs text-ink-500"><span>Réponses</span><span>{{ $rate }}%</span></div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-ivory-200">
                            <div class="h-full rounded-full bg-gold-500" style="width: {{ $rate }}%"></div>
                        </div>
                    </div>
                    @if ($wedding->is_active)
                        <span class="pill bg-sage-50 text-sage-700">Actif</span>
                    @else
                        <span class="pill bg-ivory-100 text-ink-500">Inactif</span>
                    @endif
                </div>
            </article>
        @empty
            <div class="card p-12 text-center">
                <p class="font-serif text-2xl text-ink-700">Aucun mariage pour l'instant.</p>
            </div>
        @endforelse
    </section>
</x-app-layout>
