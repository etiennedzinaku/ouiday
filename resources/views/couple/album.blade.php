{{-- Album photo partagé, côté mariés : toutes les photos, modération, téléchargement. --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="eyebrow">{{ $wedding->couple_names }}@if ($wedding->label) · {{ $wedding->label }}@endif</p>
                <h1 class="mt-2 font-serif text-5xl font-medium text-ink-900">L'album <span class="italic text-gold-600">photo</span></h1>
                <p class="mt-2 max-w-2xl text-ink-500">Les photos de vos invités, prises pendant la fête. Ils les déposent depuis leur invitation ou avec le QR code posé sur les tables.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('couple.album.qr') }}" target="_blank" class="rounded-full border border-ivory-300 bg-white px-5 py-3 text-sm font-semibold text-ink-800 hover:border-gold-400">QR code des tables</a>
                @if ($total > 0)
                    <a href="{{ route('couple.album.download') }}" class="rounded-full bg-ink-900 px-5 py-3 text-sm font-semibold text-ivory-50 shadow-soft hover:bg-ink-800">Tout télécharger ({{ $total }})</a>
                @endif
            </div>
        </div>
    </x-slot>

    @if (session('status'))
        <div class="mb-6 rounded-2xl bg-sage-50 px-5 py-4 text-sm font-medium text-sage-700">{{ session('status') }}</div>
    @endif

    @unless ($wedding->album_enabled)
        <div class="mb-6 flex flex-col gap-3 rounded-2xl bg-amber-50 px-5 py-4 text-sm text-amber-700 sm:flex-row sm:items-center sm:justify-between">
            <span>L'album est désactivé : vos invités ne peuvent ni le voir ni y déposer de photos.</span>
            <a href="{{ route('weddings.edit', $wedding) }}#contenus" class="shrink-0 font-semibold underline-offset-4 hover:underline">L'activer</a>
        </div>
    @endunless

    @if ($photos->isEmpty())
        <div class="card px-6 py-16 text-center">
            <x-application-logo class="mx-auto h-12 w-auto text-gold-300" />
            <p class="mt-5 font-serif text-3xl text-ink-900">L'album attend ses premières photos</p>
            <p class="mx-auto mt-2 max-w-md text-ink-500">Imprimez le QR code et posez-le sur chaque table : vos invités y déposeront leurs plus beaux clichés.</p>
            <a href="{{ route('couple.album.qr') }}" target="_blank" class="mt-6 inline-flex rounded-full bg-ink-900 px-6 py-3 text-sm font-semibold text-ivory-50">Imprimer le QR code</a>
        </div>
    @else
        <div class="columns-2 gap-3 sm:columns-3 lg:columns-4">
            @foreach ($photos as $photo)
                <figure @class(['group relative mb-3 break-inside-avoid overflow-hidden rounded-2xl bg-ivory-100', 'opacity-50' => $photo->is_hidden]) x-data="{ sure: false }">
                    <a href="{{ $photo->url }}" target="_blank">
                        <img src="{{ $photo->url }}" alt="Photo de {{ $photo->author_name ?? 'un invité' }}" loading="lazy" class="w-full" @if ($photo->width) width="{{ $photo->width }}" height="{{ $photo->height }}" @endif>
                    </a>
                    <figcaption class="flex items-center justify-between gap-2 px-3 py-2 text-xs">
                        <span class="truncate text-ink-600">{{ $photo->author_name ?? 'Invité' }}@if ($photo->is_hidden) · <strong>masquée</strong>@endif</span>
                        {{-- Masquer ou supprimer : l'équipe ; le couple regarde et télécharge. --}}
                        @can('manageGuests', $wedding)
                        <span class="flex shrink-0 gap-2" x-show="!sure">
                            <form method="POST" action="{{ route('couple.album.toggle', $photo) }}">
                                @csrf @method('PATCH')
                                <button class="font-semibold text-ink-500 hover:text-ink-900">{{ $photo->is_hidden ? 'Afficher' : 'Masquer' }}</button>
                            </form>
                            <button type="button" x-on:click="sure = true" class="font-semibold text-clay-700">Supprimer</button>
                        </span>
                        <form method="POST" action="{{ route('couple.album.destroy', $photo) }}" class="flex shrink-0 gap-2" x-show="sure" x-cloak>
                            @csrf @method('DELETE')
                            <button class="font-semibold text-clay-700">Confirmer</button>
                            <button type="button" x-on:click="sure = false" class="text-ink-500">Annuler</button>
                        </form>
                        @endcan
                    </figcaption>
                </figure>
            @endforeach
        </div>
        <div class="mt-6">{{ $photos->links() }}</div>
    @endif
</x-app-layout>
