{{-- Toutes les notifications du compte. --}}
<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">Votre espace</p>
        <h1 class="mt-2 font-serif text-5xl font-medium text-ink-900">Les <span class="italic text-gold-600">nouvelles</span></h1>
        <p class="mt-2 text-ink-500">Réponses de vos invités, participations à la cagnotte et alertes, au fil de l'eau.</p>
    </x-slot>

    @if ($notifications->isEmpty())
        <div class="card px-6 py-16 text-center">
            <x-application-logo class="mx-auto h-12 w-auto text-gold-300" />
            <p class="mt-5 font-serif text-3xl text-ink-900">Rien pour l'instant</p>
            <p class="mx-auto mt-2 max-w-md text-ink-500">Dès qu'un invité répondra, vous le verrez ici (et par e-mail, selon vos réglages).</p>
        </div>
    @else
        <div class="card divide-y divide-ivory-200 p-2">
            @foreach ($notifications as $notification)
                @include('partials.notification-item', ['notification' => $notification])
            @endforeach
        </div>
        <div class="mt-6">{{ $notifications->links() }}</div>
    @endif
</x-app-layout>
