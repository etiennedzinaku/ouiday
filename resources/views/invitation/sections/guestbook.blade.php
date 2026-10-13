{{-- 8. Livre d'or : défilement continu. --}}
@if ($guestbook->isNotEmpty())
    <section class="guestbook" data-reveal="up">
        <div class="section-head">
            <p class="eyebrow">{{ __('Livre d\'or') }}</p>
            <h2 class="section-title script">{{ __('Vos mots doux') }}</h2>
        </div>
        <div class="marquee">
            {{-- Contenu doublé pour une boucle sans à-coup. --}}
            <div class="marquee-track" style="--count: {{ $guestbook->count() }}">
                @foreach ([false, true] as $copy)
                    @foreach ($guestbook as $note)
                        <figure class="note" @if ($copy) aria-hidden="true" @endif>
                            <blockquote>«&nbsp;{{ $note->message_to_couple }}&nbsp;»</blockquote>
                            <figcaption>{{ $note->display_name }}</figcaption>
                        </figure>
                    @endforeach
                @endforeach
            </div>
        </div>
    </section>
@endif
