{{-- 7. La réponse : présence, événements, accompagnants (avec leurs prénoms), un mot pour les mariés. --}}
@php
    $tableLine = function () use ($guest, $seatingTable) {
        if (! $guest->table_name) {
            return null;
        }

        return $seatingTable?->location_hint ? $guest->table_name.' · '.$seatingTable->location_hint : $guest->table_name;
    };
    $attending = $events->filter(fn ($e) => $e->pivot?->rsvp_status === \App\Enums\RsvpStatus::Confirme->value);
    $askEvents = $events->count() > 1;
@endphp
<section class="paper rsvp" id="reponse" data-reveal="up" data-rsvp-section>
    <div class="band"></div>
    <p class="eyebrow">{{ __('Répondez-nous') }}</p>
    <h2>{{ __('Serez-vous des nôtres ?') }}</h2>
    @include($theme->view('divider'))

    @if ($justAnswered)
        {{-- Remerciement juste après l'envoi. --}}
        <div class="thanks" @if ($isComing) data-celebrate @endif>
            <svg class="check" viewBox="0 0 52 52" fill="none" aria-hidden="true">
                <circle class="draw" pathLength="1" cx="26" cy="26" r="24" stroke="currentColor" stroke-width="1.5"/>
                <path class="draw draw--late" pathLength="1" d="M15 27l7 7 15-16" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            @if ($isComing)
                <p class="big script">{{ __('Merci :name !', ['name' => $guest->display_name]) }}</p>
                <p>{{ __('Votre présence est confirmée:with.', ['with' => $companionsText($guest->companions_count)]) }} {{ __(':couple ont hâte de célébrer ce jour avec vous.', ['couple' => $couple]) }}</p>
                @if ($askEvents && $attending->count() < $events->count())
                    <p class="table-badge">{{ __('Vous serez là pour :events', ['events' => $attending->pluck('title')->join(', ', ' '.__('et').' ')]) }}</p>
                @endif
                @if ($tableLine())
                    <p class="table-badge">{{ __('Votre table') }} <strong>{{ $tableLine() }}</strong></p>
                @endif
                @include('invitation.partials.quiz-teaser', ['title' => __('Une dernière chose : le défi des invités !')])
            @else
                <p class="big script">{{ __('Merci de nous avoir prévenus') }}</p>
                <p>{{ __('Vous nous manquerez. Nous penserons à vous en ce jour si particulier.') }}</p>
            @endif
        </div>
    @elseif ($hasAnswered)
        <div class="status">
            {{ __('Votre réponse :') }}
            <strong>{{ $isComing ? __('je serai présent(e)').$companionsText($guest->companions_count) : __('je ne pourrai pas venir') }}</strong>
            @if ($isComing && $askEvents && $attending->count() < $events->count())
                <br><small>{{ $attending->pluck('title')->join(', ', ' '.__('et').' ') }}</small>
            @endif
        </div>
        @if ($isComing && $tableLine())
            <p class="table-badge">{{ __('Votre table') }} <strong>{{ $tableLine() }}</strong></p>
        @endif
    @elseif ($wedding->rsvp_deadline && $rsvpOpen)
        <p class="deadline">{{ __('Merci de nous répondre avant le') }} <strong>{{ $shortDate($wedding->rsvp_deadline) }}</strong>.</p>
    @endif

    @if ($rsvpOpen)
        @if ($hasAnswered && ! $errors->any())
            <button type="button" class="btn-link" data-toggle-form>{{ __('Modifier ma réponse') }}</button>
        @endif

        @if ($errors->any())
            <div class="errors" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('invitation.respond', $guest->token) }}" data-rsvp-form
              class="{{ $hasAnswered && ! $errors->any() ? 'is-collapsed' : '' }}">
            @csrf

            <fieldset class="choices">
                <legend class="sr-only">{{ __('Votre réponse') }}</legend>
                <label class="choice">
                    <input type="radio" name="rsvp_status" value="{{ \App\Enums\RsvpStatus::Confirme->value }}" required @checked($currentStatus === \App\Enums\RsvpStatus::Confirme->value)>
                    <span>{{ __('Oui, avec grand plaisir !') }}</span>
                </label>
                <label class="choice">
                    <input type="radio" name="rsvp_status" value="{{ \App\Enums\RsvpStatus::Decline->value }}" @checked($currentStatus === \App\Enums\RsvpStatus::Decline->value)>
                    <span>{{ __('Hélas, je ne pourrai pas venir') }}</span>
                </label>
            </fieldset>

            {{-- Plusieurs moments (dot, église, réception...) : l'invité dit auxquels il viendra. --}}
            @if ($askEvents)
                <fieldset class="field event-choices" data-if-yes>
                    <legend class="label">{{ __('Je serai là pour') }}</legend>
                    <input type="hidden" name="events_shown" value="1">
                    @foreach ($events as $event)
                        <label class="check event-check">
                            <input type="checkbox" name="events[]" value="{{ $event->id }}" @checked(in_array($event->id, array_map('intval', (array) $currentEvents), true))>
                            <span><strong>{{ $event->title }}</strong> <small>{{ $dayDate($event->starts_at) }} · {{ $time($event->starts_at) }}</small></span>
                        </label>
                    @endforeach
                </fieldset>
            @endif

            @if ($guest->max_companions > 0)
                <div class="field" data-companions data-if-yes>
                    <span class="label" id="companions-label">{{ __('Accompagnants') }}</span>
                    <div class="stepper">
                        <button type="button" data-step="-1" aria-label="{{ __('Retirer un accompagnant') }}">−</button>
                        <input type="number" name="companions_count" value="{{ min($currentCompanions, $guest->max_companions) }}"
                               min="0" max="{{ $guest->max_companions }}" inputmode="numeric" aria-labelledby="companions-label">
                        <button type="button" data-step="1" aria-label="{{ __('Ajouter un accompagnant') }}">+</button>
                    </div>
                    <p class="help">{{ trans_choice('Votre invitation est valable pour vous et :count accompagnant au maximum.|Votre invitation est valable pour vous et :count accompagnants au maximum.', $guest->max_companions, ['count' => $guest->max_companions]) }}</p>

                    {{-- Prénoms des accompagnants : l'accueil et les mariés savent qui vient. --}}
                    <div class="companion-names">
                        @for ($i = 0; $i < $guest->max_companions; $i++)
                            <input type="text" name="companion_names[{{ $i }}]" maxlength="80" data-companion-name
                                   value="{{ $currentNames[$i] ?? '' }}"
                                   placeholder="{{ __('Prénom de l\'accompagnant :n (facultatif)', ['n' => $i + 1]) }}"
                                   aria-label="{{ __('Prénom de l\'accompagnant :n', ['n' => $i + 1]) }}"
                                   @class(['is-hidden' => $i >= $currentCompanions])>
                        @endfor
                    </div>
                </div>
            @endif

            <div class="field">
                <label class="label" for="message">{{ __('Un mot pour les mariés') }} <small>({{ __('facultatif') }})</small></label>
                <textarea id="message" name="message_to_couple" maxlength="500" placeholder="{{ __('Vos vœux, une anecdote, un mot doux…') }}">{{ $currentMessage }}</textarea>
                @if ($wedding->guestbook_enabled)
                    <label class="check">
                        <input type="checkbox" name="message_is_public" value="1" @checked(old('message_is_public', $guest->message_is_public))>
                        <span>{{ __('Afficher mon mot dans le livre d\'or') }}</span>
                    </label>
                @endif
            </div>

            <button type="submit" class="btn-primary" data-sending="{{ __('Envoi en cours…') }}" @disabled($preview ?? false)>{{ __('Envoyer ma réponse') }}</button>
        </form>
    @elseif (! $isOver)
        <p class="closed">{{ __('Les réponses sont closes depuis le :date. Pour toute question, contactez directement les mariés.', ['date' => $shortDate($wedding->rsvp_deadline)]) }}</p>
    @endif
</section>
