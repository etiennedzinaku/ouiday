{{-- 4. Le programme (uniquement les événements de l'invité). --}}
@if ($events->isNotEmpty())
    <section class="program" id="programme">
        <div class="section-head" data-reveal="up">
            <p class="eyebrow">{{ __('Le programme') }}</p>
            <h2 class="section-title script">{{ __('Les grands moments') }}</h2>
            @include($theme->view('divider'))
        </div>

        <ol class="timeline" data-timeline>
            <span class="timeline-line" aria-hidden="true"><span data-timeline-fill></span></span>
            @foreach ($events as $event)
                <li class="event" data-reveal="{{ $loop->odd ? 'left' : 'right' }}">
                    <span class="event-dot" aria-hidden="true">
                        @include('invitation.partials.event-icon', ['type' => $event->type])
                    </span>
                    <article class="event-card">
                        <p class="event-when">{{ $dayDate($event->starts_at) }}</p>
                        <p class="event-time">{{ $time($event->starts_at) }}</p>
                        <h3>{{ $event->title }}</h3>
                        <p class="venue">{{ $event->venue_name }}</p>
                        @if ($event->address)
                            <p class="address">{{ $event->address }}</p>
                        @endif
                        @if ($event->dress_code)
                            <p class="dress"><span>{{ __('Tenue') }}</span> {{ $event->dress_code }}</p>
                        @endif
                        <div class="event-actions">
                            {{-- Retransmission en ligne, pour les invités qui ne peuvent pas venir. --}}
                            @if ($event->stream_url)
                                <a href="{{ $event->stream_url }}" target="_blank" rel="noopener noreferrer">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="2.5" y="6" width="13" height="12" rx="2"/><path d="m15.5 10.5 6-3.5v10l-6-3.5"/></svg>
                                    {{ __('Suivre en direct') }}
                                </a>
                            @elseif ($event->stream_planned)
                                <a href="#" role="button" data-stream-soon aria-expanded="false">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="2.5" y="6" width="13" height="12" rx="2"/><path d="m15.5 10.5 6-3.5v10l-6-3.5"/></svg>
                                    {{ __('Suivre en direct') }}
                                </a>
                            @endif
                            <a href="{{ $event->directions_url }}" target="_blank" rel="noopener noreferrer">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                                {{ __('Itinéraire') }}
                            </a>
                            {{-- Google Agenda par défaut (Android) ; le script bascule vers le .ics sur iPhone. --}}
                            <a href="{{ $event->googleCalendarUrl($couple) }}" data-ics="{{ route('invitation.calendar', [$guest->token, $event]) }}" target="_blank" rel="noopener noreferrer">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/></svg>
                                {{ __('Agenda') }}
                            </a>
                        </div>
                        @if (! $event->stream_url && $event->stream_planned)
                            <p class="stream-soon" data-stream-soon-note hidden>{{ __('Le lien pour suivre la cérémonie en direct sera disponible ici le jour J. Revenez sur votre invitation ce jour-là.') }}</p>
                        @endif
                    </article>
                </li>
            @endforeach
        </ol>
    </section>
@endif
