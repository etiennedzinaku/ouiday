{{--
    Page invité : /i/{token}
    Gabarit unique pour tous les mariages ; le thème fournit couleurs,
    polices et ornements (invitation/themes/{theme}/...).

    Contraintes : Android d'entrée de gamme, 3G. Donc CSS et JS en ligne,
    aucun framework JS, images optionnelles, fonctionne même sans JavaScript.
--}}
@php
    use App\Enums\RsvpStatus;

    $couple = $wedding->couple_names;
    $dateLong = ucfirst($wedding->wedding_date->translatedFormat('l j F Y'));
    $hasAnswered = $guest->rsvp_status !== RsvpStatus::EnAttente;
    $isComing = $guest->rsvp_status === RsvpStatus::Confirme;

    // Valeurs du formulaire : saisie précédente en cas d'erreur, sinon réponse enregistrée.
    $currentStatus = old('rsvp_status', $hasAnswered ? $guest->rsvp_status->value : null);
    $currentCompanions = (int) old('companions_count', $guest->companions_count);
    $currentMessage = old('message_to_couple', $guest->message_to_couple);

    $companionsText = fn (int $n) => $n === 0 ? '' : ' avec '.$n.' accompagnant'.($n > 1 ? 's' : '');

    $ogImage = $wedding->cover_photo_url ? url($wedding->cover_photo_url) : null;
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $couple }} · Invitation pour {{ $guest->display_name }}</title>

    {{-- Lien personnel : jamais indexé, jamais transmis aux sites externes (Google Maps...). --}}
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <meta name="theme-color" content="#0B2E24">
    <meta name="description" content="{{ $couple }} vous invitent à célébrer leur mariage le {{ $dateLong }}.">

    {{-- Aperçu du lien partagé sur WhatsApp. --}}
    <meta property="og:type" content="website">
    <meta property="og:locale" content="fr_FR">
    <meta property="og:site_name" content="OuiDay">
    <meta property="og:title" content="{{ $couple }} vous invitent à leur mariage 💍">
    <meta property="og:description" content="{{ $dateLong }} · Invitation personnelle pour {{ $guest->display_name }}. Ouvrez-la pour confirmer votre présence.">
    <meta property="og:url" content="{{ url()->current() }}">
    @if ($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
        <meta name="twitter:card" content="summary_large_image">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="{{ $theme->fontsUrl() }}">

    {{-- Signale au CSS que JavaScript est actif (sinon : pas d'enveloppe, page directement visible). --}}
    <script>document.documentElement.classList.add('js')</script>

    <style>
        @include($theme->view('style'))
        @include('invitation.partials.style')
    </style>
</head>
<body class="{{ $justAnswered ? 'is-revealed' : 'is-locked' }}">

    {{-- 1. Enveloppe fermée --}}
    @unless ($justAnswered)
        <div class="envelope-screen" data-envelope-screen>
            <p class="for">Une invitation vous attend</p>
            <p class="guest-name script">Pour {{ $guest->display_name }}</p>

            <button type="button" class="envelope" data-envelope aria-label="Ouvrir l'invitation">
                <span class="env-back"></span>
                <span class="env-letter">
                    <span class="script">{{ $couple }}</span>
                    <small>{{ $wedding->wedding_date->format('d · m · Y') }}</small>
                </span>
                <span class="env-front"></span>
                <span class="env-flap"><span class="env-flap-inner"></span></span>
                <span class="env-seal">{{ str_replace(' ', '', $wedding->initials) }}</span>
            </button>

            <p class="hint">Touchez l'enveloppe pour l'ouvrir</p>
        </div>
    @endunless

    <div class="band"></div>

    <main class="wrap" data-page>

        {{-- 2. Carte d'invitation --}}
        <header class="hero">
            @if ($wedding->cover_photo_url)
                <div class="cover">
                    <img src="{{ $wedding->cover_photo_url }}" alt="{{ $couple }}" width="230" height="290" decoding="async">
                </div>
            @endif
            <p class="eyebrow">Ensemble avec leurs familles</p>
            <h1 class="names script">{{ $wedding->groom_name }} <span class="amp">&amp;</span> {{ $wedding->bride_name }}</h1>
            <p class="intro">ont la joie de vous convier à leur mariage</p>
            @include($theme->view('divider'))
            <p class="date title">{{ $dateLong }}</p>
            <p class="place">Lomé · Togo</p>
        </header>

        <section class="paper welcome">
            <div class="band"></div>
            <p class="eyebrow">Invitation personnelle pour</p>
            <p class="guest script">{{ $guest->display_name }}</p>
            @include($theme->view('divider'))
            @if ($wedding->welcome_message)
                <p class="message">{{ $wedding->welcome_message }}</p>
            @endif
            <p class="sign script">{{ $couple }}</p>
        </section>

        {{-- 3. Compte à rebours --}}
        <section class="countdown" data-countdown="{{ $countdownTarget->toIso8601String() }}" aria-label="Compte à rebours">
            <p class="eyebrow">Le grand jour approche</p>
            <div class="grid" data-countdown-grid>
                @php $diff = now()->diff($countdownTarget); $past = $countdownTarget->isPast(); @endphp
                <div class="unit"><span class="num" data-unit="days">{{ $past ? 0 : $diff->days }}</span><span class="lbl">Jours</span></div>
                <div class="unit"><span class="num" data-unit="hours">{{ $past ? 0 : $diff->h }}</span><span class="lbl">Heures</span></div>
                <div class="unit"><span class="num" data-unit="minutes">{{ $past ? 0 : $diff->i }}</span><span class="lbl">Minutes</span></div>
                <div class="unit"><span class="num" data-unit="seconds">{{ $past ? 0 : $diff->s }}</span><span class="lbl">Secondes</span></div>
            </div>
            <p class="done script" data-countdown-done @unless($past) hidden @endunless>C'est le grand jour&nbsp;!</p>
        </section>

        {{-- 4. Programme (uniquement les événements de cet invité) --}}
        @if ($events->isNotEmpty())
            <section class="paper">
                <div class="band"></div>
                <p class="eyebrow">Le programme</p>
                <h2>Les grands moments</h2>
                @include($theme->view('divider'))

                <ol class="events">
                    @foreach ($events as $event)
                        <li class="event">
                            @include('invitation.partials.event-icon', ['type' => $event->type])
                            <p class="when">{{ ucfirst($event->starts_at->translatedFormat('l j F')) }} · {{ $event->starts_at->format('H\hi') }}</p>
                            <h3>{{ $event->title }}</h3>
                            <p class="venue">{{ $event->venue_name }}</p>
                            @if ($event->address)
                                <p class="address">{{ $event->address }}</p>
                            @endif
                            @if ($event->dress_code)
                                <span class="dress">Dress code · {{ $event->dress_code }}</span>
                            @endif
                            <div>
                                <a class="btn-route" href="{{ $event->directions_url }}" target="_blank" rel="noopener noreferrer">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                                    Itinéraire
                                </a>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        {{-- 5. Notre histoire --}}
        @if (filled($wedding->love_story))
            <section class="story">
                <p class="eyebrow">Il était une fois</p>
                <h2 class="script">Notre histoire</h2>
                @include($theme->view('divider'))
                <div class="text">
                    @foreach (preg_split('/\R{2,}/', trim($wedding->love_story)) as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 6 & 7. Réponse --}}
        <section class="paper rsvp" id="reponse">
            <div class="band"></div>
            <p class="eyebrow">Répondez-nous</p>
            <h2>Serez-vous des nôtres&nbsp;?</h2>
            @include($theme->view('divider'))

            @if ($wedding->rsvp_deadline && $rsvpOpen)
                <p>Merci de nous répondre avant le <strong>{{ $wedding->rsvp_deadline->translatedFormat('j F Y') }}</strong>.</p>
            @endif

            @if ($justAnswered)
                {{-- Remerciement juste après l'envoi. --}}
                <div class="thanks" @if ($isComing) data-celebrate @endif>
                    @if ($isComing)
                        <p class="big script">Merci {{ $guest->display_name }}&nbsp;!</p>
                        <p>Votre présence est confirmée{{ $companionsText($guest->companions_count) }}. {{ $couple }} ont hâte de célébrer ce jour avec vous.</p>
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

                    <fieldset class="choices" style="border:0;padding:0;margin:0">
                        <legend class="sr-only">Votre réponse</legend>
                        <label class="choice">
                            <input type="radio" name="rsvp_status" value="{{ RsvpStatus::Confirme->value }}" required @checked($currentStatus === RsvpStatus::Confirme->value)>
                            <span>Oui, avec grand plaisir&nbsp;!</span>
                        </label>
                        <label class="choice">
                            <input type="radio" name="rsvp_status" value="{{ RsvpStatus::Decline->value }}" @checked($currentStatus === RsvpStatus::Decline->value)>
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
                        <label for="message">Un mot pour les mariés <span style="text-transform:none;letter-spacing:0">(facultatif)</span></label>
                        <textarea id="message" name="message_to_couple" maxlength="500" placeholder="Vos vœux, une anecdote, un mot doux…">{{ $currentMessage }}</textarea>
                    </div>

                    <button type="submit" class="btn-primary">Envoyer ma réponse</button>
                </form>
            @else
                <p class="closed">Les réponses sont closes depuis le {{ $wedding->rsvp_deadline->translatedFormat('j F Y') }}. Pour toute question, contactez directement les mariés.</p>
            @endif
        </section>

        <footer class="footer">
            @include($theme->view('divider'))
            <p class="script">{{ $couple }}</p>
            <p class="made">Invitation créée avec <a href="{{ url('/') }}">OuiDay</a></p>
        </footer>
    </main>

    <div class="band"></div>

    {{-- 8. Musique : jamais en lecture automatique. --}}
    @if ($wedding->music_url)
        <audio data-music src="{{ $wedding->music_url }}" preload="none" loop></audio>
        <button type="button" class="music" data-music-toggle aria-pressed="false">
            <svg class="play" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M9 18V5l12-2v13M9 18a3 3 0 1 1-3-3 3 3 0 0 1 3 3zm12-2a3 3 0 1 1-3-3 3 3 0 0 1 3 3z" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>
            <svg class="pause" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 5h4v14H7zM13 5h4v14h-4z"/></svg>
            <span>Musique</span>
        </button>
    @endif

    <script>
        @include('invitation.partials.script')
    </script>
</body>
</html>
