{{-- La cagnotte : qui a participé, pour vérifier les réceptions et remercier. --}}
@php use App\Support\PhoneNumber; @endphp

<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ $wedding->couple_names }}</p>
        <h1 class="mt-2 font-serif text-5xl font-medium text-ink-900">La <span class="italic text-gold-600">cagnotte</span></h1>
        <p class="mt-2 max-w-2xl text-ink-500">Quand un invité participe par Mobile Money, il peut vous le signaler depuis son invitation. Vérifiez la réception sur votre téléphone, et vous saurez qui remercier.</p>
    </x-slot>

    <section class="grid gap-4 sm:grid-cols-3">
        <div class="card p-6">
            <p class="eyebrow">Participations</p>
            <p class="mt-3 font-serif text-6xl font-medium text-ink-900">{{ $gifts->count() }}</p>
        </div>
        <div class="card p-6 sm:col-span-2">
            <p class="eyebrow">Montant annoncé</p>
            <p class="mt-3 font-serif text-5xl font-medium text-ink-900 sm:text-6xl">{{ number_format($total, 0, ',', ' ') }} <span class="text-2xl text-ink-400">FCFA</span></p>
            <p class="mt-1 text-sm text-ink-500">Selon les montants indiqués par vos invités (facultatifs) : le relevé de votre compte Mobile Money fait foi.</p>
        </div>
    </section>

    @if (! $accounts)
        <div class="mt-6 flex flex-col gap-3 rounded-2xl bg-amber-50 px-5 py-4 text-sm text-amber-700 sm:flex-row sm:items-center sm:justify-between">
            <span>Aucun numéro Mobile Money n'est affiché sur votre invitation : la section « cagnotte » est masquée aux invités.</span>
            <a href="{{ route('weddings.edit', $wedding) }}#contenus" class="shrink-0 font-semibold underline-offset-4 hover:underline">Ajouter un numéro</a>
        </div>
    @endif

    @if ($gifts->isEmpty())
        <div class="card mt-6 px-6 py-16 text-center">
            <x-application-logo class="mx-auto h-12 w-auto text-gold-300" />
            <p class="mt-5 font-serif text-3xl text-ink-900">Pas encore de participation signalée</p>
            <p class="mx-auto mt-2 max-w-md text-ink-500">Elles s'afficheront ici, et vous recevrez une notification à chaque fois.</p>
        </div>
    @else
        <div class="card mt-6 divide-y divide-ivory-200">
            @foreach ($gifts as $guest)
                <article class="flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex min-w-0 items-start gap-4">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-gold-100 text-lg" aria-hidden="true">💝</span>
                        <div class="min-w-0">
                            <p class="font-semibold text-ink-900">{{ $guest->display_name }}</p>
                            <p class="text-sm text-ink-500">{{ $guest->full_name }}@if ($guest->phone) · {{ PhoneNumber::format($guest->phone) }}@endif · {{ $guest->gift_declared_at->translatedFormat('j F à H\hi') }}</p>
                            @if ($guest->gift_note)
                                <p class="mt-2 font-serif text-lg italic text-ink-700">« {{ $guest->gift_note }} »</p>
                            @endif
                        </div>
                    </div>
                    <p class="shrink-0 font-serif text-3xl text-ink-900 sm:text-right">
                        {{ $guest->gift_amount ? number_format($guest->gift_amount, 0, ',', ' ') : '—' }}
                        @if ($guest->gift_amount)<span class="text-base text-ink-400">FCFA</span>@endif
                    </p>
                </article>
            @endforeach
        </div>
    @endif
</x-app-layout>
