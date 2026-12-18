{{-- Les mots laissés par les invités. --}}
<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ $wedding->couple_names }}@if ($wedding->label) · {{ $wedding->label }}@endif</p>
        <h1 class="mt-2 font-serif text-5xl font-medium text-ink-900">Vos <span class="italic text-gold-600">mots doux</span></h1>
        <p class="mt-2 text-ink-500">{{ $messages->total() }} message{{ $messages->total() > 1 ? 's' : '' }} laissé{{ $messages->total() > 1 ? 's' : '' }} par vos invités.</p>
    </x-slot>

    @if ($messages->isEmpty())
        <div class="card px-6 py-16 text-center">
            <x-application-logo class="mx-auto h-12 w-auto text-gold-300" />
            <p class="mt-5 font-serif text-2xl text-ink-900">Pas encore de message</p>
            <p class="mt-2 text-ink-500">Les mots que vos invités écrivent en répondant apparaîtront ici.</p>
        </div>
    @else
        <div class="columns-1 gap-5 md:columns-2 xl:columns-3">
            @foreach ($messages as $guest)
                <figure class="card mb-5 break-inside-avoid p-6">
                    <svg class="h-7 w-7 text-gold-300" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M9.6 6C6.5 7.4 4.5 10.2 4.5 13.6c0 2.6 1.6 4.4 3.7 4.4 1.9 0 3.3-1.4 3.3-3.2 0-1.8-1.3-3.1-3-3.1-.3 0-.7 0-.9.1.4-1.8 2-3.5 3.8-4.4L9.6 6Zm9 0c-3.1 1.4-5.1 4.2-5.1 7.6 0 2.6 1.6 4.4 3.7 4.4 1.9 0 3.3-1.4 3.3-3.2 0-1.8-1.3-3.1-3-3.1-.3 0-.7 0-.9.1.4-1.8 2-3.5 3.8-4.4L18.6 6Z"/></svg>
                    <blockquote class="mt-3 font-serif text-xl italic leading-relaxed text-ink-800">{{ $guest->message_to_couple }}</blockquote>
                    <figcaption class="mt-4 flex items-center justify-between gap-3 border-t border-ivory-200 pt-4 text-sm">
                        <span>
                            <span class="block font-semibold text-ink-900">{{ $guest->display_name }}</span>
                            <span class="text-xs text-ink-400">{{ $guest->responded_at?->translatedFormat('j F à H\hi') }}</span>
                        </span>
                        <span class="flex flex-col items-end gap-1">
                            @if ($guest->rsvp_status === \App\Enums\RsvpStatus::Confirme)
                                <span class="pill bg-sage-50 text-sage-700">Présent·e</span>
                            @else
                                <span class="pill bg-clay-50 text-clay-700">Absent·e</span>
                            @endif
                            @if ($guest->message_is_public)
                                <span class="text-[0.7rem] text-ink-400">Visible dans le livre d'or</span>
                            @endif
                        </span>
                    </figcaption>
                </figure>
            @endforeach
        </div>
        <div class="mt-6">{{ $messages->links() }}</div>
    @endif
</x-app-layout>
