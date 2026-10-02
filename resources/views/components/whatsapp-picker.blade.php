{{--
    Choix de l'application d'envoi (WhatsApp ou WhatsApp Business), pour les
    téléphones Android qui ont les deux. Piloté par Alpine.store('wa').
--}}
<div x-data x-show="$store.wa.open" x-cloak class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center" role="dialog" aria-modal="true" aria-labelledby="wa-picker-title"
     @keydown.escape.window="$store.wa.cancel()">
    <div class="absolute inset-0 bg-ink-900/50 backdrop-blur-sm" x-show="$store.wa.open" x-transition.opacity @click="$store.wa.cancel()"></div>

    <div class="relative w-full max-w-md rounded-t-[1.75rem] bg-white p-6 pb-8 shadow-2xl sm:rounded-[1.75rem]"
         x-show="$store.wa.open"
         x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-8 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
         x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="translate-y-8 opacity-0">
        <div class="mx-auto mb-5 h-1 w-10 rounded-full bg-ivory-300 sm:hidden"></div>
        <p class="eyebrow">Envoi de l'invitation</p>
        <h2 id="wa-picker-title" class="mt-2 font-serif text-3xl text-ink-900">Avec quelle application ?</h2>

        <div class="mt-6 grid gap-3">
            <button type="button" @click="$store.wa.choose('whatsapp')"
                    class="flex items-center gap-4 rounded-2xl border border-ivory-200 p-4 text-left transition hover:border-[#1F8F55] hover:bg-[#1F8F55]/5">
                <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[#25D366] text-white">@include('partials.whatsapp-icon', ['class' => 'h-6 w-6'])</span>
                <span>
                    <span class="block font-semibold text-ink-900">WhatsApp</span>
                    <span class="block text-sm text-ink-500">Votre compte personnel</span>
                </span>
            </button>
            <button type="button" @click="$store.wa.choose('business')"
                    class="flex items-center gap-4 rounded-2xl border border-ivory-200 p-4 text-left transition hover:border-[#1F8F55] hover:bg-[#1F8F55]/5">
                <span class="relative flex h-12 w-12 items-center justify-center rounded-full bg-[#128C7E] text-white">
                    @include('partials.whatsapp-icon', ['class' => 'h-6 w-6'])
                    <span class="absolute -bottom-1 -right-1 flex h-5 w-5 items-center justify-center rounded-full bg-white text-[0.65rem] font-bold text-[#128C7E] ring-2 ring-white">B</span>
                </span>
                <span>
                    <span class="block font-semibold text-ink-900">WhatsApp Business</span>
                    <span class="block text-sm text-ink-500">Votre compte professionnel</span>
                </span>
            </button>
        </div>

        <label class="mt-5 flex items-center gap-3 text-sm text-ink-600">
            <input type="checkbox" x-model="$store.wa.remember" class="rounded border-ivory-300 text-gold-600 focus:ring-gold-200">
            Retenir mon choix sur ce téléphone
        </label>
        <button type="button" @click="$store.wa.cancel()" class="mt-4 w-full rounded-full py-3 text-sm font-semibold text-ink-500 hover:text-ink-900">Annuler</button>
    </div>
</div>
