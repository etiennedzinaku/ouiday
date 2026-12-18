{{--
    Page d'attente après la déclaration du paiement. Elle interroge le
    serveur toutes les 20 secondes et se recharge quand l'état change.
--}}
@php
    use App\Support\Surprise\Payments;
    $fcfa = fn (int $amount) => number_format($amount, 0, ',', ' ').' F';
@endphp
<x-surprise.layout title="Vérification du paiement" :noindex="true">
    <div class="mx-auto flex min-h-screen max-w-xl flex-col px-5 pb-12 pt-4 sm:px-8"
         x-data="{ state: @js($state), init() {
             if (this.state !== 'pending') return;
             setInterval(async () => {
                 try {
                     const response = await fetch(@js(route('surprise.payment.status', $card->owner_token)), { headers: { Accept: 'application/json' } });
                     const json = await response.json();
                     if (json.state !== this.state) window.location.reload();
                 } catch {}
             }, 20000);
         } }">
        <div class="flex items-center justify-between">
            <a href="{{ route('surprise.builder.edit', $card->owner_token) }}" class="flex h-10 w-10 items-center justify-center rounded-full text-ivory-200/70 transition hover:text-gold-200" aria-label="Retour à ma carte">
                @include('surprise.partials.icon', ['name' => 'arrow-left', 'class' => 'h-5 w-5'])
            </a>
            <x-brand dark class="scale-90" />
            <span class="w-10"></span>
        </div>

        <div class="flex flex-1 flex-col items-center justify-center py-12 text-center">
            @switch($state)
                @case(Payments::STATE_PENDING)
                    <span class="flex h-20 w-20 items-center justify-center rounded-full border border-gold-300/30 text-gold-200 shadow-[0_0_40px_rgba(246,231,184,0.15)]">
                        @include('surprise.partials.icon', ['name' => 'hourglass', 'class' => 'h-9 w-9 animate-[spin_6s_ease-in-out_infinite]'])
                    </span>
                    <p class="mt-8 text-xs font-semibold uppercase tracking-[0.24em] text-gold-300">Carte pour {{ $card->recipient_name }}</p>
                    <h1 class="mt-3 font-serif text-5xl font-medium">Vérification en cours</h1>
                    <p class="mt-4 max-w-sm text-ivory-200/75">Validation en général sous 30 min, entre 7h et 22h. Cette page se met à jour toute seule.</p>

                    <dl class="mt-8 w-full max-w-sm divide-y divide-ivory-50/10 rounded-3xl border border-ivory-50/10 bg-ivory-50/[0.04] text-left text-sm">
                        <div class="flex justify-between gap-4 px-5 py-3"><dt class="text-ivory-200/60">Montant</dt><dd class="font-semibold">{{ $fcfa($payment->amount_expected) }}</dd></div>
                        <div class="flex justify-between gap-4 px-5 py-3"><dt class="text-ivory-200/60">Réseau</dt><dd>{{ $payment->network->label() }}</dd></div>
                        <div class="flex justify-between gap-4 px-5 py-3"><dt class="text-ivory-200/60">ID</dt><dd class="truncate font-mono">{{ $payment->transaction_id }}</dd></div>
                    </dl>

                    @if ($canContact)
                        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="mt-8 flex items-center gap-2 rounded-full bg-[#25D366] px-6 py-3.5 font-semibold text-ink-900 transition hover:brightness-110">
                            @include('surprise.partials.icon', ['name' => 'whatsapp', 'class' => 'h-5 w-5'])
                            Me contacter
                        </a>
                    @else
                        <p class="mt-8 text-sm text-ivory-200/50">Toujours rien à {{ $contactAt->format('H\hi') }} ? Un bouton apparaîtra ici pour nous écrire.</p>
                    @endif
                    @break

                @case(Payments::STATE_REJECTED)
                    <span class="flex h-20 w-20 items-center justify-center rounded-full border border-clay-500/40 text-clay-500">
                        @include('surprise.partials.icon', ['name' => 'alert', 'class' => 'h-9 w-9'])
                    </span>
                    <h1 class="mt-8 font-serif text-5xl font-medium">Paiement non validé</h1>
                    <p class="mt-4 max-w-sm text-ivory-200/75">
                        {{ $payment->rejection_reason?->label() }}.
                        @if ($payment->rejection_reason === \App\Enums\Surprise\RejectionReason::WrongAmount)
                            Nous avons reçu {{ $fcfa((int) $payment->amount_received) }}, il manque {{ $fcfa($card->amountDue()) }}.
                        @endif
                        @if ($payment->rejection_note) « {{ $payment->rejection_note }} » @endif
                    </p>
                    <a href="{{ route('surprise.payment.show', $card->owner_token) }}" class="mt-8 rounded-full bg-gradient-to-r from-gold-300 via-gold-400 to-gold-500 px-7 py-4 font-semibold text-ink-900 transition hover:brightness-110">Corriger mon paiement</a>
                    @break

                @case(Payments::STATE_BLOCKED)
                    <span class="flex h-20 w-20 items-center justify-center rounded-full border border-clay-500/40 text-clay-500">
                        @include('surprise.partials.icon', ['name' => 'lock', 'class' => 'h-9 w-9'])
                    </span>
                    <h1 class="mt-8 font-serif text-5xl font-medium">Numéro bloqué</h1>
                    <p class="mt-4 max-w-sm text-ivory-200/75">Plusieurs paiements de ce numéro ont été refusés. Contactez-nous sur WhatsApp : nous allons regarder ça ensemble.</p>
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="mt-8 flex items-center gap-2 rounded-full bg-[#25D366] px-6 py-3.5 font-semibold text-ink-900 transition hover:brightness-110">
                        @include('surprise.partials.icon', ['name' => 'whatsapp', 'class' => 'h-5 w-5'])
                        Nous écrire sur WhatsApp
                    </a>
                    @break

                @case(Payments::STATE_ACTIVE)
                    <span class="flex h-20 w-20 items-center justify-center rounded-full bg-gradient-to-br from-gold-200 to-gold-500 text-ink-900">
                        @include('surprise.partials.icon', ['name' => 'check', 'class' => 'h-9 w-9'])
                    </span>
                    <h1 class="mt-8 font-serif text-5xl font-medium">Ta carte est prête !</h1>
                    <p class="mt-4 max-w-sm text-ivory-200/75">Voici le lien cadeau à envoyer à {{ $card->recipient_name }}.</p>
                    <div x-data="{ copied: false }" class="mt-6 w-full max-w-sm">
                        <p class="truncate rounded-2xl border border-ivory-50/10 bg-ivory-50/5 px-4 py-3 font-mono text-sm">{{ route('surprise.card', $card->gift_token) }}</p>
                        <button type="button" @click="navigator.clipboard?.writeText(@js(route('surprise.card', $card->gift_token))); copied = true"
                                class="mt-3 flex w-full items-center justify-center gap-2 rounded-full bg-gradient-to-r from-gold-300 via-gold-400 to-gold-500 px-7 py-4 font-semibold text-ink-900">
                            @include('surprise.partials.icon', ['name' => 'copy', 'class' => 'h-5 w-5'])
                            <span x-text="copied ? 'Lien copié' : 'Copier le lien cadeau'">Copier le lien cadeau</span>
                        </button>
                    </div>
                    @break
            @endswitch
        </div>
    </div>
</x-surprise.layout>
