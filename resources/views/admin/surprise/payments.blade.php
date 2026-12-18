{{-- Admin · Cartes surprises : paiements Flooz / T-Money à vérifier puis valider ou refuser. --}}
@php
    use App\Enums\Surprise\PaymentStatus;
    use App\Support\PhoneNumber;
    $fcfa = fn (?int $amount) => number_format((int) $amount, 0, ',', ' ').' F';
    $statusClass = fn (PaymentStatus $status) => match ($status) {
        PaymentStatus::Validated => 'bg-sage-50 text-sage-700',
        PaymentStatus::Rejected => 'bg-clay-50 text-clay-700',
        PaymentStatus::RefundDue => 'bg-amber-50 text-amber-700',
        default => 'bg-ivory-100 text-ink-600',
    };
@endphp
<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">Espace administrateur</p>
        <h1 class="mt-2 font-serif text-5xl font-medium text-ink-900">Cartes <span class="italic text-gold-600">surprises</span></h1>
    </x-slot>

    @if (session('status'))
        <div class="mb-6 rounded-2xl bg-sage-50 px-5 py-4 text-sm font-medium text-sage-700">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-6 rounded-2xl bg-clay-50 px-5 py-4 text-sm font-medium text-clay-700">{{ $errors->first() }}</div>
    @endif

    <h2 class="font-serif text-3xl text-ink-900">Paiements en attente <span class="text-ink-400">({{ $pending->count() }})</span></h2>
    <p class="mt-1 text-sm text-ink-500">Vérifie chaque ID dans l'historique Flooz ou T-Money de ton téléphone, puis valide ou refuse.</p>

    <section class="mt-5 space-y-4">
        @forelse ($pending as $payment)
            <article class="card p-5 sm:p-6" x-data="{ refusing: false, reason: 'id_not_found' }">
                <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                    <div class="min-w-0">
                        <p class="text-sm text-ink-500">Carte n° {{ $payment->card_id }} · {{ $payment->card->occasion->label() }} pour <strong class="text-ink-800">{{ $payment->card->recipient_name }}</strong> · de {{ $payment->card->sender_name }}</p>
                        <p class="mt-2 font-serif text-4xl text-ink-900">{{ $fcfa($payment->amount_expected) }}
                            <span class="ml-2 align-middle font-sans text-sm font-semibold text-ink-500">{{ $payment->network->label() }}</span>
                        </p>
                        <dl class="mt-3 grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2">
                            <div><dt class="inline text-ink-400">ID :</dt> <dd class="inline font-mono font-semibold text-ink-800">{{ $payment->transaction_id }}</dd></div>
                            <div><dt class="inline text-ink-400">Payé par :</dt> <dd class="inline font-semibold text-ink-800">{{ PhoneNumber::format($payment->payer_phone) }}</dd></div>
                            <div><dt class="inline text-ink-400">Déclaré :</dt> <dd class="inline">{{ $payment->created_at->diffForHumans() }} ({{ $payment->created_at->format('d/m H:i') }})</dd></div>
                            <div><dt class="inline text-ink-400">Code :</dt> <dd class="inline">{{ $payment->card->promoCode?->code ?? 'aucun' }}</dd></div>
                        </dl>
                        @if ($payment->screenshot_path)
                            <a href="{{ route('admin.surprise.payments.screenshot', $payment) }}" target="_blank" class="mt-3 inline-flex text-sm font-semibold text-gold-700 underline-offset-4 hover:underline">Voir la capture du SMS</a>
                        @endif
                    </div>

                    <div class="flex shrink-0 gap-2">
                        <form method="POST" action="{{ route('admin.surprise.payments.validate', $payment) }}">
                            @csrf
                            <button class="rounded-full bg-sage-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-sage-500">Valider</button>
                        </form>
                        <button type="button" @click="refusing = !refusing" class="rounded-full border border-clay-500 px-5 py-2.5 text-sm font-semibold text-clay-700 hover:bg-clay-50">Refuser</button>
                    </div>
                </div>

                <form x-show="refusing" x-cloak method="POST" action="{{ route('admin.surprise.payments.reject', $payment) }}" class="mt-5 grid gap-3 border-t border-ivory-200 pt-5 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                    @csrf
                    <label class="text-sm text-ink-600">Motif
                        <select name="reason" x-model="reason" class="mt-1 w-full rounded-xl border-ivory-300 text-sm">
                            @foreach ($reasons as $reason)
                                <option value="{{ $reason->value }}">{{ $reason->label() }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label x-show="reason === 'wrong_amount'" class="text-sm text-ink-600">Montant reçu (F)
                        <input name="amount_received" type="number" min="0" max="{{ $payment->amount_expected - 1 }}" class="mt-1 w-full rounded-xl border-ivory-300 text-sm">
                    </label>
                    <label x-show="reason !== 'wrong_amount'" class="text-sm text-ink-600">Message au client (facultatif)
                        <input name="note" type="text" maxlength="200" class="mt-1 w-full rounded-xl border-ivory-300 text-sm">
                    </label>
                    <button class="rounded-full bg-clay-700 px-5 py-2.5 text-sm font-semibold text-white">Confirmer le refus</button>
                </form>
            </article>
        @empty
            <p class="card p-6 text-sm text-ink-500">Aucun paiement en attente.</p>
        @endforelse
    </section>

    <h2 class="mt-12 font-serif text-3xl text-ink-900">Derniers paiements traités</h2>
    <div class="card mt-4 overflow-x-auto">
        <table class="w-full min-w-[42rem] text-left text-sm">
            <thead class="text-xs uppercase tracking-wide text-ink-400">
                <tr><th class="px-5 py-3">Date</th><th class="px-5 py-3">Carte</th><th class="px-5 py-3">Montant</th><th class="px-5 py-3">ID</th><th class="px-5 py-3">Numéro</th><th class="px-5 py-3">Statut</th></tr>
            </thead>
            <tbody class="divide-y divide-ivory-200">
                @forelse ($reviewed as $payment)
                    <tr>
                        <td class="px-5 py-3 text-ink-500">{{ $payment->reviewed_at?->format('d/m H:i') }}</td>
                        <td class="px-5 py-3">n° {{ $payment->card_id }} · {{ $payment->card->recipient_name }}</td>
                        <td class="px-5 py-3">{{ $fcfa($payment->amount_received ?? $payment->amount_expected) }} <span class="text-ink-400">{{ $payment->network->label() }}</span></td>
                        <td class="px-5 py-3 font-mono">{{ $payment->transaction_id }}</td>
                        <td class="px-5 py-3">{{ PhoneNumber::format($payment->payer_phone) }}</td>
                        <td class="px-5 py-3">
                            <span class="pill {{ $statusClass($payment->status) }}">{{ $payment->status->label() }}</span>
                            @if ($payment->rejection_reason)<span class="ml-1 text-xs text-ink-400">{{ $payment->rejection_reason->label() }}</span>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-6 text-ink-500">Aucun paiement traité pour l'instant.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
