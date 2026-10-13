{{-- Écran de paiement simulé : tout le parcours, sans débit, tant que le site n'est pas en ligne. --}}
<x-app-layout>
    <div class="mx-auto mt-6 max-w-md" x-data="{ operator: 'T-Money', phone: @js(\App\Support\PhoneNumber::format(Auth::user()->phone)), step: 'form' }">
        <div class="overflow-hidden rounded-[2rem] bg-white shadow-lift ring-1 ring-ivory-200">
            <div class="bg-ink-900 px-7 py-6 text-ivory-50">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-300">Paiement Mobile Money · simulation</p>
                <p class="mt-2 font-serif text-4xl">{{ number_format($payment->amount, 0, ',', ' ') }} <span class="text-xl text-ivory-200/60">FCFA</span></p>
                <p class="mt-1 text-sm text-ivory-200/70">Formule {{ $payment->plan->label() }} · mariage de {{ $wedding->couple_names }}</p>
            </div>

            <form method="POST" action="{{ route('couple.plan.simulation.confirm', $payment) }}" class="space-y-5 p-7">
                @csrf
                <input type="hidden" name="operator" :value="operator">

                <div x-show="step === 'form'" class="space-y-5">
                    <div>
                        <p class="text-sm font-semibold text-ink-800">Opérateur</p>
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            @foreach (['T-Money' => '#FFCC00', 'Flooz' => '#0067B1'] as $name => $color)
                                <button type="button" x-on:click="operator = @js($name)"
                                        :class="operator === @js($name) ? 'ring-2 ring-gold-500 bg-gold-100/40' : 'ring-1 ring-ivory-200'"
                                        class="flex items-center gap-3 rounded-2xl px-4 py-3 text-left text-sm font-semibold text-ink-900 transition">
                                    <span class="h-3 w-3 rounded-full" style="background: {{ $color }}"></span>{{ $name }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label for="sim-phone" class="text-sm font-semibold text-ink-800">Numéro à débiter</label>
                        <input id="sim-phone" type="tel" x-model="phone" class="mt-2 block w-full rounded-xl border-ivory-300 px-4 py-3 focus:border-gold-400 focus:ring-4 focus:ring-gold-100" placeholder="90 12 34 56">
                    </div>
                    <button type="button" x-on:click="step = 'confirm'" class="w-full rounded-full bg-ink-900 px-5 py-3.5 text-sm font-semibold text-ivory-50 hover:bg-ink-800">Payer</button>
                </div>

                {{-- Ce que verrait le client : la validation sur son téléphone. --}}
                <div x-show="step === 'confirm'" x-cloak class="space-y-5 text-center">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-gold-100 text-3xl" aria-hidden="true">📱</div>
                    <p class="text-ink-700">En vrai, <strong x-text="operator"></strong> enverrait maintenant une demande de validation au <strong x-text="phone || 'numéro indiqué'"></strong>.</p>
                    <button name="result" value="paid" class="w-full rounded-full bg-sage-500 px-5 py-3.5 text-sm font-semibold text-white hover:bg-sage-700">Simuler un paiement réussi</button>
                    <button name="result" value="failed" class="w-full rounded-full px-5 py-3 text-sm font-semibold text-clay-700 hover:bg-clay-50">Simuler un refus</button>
                </div>
            </form>
        </div>
        <p class="mt-4 text-center text-xs text-ink-400">Simulation : aucun argent n'est débité. Le vrai paiement s'activera avec le prestataire (FedaPay) au lancement du site.</p>
    </div>
</x-app-layout>
