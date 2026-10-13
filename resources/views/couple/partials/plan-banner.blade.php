{{-- Version d'essai ou formule presque pleine : nombre d'invitations restantes. --}}
@php
    $max = $wedding->maxGuests();
    $used = $wedding->guests()->count();
    $remaining = $max === null ? null : max(0, $max - $used);
    $showBanner = ! $wedding->isPaid() || ($remaining !== null && $remaining <= max(5, (int) ceil($max * 0.1)));
@endphp

@if ($showBanner)
    <div class="mb-6 flex flex-col gap-4 overflow-hidden rounded-2xl bg-ink-900 px-5 py-4 text-ivory-50 shadow-soft sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-4">
            <div class="relative h-12 w-12 shrink-0">
                <svg class="h-12 w-12 -rotate-90" viewBox="0 0 36 36" aria-hidden="true">
                    <circle cx="18" cy="18" r="15.9" fill="none" stroke="currentColor" class="text-white/10" stroke-width="3"/>
                    <circle cx="18" cy="18" r="15.9" fill="none" stroke="currentColor" class="text-gold-400" stroke-width="3" stroke-linecap="round" stroke-dasharray="{{ $max ? min(100, round($used / $max * 100)) : 0 }} 100"/>
                </svg>
                <span class="absolute inset-0 flex items-center justify-center text-xs font-bold">{{ $used }}</span>
            </div>
            <div>
                <p class="font-semibold">
                    @if (! $wedding->isPaid())
                        Version d'essai · {{ $used }} / {{ $max }} invitations
                    @elseif ($remaining === 0)
                        Formule {{ $wedding->plan->label() }} complète
                    @else
                        Plus que {{ $remaining }} invitation{{ $remaining > 1 ? 's' : '' }} dans votre formule
                    @endif
                </p>
                <p class="text-sm text-ivory-200/70">
                    {{ $wedding->isPaid() ? 'Passez à la formule supérieure pour inviter plus de monde.' : 'Tout est déjà disponible. Choisissez votre formule pour inviter tout le monde.' }}
                </p>
            </div>
        </div>
        <a href="{{ route('couple.plan') }}" class="inline-flex shrink-0 items-center justify-center rounded-full bg-gradient-to-r from-gold-400 to-gold-500 px-5 py-2.5 text-sm font-semibold text-ink-900 hover:brightness-105">
            {{ $wedding->isPaid() ? 'Changer de formule' : 'Choisir ma formule' }}
        </a>
    </div>
@endif
