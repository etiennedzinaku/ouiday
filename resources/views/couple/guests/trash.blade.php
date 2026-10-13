{{-- Corbeille : invités supprimés, restaurables pendant 30 jours. --}}
<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('couple.guests.index') }}" class="text-sm font-semibold text-gold-700 hover:underline">← Retour aux invités</a>
        <h1 class="mt-3 font-serif text-5xl font-medium text-ink-900">La <span class="italic text-gold-600">corbeille</span></h1>
        <p class="mt-2 text-ink-500">Un invité supprimé par erreur ? Restaurez-le : son lien, sa réponse et son QR code reviennent tels quels. Après {{ $days }} jours, il disparaît définitivement.</p>
    </x-slot>

    @if (session('status'))
        <div class="mb-6 rounded-2xl bg-sage-50 px-5 py-4 text-sm font-medium text-sage-700">{{ session('status') }}</div>
    @endif

    @if ($guests->isEmpty())
        <div class="card px-6 py-16 text-center">
            <x-application-logo class="mx-auto h-12 w-auto text-gold-300" />
            <p class="mt-5 font-serif text-3xl text-ink-900">La corbeille est vide</p>
            <a href="{{ route('couple.guests.index') }}" class="mt-4 inline-block text-sm font-semibold text-gold-700 hover:underline">Retour à vos invités</a>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($guests as $guest)
                @php $daysLeft = max(0, $days - (int) $guest->deleted_at->diffInDays(now())); @endphp
                <article class="card flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between" x-data="{ sure: false }">
                    <div class="min-w-0">
                        <p class="truncate font-semibold text-ink-900">{{ $guest->display_name }}</p>
                        <p class="text-sm text-ink-500">
                            {{ $guest->full_name }} · {{ $guest->rsvp_status->label() }} ·
                            supprimé {{ $guest->deleted_at->diffForHumans() }}
                            <span class="text-ink-400">({{ $daysLeft }} jour{{ $daysLeft > 1 ? 's' : '' }} restant{{ $daysLeft > 1 ? 's' : '' }})</span>
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2" x-show="!sure">
                        <form method="POST" action="{{ route('couple.guests.restore', $guest->id) }}">
                            @csrf
                            <button class="rounded-full bg-ink-900 px-5 py-2.5 text-sm font-semibold text-ivory-50 hover:bg-ink-800">Restaurer</button>
                        </form>
                        <button type="button" x-on:click="sure = true" class="rounded-full px-4 py-2.5 text-sm font-semibold text-clay-700 hover:bg-clay-50">Supprimer définitivement</button>
                    </div>
                    <form method="POST" action="{{ route('couple.guests.force-delete', $guest->id) }}" class="flex flex-wrap items-center gap-2" x-show="sure" x-cloak>
                        @csrf
                        @method('DELETE')
                        <span class="text-sm text-ink-600">Impossible à annuler.</span>
                        <button class="rounded-full bg-clay-500 px-4 py-2 text-sm font-semibold text-white">Supprimer</button>
                        <button type="button" x-on:click="sure = false" class="rounded-full px-3 py-2 text-sm text-ink-600">Annuler</button>
                    </form>
                </article>
            @endforeach
        </div>
    @endif
</x-app-layout>
