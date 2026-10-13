{{-- Création d'un mariage : l'essentiel, le reste se complète dans la fiche. --}}
<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('admin.dashboard') }}" class="text-sm font-semibold text-gold-700 hover:underline">← Tous les mariages</a>
        <h1 class="mt-3 font-serif text-5xl font-medium text-ink-900">Nouveau <span class="italic text-gold-600">mariage</span></h1>
        <p class="mt-2 text-ink-500">L'essentiel pour commencer. Le programme, les textes et le compte du couple se complètent ensuite.</p>
    </x-slot>

    <form method="POST" action="{{ route('admin.weddings.store') }}" class="card mx-auto max-w-3xl space-y-8 p-6 sm:p-10">
        @csrf
        @include('weddings.partials.setup-fields')
        <x-primary-button class="w-full py-4 text-base">Créer le mariage</x-primary-button>
    </form>
</x-app-layout>
