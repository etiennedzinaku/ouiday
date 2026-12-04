<x-guest-layout>
    <p class="eyebrow">Espace OuiDay</p>
    <h1 class="mt-3 font-serif text-5xl font-medium leading-tight text-ink-900">Bon retour <span class="italic text-gold-600">parmi nous</span></h1>
    <p class="mt-3 text-ink-500">Connectez-vous pour suivre vos invitations et les réponses de vos invités.</p>

    <x-auth-session-status class="mt-8" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-10 space-y-6">
        @csrf

        <div>
            <x-input-label for="email" value="Adresse e-mail" />
            <x-text-input id="email" class="mt-2 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="vous@exemple.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="password" value="Mot de passe" />
                @if (Route::has('password.request'))
                    <a class="text-sm font-medium text-gold-700 underline-offset-4 hover:underline" href="{{ route('password.request') }}">
                        Mot de passe oublié ?
                    </a>
                @endif
            </div>
            <x-text-input id="password" class="mt-2 block w-full" type="password" name="password" required autocomplete="current-password" placeholder="••••••••" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <label for="remember_me" class="flex items-center gap-3">
            <input id="remember_me" type="checkbox" class="h-5 w-5 rounded-md border-ivory-300 text-gold-500 focus:ring-gold-300" name="remember">
            <span class="text-sm text-ink-600">Rester connecté sur cet appareil</span>
        </label>

        <x-primary-button class="w-full py-3.5 text-base">
            Se connecter
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.64l-3.22-3.22a.75.75 0 1 1 1.06-1.06l4.5 4.5a.75.75 0 0 1 0 1.06l-4.5 4.5a.75.75 0 1 1-1.06-1.06l3.22-3.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
        </x-primary-button>
    </form>

    <div class="mt-10 rounded-2xl border border-ivory-200 bg-ivory-100/60 px-5 py-4 text-sm text-ink-600">
        Pas encore de compte ? Nous préparons votre invitation avec vous :
        <a href="https://wa.me/{{ config('ouiday.contact_whatsapp') }}?text={{ rawurlencode('Bonjour OuiDay ! Je souhaite une invitation de mariage numérique.') }}" target="_blank" rel="noopener" class="font-semibold text-gold-700 underline-offset-4 hover:underline">écrivez-nous sur WhatsApp</a>.
    </div>
</x-guest-layout>
