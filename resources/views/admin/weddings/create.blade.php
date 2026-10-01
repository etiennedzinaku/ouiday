{{-- Création d'un mariage : l'essentiel, le reste se complète dans la fiche. --}}
<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('admin.dashboard') }}" class="text-sm font-semibold text-gold-700 hover:underline">← Tous les mariages</a>
        <h1 class="mt-3 font-serif text-5xl font-medium text-ink-900">Nouveau <span class="italic text-gold-600">mariage</span></h1>
        <p class="mt-2 text-ink-500">L'essentiel pour commencer. Le programme, les textes et le compte du couple se complètent ensuite.</p>
    </x-slot>

    <form method="POST" action="{{ route('admin.weddings.store') }}" class="card mx-auto max-w-3xl space-y-8 p-6 sm:p-10">
        @csrf

        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <x-input-label for="groom_name" value="Prénom du marié" />
                <x-text-input id="groom_name" name="groom_name" class="mt-2 block w-full" :value="old('groom_name')" required autofocus placeholder="Kossi" />
                <x-input-error :messages="$errors->get('groom_name')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="bride_name" value="Prénom de la mariée" />
                <x-text-input id="bride_name" name="bride_name" class="mt-2 block w-full" :value="old('bride_name')" required placeholder="Ella" />
                <x-input-error :messages="$errors->get('bride_name')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="groom_family" value="Famille du marié (facultatif)" />
                <x-text-input id="groom_family" name="groom_family" class="mt-2 block w-full" :value="old('groom_family')" placeholder="Amouzou" />
            </div>
            <div>
                <x-input-label for="bride_family" value="Famille de la mariée (facultatif)" />
                <x-text-input id="bride_family" name="bride_family" class="mt-2 block w-full" :value="old('bride_family')" placeholder="Lawson" />
            </div>
            <div>
                <x-input-label for="wedding_date" value="Date du mariage" />
                <x-text-input id="wedding_date" name="wedding_date" type="date" class="mt-2 block w-full" :value="old('wedding_date')" required />
                <x-input-error :messages="$errors->get('wedding_date')" class="mt-2" />
            </div>
        </div>

        <div>
            <x-input-label value="Thème" />
            @include('admin.weddings.partials.theme-picker', ['selected' => old('theme', 'royal_kente')])
            <x-input-error :messages="$errors->get('theme')" class="mt-2" />
        </div>

        <x-primary-button class="w-full py-4 text-base">Créer le mariage</x-primary-button>
    </form>
</x-app-layout>
