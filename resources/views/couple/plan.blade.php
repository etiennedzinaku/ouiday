{{-- Choix de la formule et paiement Mobile Money. --}}
<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ $wedding->couple_names }}</p>
        <h1 class="mt-2 font-serif text-5xl font-medium text-ink-900">Votre <span class="italic text-gold-600">formule</span></h1>
        <p class="mt-2 max-w-2xl text-ink-500">
            Un seul paiement pour tout le mariage, par Mobile Money (T-Money, Flooz). Pas d'abonnement.
            Vous avez {{ $guestCount }} invitation{{ $guestCount > 1 ? 's' : '' }} aujourd'hui.
        </p>
    </x-slot>

    @if (session('paid'))
        <div class="mb-8 overflow-hidden rounded-[2rem] bg-ink-900 px-6 py-8 text-center text-ivory-50 shadow-lift sm:px-10">
            <p class="text-4xl" aria-hidden="true">🎉</p>
            <p class="mt-3 font-serif text-4xl italic">Merci, c'est validé !</p>
            <p class="mt-2 text-ivory-200/80">La formule {{ session('paid') }} est active. Vous pouvez inviter tout votre monde.</p>
            <a href="{{ route('couple.guests.index') }}" class="mt-6 inline-flex rounded-full bg-gradient-to-r from-gold-400 to-gold-500 px-6 py-3 text-sm font-semibold text-ink-900">Gérer mes invités</a>
        </div>
    @elseif (session('status'))
        <div class="mb-6 rounded-2xl bg-amber-50 px-5 py-4 text-sm font-medium text-amber-700">{{ session('status') }}</div>
    @endif

    @if ($simulation)
        <div class="mb-6 flex items-start gap-3 rounded-2xl border border-dashed border-gold-400 bg-gold-100/40 px-5 py-4 text-sm text-ink-700">
            <span aria-hidden="true">🧪</span>
            <span><strong>Mode simulation :</strong> le paiement en ligne n'est pas encore branché. Tout le parcours fonctionne, mais aucun argent n'est débité.</span>
        </div>
    @endif

    <div class="grid gap-5 lg:grid-cols-3">
        @foreach ($plans as $plan)
            @php
                $isCurrent = $wedding->plan === $plan && $wedding->isPaid();
                $isLower = $wedding->isPaid() && $plan->price() <= $wedding->plan->price() && ! $isCurrent;
                $toPay = $wedding->isPaid() ? max(0, $plan->price() - $wedding->plan->price()) : $plan->price();
                $tooSmall = $plan->maxGuests() !== null && $guestCount > $plan->maxGuests();
            @endphp
            <article @class([
                'relative flex flex-col rounded-[1.75rem] p-7 transition',
                'bg-ink-900 text-ivory-50 shadow-lift ring-1 ring-gold-500/40' => $plan->isHighlighted(),
                'card' => ! $plan->isHighlighted(),
                'opacity-60' => $isLower,
            ])>
                @if ($plan->isHighlighted())
                    <span class="absolute -top-3 left-7 rounded-full bg-gradient-to-r from-gold-400 to-gold-500 px-3 py-1 text-xs font-bold uppercase tracking-[0.14em] text-ink-900">Le plus choisi</span>
                @endif
                <p @class(['text-xs font-semibold uppercase tracking-[0.2em]', 'text-gold-300' => $plan->isHighlighted(), 'text-gold-600' => ! $plan->isHighlighted()])>{{ $plan->label() }}</p>
                <p class="mt-3 font-serif text-5xl font-medium">{{ number_format($plan->price(), 0, ',', ' ') }} <span class="text-xl opacity-60">FCFA</span></p>
                <p @class(['mt-2 text-sm', 'text-ivory-200/70' => $plan->isHighlighted(), 'text-ink-500' => ! $plan->isHighlighted()])>{{ $plan->tagline() }}</p>

                <ul class="mt-6 flex-1 space-y-3 text-sm">
                    @foreach ($plan->features() as $feature)
                        <li class="flex gap-3">
                            <svg @class(['mt-0.5 h-4 w-4 shrink-0', 'text-gold-300' => $plan->isHighlighted(), 'text-gold-600' => ! $plan->isHighlighted()]) viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.58l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                            {{ $feature }}
                        </li>
                    @endforeach
                </ul>

                <div class="mt-8">
                    @if ($isCurrent)
                        <p class="rounded-full bg-sage-50 px-5 py-3 text-center text-sm font-semibold text-sage-700">Votre formule actuelle</p>
                    @elseif ($isLower)
                        <p @class(['rounded-full px-5 py-3 text-center text-sm', 'text-ivory-200/60' => $plan->isHighlighted(), 'text-ink-400' => ! $plan->isHighlighted()])>Incluse dans votre formule</p>
                    @elseif ($tooSmall)
                        <p class="rounded-full bg-amber-50 px-5 py-3 text-center text-xs font-semibold text-amber-700">Vous avez déjà {{ $guestCount }} invitations : cette formule en permet {{ $plan->maxGuests() }}.</p>
                    @else
                        <form method="POST" action="{{ route('couple.plan.checkout') }}">
                            @csrf
                            <input type="hidden" name="plan" value="{{ $plan->value }}">
                            <button @class([
                                'w-full rounded-full px-5 py-3.5 text-sm font-semibold transition',
                                'bg-gradient-to-r from-gold-400 to-gold-500 text-ink-900 hover:brightness-105' => $plan->isHighlighted(),
                                'bg-ink-900 text-ivory-50 hover:bg-ink-800' => ! $plan->isHighlighted(),
                            ])>
                                {{ $wedding->isPaid() ? 'Passer à '.$plan->label().' · '.number_format($toPay, 0, ',', ' ').' FCFA' : 'Choisir '.$plan->label() }}
                            </button>
                        </form>
                    @endif
                </div>
            </article>
        @endforeach
    </div>

    @if ($payments->isNotEmpty())
        <section class="card mt-8 p-6 sm:p-8">
            <p class="eyebrow">Historique</p>
            <h2 class="mt-2 font-serif text-2xl text-ink-900">Vos paiements</h2>
            <ul class="mt-4 divide-y divide-ivory-200 text-sm">
                @foreach ($payments as $payment)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                        <span class="font-semibold text-ink-900">Formule {{ $payment->plan->label() }}</span>
                        <span class="text-ink-500">{{ $payment->paid_at?->translatedFormat('j F Y') }} · {{ $payment->provider === 'manuel' ? 'réglé auprès de l\'équipe' : 'Mobile Money' }}</span>
                        <span class="font-semibold text-ink-900">{{ number_format($payment->amount, 0, ',', ' ') }} FCFA</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <p class="mt-8 text-center text-sm text-ink-500">
        Une question avant de choisir ?
        <a href="https://wa.me/{{ config('ouiday.contact_whatsapp') }}" target="_blank" rel="noopener" class="font-semibold text-gold-700 underline-offset-4 hover:underline">Écrivez-nous sur WhatsApp</a>
    </p>
</x-app-layout>
