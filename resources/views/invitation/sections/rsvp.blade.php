{{-- 7. La réponse. --}}
<section class="paper rsvp" id="reponse" data-reveal="up" data-rsvp-section>
    <div class="band"></div>
    <p class="eyebrow">Répondez-nous</p>
    <h2>Serez-vous des nôtres&nbsp;?</h2>
    @include($theme->view('divider'))

    @if ($justAnswered)
        {{-- Remerciement juste après l'envoi. --}}
        <div class="thanks" @if ($isComing) data-celebrate @endif>
            <svg class="check" viewBox="0 0 52 52" fill="none" aria-hidden="true">
                <circle class="draw" pathLength="1" cx="26" cy="26" r="24" stroke="currentColor" stroke-width="1.5"/>
                <path class="draw draw--late" pathLength="1" d="M15 27l7 7 15-16" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            @if ($isComing)
                <p class="big script">Merci {{ $guest->display_name }}&nbsp;!</p>
                <p>Votre présence est confirmée{{ $companionsText($guest->companions_count) }}. {{ $couple }} ont hâte de célébrer ce jour avec vous.</p>
                @if ($guest->table_name)
                    <p class="table-badge">Votre table <strong>{{ $guest->table_name }}</strong></p>
                @endif
            @else
                <p class="big script">Merci de nous avoir prévenus</p>
                <p>Vous nous manquerez. Nous penserons à vous en ce jour si particulier.</p>
            @endif
        </div>
    @elseif ($hasAnswered)
        <div class="status">
            Votre réponse :
            <strong>{{ $isComing ? 'je serai présent(e)'.$companionsText($guest->companions_count) : 'je ne pourrai pas venir' }}</strong>
        </div>
        @if ($isComing && $guest->table_name)
            <p class="table-badge">Votre table <strong>{{ $guest->table_name }}</strong></p>
        @endif
    @elseif ($wedding->rsvp_deadline && $rsvpOpen)
        <p class="deadline">Merci de nous répondre avant le <strong>{{ $wedding->rsvp_deadline->translatedFormat('j F Y') }}</strong>.</p>
    @endif

    @if ($rsvpOpen)
        @if ($hasAnswered && ! $errors->any())
            <button type="button" class="btn-link" data-toggle-form>Modifier ma réponse</button>
        @endif

        @if ($errors->any())
            <div class="errors" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('invitation.respond', $guest->token) }}" data-rsvp-form
              class="{{ $hasAnswered && ! $errors->any() ? 'is-collapsed' : '' }}">
            @csrf

            <fieldset class="choices">
                <legend class="sr-only">Votre réponse</legend>
                <label class="choice">
                    <input type="radio" name="rsvp_status" value="{{ \App\Enums\RsvpStatus::Confirme->value }}" required @checked($currentStatus === \App\Enums\RsvpStatus::Confirme->value)>
                    <span>Oui, avec grand plaisir&nbsp;!</span>
                </label>
                <label class="choice">
                    <input type="radio" name="rsvp_status" value="{{ \App\Enums\RsvpStatus::Decline->value }}" @checked($currentStatus === \App\Enums\RsvpStatus::Decline->value)>
                    <span>Hélas, je ne pourrai pas venir</span>
                </label>
            </fieldset>

            @if ($guest->max_companions > 0)
                <div class="field" data-companions>
                    <span class="label" id="companions-label">Accompagnants</span>
                    <div class="stepper">
                        <button type="button" data-step="-1" aria-label="Retirer un accompagnant">−</button>
                        <input type="number" name="companions_count" value="{{ min($currentCompanions, $guest->max_companions) }}"
                               min="0" max="{{ $guest->max_companions }}" inputmode="numeric" aria-labelledby="companions-label">
                        <button type="button" data-step="1" aria-label="Ajouter un accompagnant">+</button>
                    </div>
                    <p class="help">Votre invitation est valable pour vous et {{ $guest->max_companions }} accompagnant{{ $guest->max_companions > 1 ? 's' : '' }} au maximum.</p>
                </div>
            @endif

            <div class="field">
                <label class="label" for="message">Un mot pour les mariés <small>(facultatif)</small></label>
                <textarea id="message" name="message_to_couple" maxlength="500" placeholder="Vos vœux, une anecdote, un mot doux…">{{ $currentMessage }}</textarea>
                @if ($wedding->guestbook_enabled)
                    <label class="check">
                        <input type="checkbox" name="message_is_public" value="1" @checked(old('message_is_public', $guest->message_is_public))>
                        <span>Afficher mon mot dans le livre d'or</span>
                    </label>
                @endif
            </div>

            <button type="submit" class="btn-primary" @disabled($preview ?? false)>Envoyer ma réponse</button>
        </form>
    @else
        <p class="closed">Les réponses sont closes depuis le {{ $wedding->rsvp_deadline->translatedFormat('j F Y') }}. Pour toute question, contactez directement les mariés.</p>
    @endif
</section>
