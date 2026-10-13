{{-- Inscription en ligne : un couple crée son invitation, ou un organisateur son espace. --}}
<x-guest-layout wide>
    <div x-data="{ type: @js(old('type', $type)) }">
        <p class="eyebrow">Créer mon espace</p>
        <h1 class="mt-3 font-serif text-5xl font-medium leading-tight text-ink-900">
            <span x-show="type === 'couple'">Votre invitation, <span class="italic text-gold-600">en 5 minutes</span></span>
            <span x-show="type === 'organisateur'" x-cloak>Tous vos mariages, <span class="italic text-gold-600">un seul espace</span></span>
        </h1>
        <p class="mt-3 text-ink-500">
            Essai gratuit avec {{ config('ouiday.trial_max_guests') }} invitations. Vous choisissez votre formule quand vous êtes prêts à tout envoyer.
        </p>

        {{-- Profil : couple ou organisateur. --}}
        <div class="mt-8 grid grid-cols-2 gap-2 rounded-2xl bg-ivory-100 p-1.5" role="radiogroup" aria-label="Je suis">
            @foreach (['couple' => ['Nous nous marions', 'Couple'], 'organisateur' => ['J\'organise des mariages', 'Wedding planner']] as $value => [$label, $hint])
                <button type="button" role="radio" :aria-checked="type === @js($value)" x-on:click="type = @js($value)"
                        :class="type === @js($value) ? 'bg-white shadow-soft text-ink-900' : 'text-ink-500 hover:text-ink-800'"
                        class="rounded-xl px-3 py-3 text-left transition">
                    <span class="block text-sm font-semibold">{{ $label }}</span>
                    <span class="block text-xs text-ink-400">{{ $hint }}</span>
                </button>
            @endforeach
        </div>

        <form method="POST" action="{{ route('signup.store') }}" class="mt-8 space-y-8">
            @csrf
            <input type="hidden" name="type" :value="type">

            {{-- Le mariage (couples uniquement). --}}
            <template x-if="type === 'couple'">
                <fieldset class="space-y-6">
                    <legend class="font-serif text-2xl text-ink-900">Votre mariage</legend>
                    @include('weddings.partials.setup-fields', ['grid' => 'grid-cols-2'])
                </fieldset>
            </template>

            {{-- Le compte. --}}
            <fieldset class="space-y-6">
                <legend class="font-serif text-2xl text-ink-900">Votre compte</legend>
                <div>
                    <x-input-label for="name" x-text="type === 'couple' ? 'Vos noms' : 'Nom de votre agence'" value="Vos noms" />
                    <x-text-input id="name" name="name" class="mt-2 block w-full" :value="old('name')" required autocomplete="name" x-bind:placeholder="type === 'couple' ? 'Kossi & Ella' : 'Élégance Events'" />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>
                <div class="grid gap-6 sm:grid-cols-2">
                    <div>
                        <x-input-label for="email" value="Adresse e-mail" />
                        <x-text-input id="email" name="email" type="email" class="mt-2 block w-full" :value="old('email')" required autocomplete="username" placeholder="vous@exemple.com" />
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="phone" value="Numéro WhatsApp" />
                        <x-text-input id="phone" name="phone" type="tel" class="mt-2 block w-full" :value="old('phone')" required autocomplete="tel" placeholder="90 12 34 56" />
                        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="password" value="Mot de passe" />
                        <x-text-input id="password" name="password" type="password" class="mt-2 block w-full" required autocomplete="new-password" placeholder="8 caractères minimum" />
                        <x-input-error :messages="$errors->get('password')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="password_confirmation" value="Confirmez le mot de passe" />
                        <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-2 block w-full" required autocomplete="new-password" />
                    </div>
                </div>
            </fieldset>

            <x-primary-button class="w-full py-4 text-base">
                <span x-text="type === 'couple' ? 'Créer mon invitation' : 'Créer mon espace organisateur'">Créer mon invitation</span>
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.64l-3.22-3.22a.75.75 0 1 1 1.06-1.06l4.5 4.5a.75.75 0 0 1 0 1.06l-4.5 4.5a.75.75 0 1 1-1.06-1.06l3.22-3.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
            </x-primary-button>

            <p class="text-center text-sm text-ink-500">
                Déjà un compte ? <a href="{{ route('login') }}" class="font-semibold text-gold-700 underline-offset-4 hover:underline">Se connecter</a>
            </p>
        </form>
    </div>
</x-guest-layout>
