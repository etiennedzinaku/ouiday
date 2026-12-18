{{-- Création d'une carte surprise : choix de l'occasion, puis du thème. --}}
<x-surprise.layout title="Créer ma carte" :noindex="true">
    <form method="POST" action="{{ route('surprise.store') }}"
          x-data="{ occasion: @js(old('occasion')), theme: @js(old('theme')), themes: @js($themes),
                    get available() { return this.themes.filter((t) => t.occasions.includes(this.occasion)) } }"
          class="mx-auto flex min-h-screen max-w-xl flex-col px-5 pb-10 pt-6 sm:px-8">
        @csrf
        <input type="hidden" name="occasion" :value="occasion">
        <input type="hidden" name="theme" :value="theme">

        <div class="flex items-center justify-between">
            <a href="{{ route('surprise.landing') }}" class="flex h-10 w-10 items-center justify-center rounded-full text-ivory-200/70 transition hover:text-gold-200"
               x-show="!occasion" aria-label="Retour">
                @include('surprise.partials.icon', ['name' => 'arrow-left', 'class' => 'h-5 w-5'])
            </a>
            <button type="button" x-show="occasion" x-cloak @click="occasion = null; theme = null"
                    class="flex h-10 w-10 items-center justify-center rounded-full text-ivory-200/70 transition hover:text-gold-200" aria-label="Retour">
                @include('surprise.partials.icon', ['name' => 'arrow-left', 'class' => 'h-5 w-5'])
            </button>
            <x-brand dark class="scale-90" />
            <span class="w-10"></span>
        </div>

        @if ($errors->any())
            <p class="mt-6 rounded-2xl border border-clay-500/40 bg-clay-500/10 px-5 py-3 text-sm">Choisis une occasion et un thème.</p>
        @endif

        {{-- 1. L'occasion --}}
        <section x-show="!occasion" class="mt-12 flex-1">
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-gold-300">Nouvelle carte</p>
            <h1 class="mt-3 font-serif text-4xl font-medium sm:text-5xl">On fête quoi ?</h1>
            <div class="mt-10 grid gap-4">
                @foreach ($occasions as $occasion)
                    <button type="button" @click="occasion = @js($occasion->value); theme = available.length === 1 ? available[0].key : null"
                            class="group flex items-center gap-5 rounded-3xl border border-ivory-50/10 bg-ivory-50/[0.04] p-6 text-left transition hover:border-gold-300/50 hover:bg-ivory-50/[0.07]">
                        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full border border-gold-300/30 text-gold-200">
                            @include('surprise.partials.icon', ['name' => $occasion === \App\Enums\Surprise\Occasion::Birthday ? 'candle' : 'firework', 'class' => 'h-7 w-7'])
                        </span>
                        <span class="flex-1">
                            <span class="block font-serif text-3xl text-ivory-50">{{ $occasion->label() }}</span>
                            <span class="mt-1 block text-sm text-ivory-200/60">
                                {{ $occasion === \App\Enums\Surprise\Occasion::Birthday ? 'Des bougies à souffler pour de vrai, à l\'heure que tu choisis.' : 'Compte à rebours et feux d\'artifice à minuit, chez lui ou chez elle.' }}
                            </span>
                        </span>
                        <span class="text-gold-200 transition group-hover:translate-x-1" aria-hidden="true">→</span>
                    </button>
                @endforeach
            </div>
        </section>

        {{-- 2. Le thème --}}
        <section x-show="occasion" x-cloak class="mt-12 flex flex-1 flex-col">
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-gold-300">Le décor</p>
            <h1 class="mt-3 font-serif text-4xl font-medium sm:text-5xl">Choisis un thème</h1>
            <div class="mt-10 grid gap-4">
                <template x-for="item in available" :key="item.key">
                    <button type="button" @click="theme = item.key"
                            :class="theme === item.key ? 'border-gold-300 bg-ivory-50/[0.08]' : 'border-ivory-50/10 bg-ivory-50/[0.04]'"
                            class="relative overflow-hidden rounded-3xl border p-6 text-left transition hover:border-gold-300/60">
                        <span class="sky-stars opacity-70" aria-hidden="true"></span>
                        <span class="relative flex items-center justify-between gap-4">
                            <span class="font-serif text-3xl text-ivory-50" x-text="item.label"></span>
                            <span x-show="theme === item.key" class="flex h-8 w-8 items-center justify-center rounded-full bg-gold-300 text-ink-900">
                                @include('surprise.partials.icon', ['name' => 'check', 'class' => 'h-4 w-4'])
                            </span>
                        </span>
                        <span class="relative mt-2 block text-sm text-ivory-200/70" x-text="item.tagline"></span>
                    </button>
                </template>
                <div class="rounded-3xl border border-dashed border-ivory-50/10 p-6 text-sm text-ivory-200/50">
                    Bientôt : « Lettre scellée » et « Monde miniature ».
                </div>
            </div>

            <div class="mt-auto pt-10"></div>
            <button type="submit" :disabled="!theme"
                    class="w-full rounded-full bg-gradient-to-r from-gold-300 via-gold-400 to-gold-500 px-7 py-4 font-semibold text-ink-900 transition hover:brightness-110 disabled:opacity-40">
                C'est parti
            </button>
        </section>
    </form>
</x-surprise.layout>
