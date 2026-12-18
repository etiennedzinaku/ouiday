{{--
    Envoi en série sur WhatsApp : invitations, relances, remerciements.

    1. Le couple choisit un groupe (pas encore envoyées, sans réponse...).
    2. Pour chaque invité : « Envoyer » ouvre WhatsApp avec le message prêt ;
       au retour sur la page, l'invité suivant s'affiche automatiquement.
--}}
@php
    $segments = \App\Http\Controllers\Couple\BulkSendController::SEGMENTS;
@endphp

<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('couple.guests.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink-500 hover:text-ink-900">
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.8 4.2a.75.75 0 0 1 0 1.06L8.06 10l4.74 4.74a.75.75 0 1 1-1.06 1.06l-5.27-5.27a.75.75 0 0 1 0-1.06l5.27-5.27a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd"/></svg>
            Vos invités
        </a>
        <p class="eyebrow mt-4">{{ $wedding->couple_names }}@if ($wedding->label) · {{ $wedding->label }}@endif</p>
        <h1 class="mt-2 font-serif text-4xl font-medium text-ink-900 sm:text-5xl">Envoi <span class="italic text-gold-600">en série</span></h1>
        <p class="mt-2 max-w-2xl text-ink-500">Touchez « Envoyer », validez dans WhatsApp, revenez ici : l'invité suivant est déjà prêt. Pas de contact à chercher, pas de copier-coller.</p>
    </x-slot>

    {{-- Application d'envoi (téléphones Android qui ont WhatsApp et WhatsApp Business). --}}
    <div x-data x-show="$store.wa.isAndroid" x-cloak class="card mb-6 flex flex-wrap items-center justify-between gap-3 px-5 py-4">
        <span class="flex items-center gap-3 text-sm text-ink-600">
            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#1F8F55]/10 text-[#1F8F55]">@include('partials.whatsapp-icon', ['class' => 'h-4 w-4'])</span>
            Application d'envoi
        </span>
        <select x-bind:value="$store.wa.app" x-on:change="$store.wa.setApp($event.target.value)"
                class="rounded-full border-ivory-300 bg-white py-2 pl-4 pr-9 text-sm font-semibold text-ink-800 focus:border-gold-400 focus:ring-gold-100">
            <option value="ask">Demander à chaque fois</option>
            <option value="whatsapp">WhatsApp</option>
            <option value="business">WhatsApp Business</option>
        </select>
    </div>

    {{-- Chacun des mariés envoie à ses propres invités. --}}
    @include('couple.guests.partials.side-tabs', ['route' => 'couple.guests.send', 'params' => array_filter(['groupe' => $segment])])

    {{-- Choix du groupe. --}}
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($segments as $key => [$title, $description])
            @continue($key === 'merci' && ! $isOver && $counts[$key] === 0)
            <a href="{{ route('couple.guests.send', array_filter(['groupe' => $key, 'cote' => $side])) }}"
               @class([
                   'group rounded-2xl border p-5 transition',
                   'border-ink-900 bg-ink-900 text-ivory-50 shadow-lift' => $segment === $key,
                   'border-ivory-200 bg-white hover:border-gold-300 hover:shadow-soft' => $segment !== $key,
                   'pointer-events-none opacity-50' => $counts[$key] === 0,
               ])>
                <span class="flex items-baseline justify-between gap-3">
                    <span @class(['font-semibold', 'text-ink-900' => $segment !== $key])>{{ $title }}</span>
                    <span @class(['font-serif text-3xl leading-none', 'text-gold-200' => $segment === $key, 'text-gold-600' => $segment !== $key])>{{ $counts[$key] }}</span>
                </span>
                <span @class(['mt-2 block text-sm', 'text-ivory-200/70' => $segment === $key, 'text-ink-500' => $segment !== $key])>{{ $description }}</span>
            </a>
        @endforeach
    </div>

    @if ($segment === null)
        <div class="card mt-6 px-6 py-14 text-center">
            <x-application-logo class="mx-auto h-12 w-auto text-gold-300" />
            <p class="mt-5 font-serif text-3xl text-ink-900">À qui envoyer ?</p>
            <p class="mx-auto mt-2 max-w-md text-ink-500">Choisissez un groupe ci-dessus pour lancer l'envoi.</p>
        </div>
    @elseif ($queue->isEmpty())
        <div class="card mt-6 px-6 py-14 text-center">
            <p class="font-serif text-3xl text-ink-900">Personne dans ce groupe</p>
            <p class="mt-2 text-ink-500">Tout est à jour, bravo !</p>
        </div>
    @else
        <script>
            window.sendQueue = (items) => ({
                items: items.map((item) => ({ ...item, status: 'todo' })),
                index: 0,
                waiting: false,
                toast: null,

                get current() { return this.items[this.index] ?? null; },
                get done() { return this.index >= this.items.length; },
                get sentCount() { return this.items.filter((i) => i.status === 'sent').length; },
                get skippedCount() { return this.items.filter((i) => i.status === 'skipped').length; },
                get progress() { return Math.round((this.index / this.items.length) * 100); },

                init() {
                    // Retour sur la page après WhatsApp : on passe à l'invité suivant.
                    const back = () => { if (this.waiting && document.visibilityState === 'visible') this.next('sent'); };
                    document.addEventListener('visibilitychange', back);
                    window.addEventListener('focus', back);
                },

                send() {
                    const guest = this.current;
                    this.$store.wa.send({
                        phone: guest.phone,
                        text: guest.text,
                        markUrl: guest.markUrl,
                        onSent: () => { this.waiting = true; },
                    });
                },

                next(status) {
                    const guest = this.current;
                    if (!guest) return;
                    guest.status = status;
                    this.waiting = false;
                    if (status === 'sent') {
                        this.toast = `Envoyée à ${guest.name}`;
                        setTimeout(() => (this.toast = null), 2200);
                    }
                    this.index++;
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                },

                previous() {
                    if (this.index > 0) {
                        this.index--;
                        this.waiting = false;
                    }
                },
            });
        </script>

        <div x-data="sendQueue(@js($queue))" class="mt-6">
            {{-- Progression. --}}
            <div class="mb-5 flex items-center gap-4">
                <div class="h-2 flex-1 overflow-hidden rounded-full bg-ivory-200">
                    <div class="h-full rounded-full bg-gradient-to-r from-gold-400 to-gold-600 transition-all duration-500" :style="`width: ${progress}%`"></div>
                </div>
                <p class="shrink-0 text-sm font-semibold text-ink-600"><span x-text="Math.min(index + 1, items.length)"></span> / <span x-text="items.length"></span></p>
            </div>

            {{-- Invité en cours. --}}
            <template x-if="!done">
                <article class="card overflow-hidden">
                    <div class="pattern-lattice relative bg-ink-900 px-6 py-8 text-center text-ivory-50 sm:py-10">
                        <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-gold-500/20 blur-3xl"></div>
                        <span class="relative mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-gradient-to-br from-gold-200 to-gold-500 font-serif text-3xl text-ink-900 shadow-lg" x-text="current.name.charAt(0).toUpperCase()"></span>
                        <h2 class="relative mt-4 font-serif text-3xl sm:text-4xl" x-text="current.name"></h2>
                        <p class="relative mt-1 text-sm text-ivory-200/70">
                            <span x-text="current.fullName"></span><template x-if="current.phoneLabel"><span> · <span x-text="current.phoneLabel"></span></span></template>
                        </p>
                        <p x-show="current.alreadySent" class="relative mx-auto mt-3 w-fit rounded-full bg-ivory-50/10 px-3 py-1 text-xs font-semibold text-gold-200">Déjà envoyée une fois</p>
                    </div>

                    <div class="p-5 sm:p-6">
                        <p x-show="!current.phone" class="mb-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-700">Pas de numéro enregistré : WhatsApp vous demandera de choisir le contact.</p>

                        <details class="group rounded-xl bg-ivory-100/70">
                            <summary class="flex cursor-pointer list-none items-center justify-between px-4 py-3 text-sm font-semibold text-ink-700">
                                Voir le message
                                <svg class="h-4 w-4 text-ink-400 transition group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.17l3.71-3.94a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd"/></svg>
                            </summary>
                            <p class="whitespace-pre-line break-words px-4 pb-4 text-sm leading-relaxed text-ink-600" x-text="current.text"></p>
                        </details>

                        <button type="button" @click="send()"
                                class="mt-5 flex w-full items-center justify-center gap-2.5 rounded-full bg-[#1F8F55] px-6 py-4 text-base font-semibold text-white shadow-lg shadow-[#1F8F55]/20 transition hover:bg-[#187446]">
                            @include('partials.whatsapp-icon', ['class' => 'h-5 w-5'])
                            <span>Envoyer à <span x-text="current.name"></span></span>
                        </button>

                        {{-- Si le retour sur la page n'est pas détecté. --}}
                        <button type="button" x-show="waiting" x-cloak @click="next('sent')"
                                class="mt-3 w-full rounded-full border border-gold-300 bg-gold-100/50 px-6 py-3 text-sm font-semibold text-gold-700">
                            C'est envoyé, au suivant →
                        </button>

                        <div class="mt-4 flex items-center justify-between text-sm">
                            <button type="button" @click="previous()" :disabled="index === 0" class="rounded-full px-3 py-2 font-semibold text-ink-500 hover:text-ink-900 disabled:opacity-30">← Précédent</button>
                            <button type="button" @click="next('skipped')" class="rounded-full px-3 py-2 font-semibold text-ink-500 hover:text-ink-900">Passer cet invité</button>
                        </div>
                    </div>
                </article>
            </template>

            {{-- Fin de la série. --}}
            <template x-if="done">
                <div class="card px-6 py-14 text-center">
                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-sage-50 text-sage-700">
                        <svg class="h-8 w-8" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                    </span>
                    <p class="mt-5 font-serif text-4xl text-ink-900">Série terminée</p>
                    <p class="mt-2 text-ink-500">
                        <strong class="text-sage-700" x-text="sentCount"></strong> invitation<span x-show="sentCount > 1">s</span> envoyée<span x-show="sentCount > 1">s</span>
                        <span x-show="skippedCount"> · <span x-text="skippedCount"></span> passée<span x-show="skippedCount > 1">s</span></span>
                    </p>
                    <div class="mt-7 flex flex-col justify-center gap-3 sm:flex-row">
                        <a href="{{ route('couple.guests.index') }}" class="rounded-full bg-ink-900 px-6 py-3 text-sm font-semibold text-ivory-50">Retour à la liste</a>
                        <a href="{{ route('couple.guests.send', array_filter(['groupe' => $segment, 'cote' => $side])) }}" class="rounded-full border border-ivory-300 px-6 py-3 text-sm font-semibold text-ink-800">Recommencer avec ce groupe</a>
                    </div>
                </div>
            </template>

            {{-- Confirmation d'envoi. --}}
            <div x-show="toast" x-cloak x-transition.opacity class="fixed inset-x-0 bottom-6 z-50 flex justify-center px-4">
                <p class="flex items-center gap-2 rounded-full bg-ink-900 px-5 py-3 text-sm font-semibold text-ivory-50 shadow-xl">
                    <span class="text-[#8FD3A8]">✓</span> <span x-text="toast"></span>
                </p>
            </div>
        </div>
    @endif

    <p class="mt-8 text-center text-xs leading-relaxed text-ink-400">
        WhatsApp n'autorise pas l'envoi automatique de messages personnalisés à plusieurs personnes : chaque envoi se valide d'un geste.<br class="hidden sm:inline">
        Pour éviter d'être signalé comme indésirable, envoyez de préférence à des personnes qui ont votre numéro.
    </p>

    <x-whatsapp-picker />
</x-app-layout>
