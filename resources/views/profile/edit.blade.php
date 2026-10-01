<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">Mon compte</p>
        <h1 class="mt-2 font-serif text-5xl font-medium text-ink-900">Mon <span class="italic text-gold-600">profil</span></h1>
    </x-slot>

    {{-- Pas de suppression de compte ici : les comptes sont gérés par l'admin. --}}
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card p-6 sm:p-8">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div class="card p-6 sm:p-8">
            @include('profile.partials.update-password-form')
        </div>
    </div>
</x-app-layout>
