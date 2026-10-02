{{--
    Page invité : /i/{token}

    Une seule page qui défile, où chaque élément entre en scène : ornements
    qui se dessinent, arche dorée, poussière d'or, frise du programme qui se
    trace au défilement, pétales à la confirmation.
    Gabarit unique pour tous les mariages ; le thème fournit couleurs,
    polices et ornements (invitation/themes/{theme}/...).

    Contraintes : Android d'entrée de gamme, 3G. CSS et JS en ligne, aucun
    framework, aucune image. Sans JavaScript, tout reste lisible et utilisable.
--}}
@php
    use App\Enums\RsvpStatus;
    use App\Support\PhoneNumber;

    $couple = $wedding->couple_names;
    $date = $wedding->wedding_date;
    $dateLong = ucfirst($date->translatedFormat('l j F Y'));
    $hasAnswered = $guest->rsvp_status !== RsvpStatus::EnAttente;
    $isComing = $guest->rsvp_status === RsvpStatus::Confirme;

    // Valeurs du formulaire : saisie précédente en cas d'erreur, sinon réponse enregistrée.
    $currentStatus = old('rsvp_status', $hasAnswered ? $guest->rsvp_status->value : null);
    $currentCompanions = (int) old('companions_count', $guest->companions_count);
    $currentMessage = old('message_to_couple', $guest->message_to_couple);

    $companionsText = fn (int $n) => $n === 0 ? '' : ' avec '.$n.' accompagnant'.($n > 1 ? 's' : '');
    $accounts = $wedding->mobileMoneyAccounts();
    $initials = str_replace(' ', '', $wedding->initials);

    $past = $countdownTarget->isPast();
    $diff = now()->diff($countdownTarget);
@endphp
<!DOCTYPE html>
<html lang="fr" translate="no">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $couple }} · Invitation pour {{ $guest->display_name }}</title>

    {{-- Lien personnel : jamais indexé, jamais transmis aux sites externes (Google Maps...). --}}
    <meta name="robots" content="noindex, nofollow">
    {{-- Empêche la traduction automatique de déformer les textes des mariés. --}}
    <meta name="google" content="notranslate">
    <meta name="referrer" content="no-referrer">
    <meta name="theme-color" content="{{ $palette['browser'] ?? $theme->browserColor() }}">
    <meta name="description" content="{{ $couple }} vous invitent à célébrer leur mariage le {{ $dateLong }}.">

    {{-- Aperçu du lien partagé sur WhatsApp. --}}
    <meta property="og:type" content="website">
    <meta property="og:locale" content="fr_FR">
    <meta property="og:site_name" content="OuiDay">
    <meta property="og:title" content="{{ $couple }} vous invitent à leur mariage">
    <meta property="og:description" content="{{ $dateLong }} · Invitation personnelle pour {{ $guest->display_name }}.">
    <meta property="og:url" content="{{ url()->current() }}">
    @php
        // Image générée (prénoms, date, couleurs du thème, sur la photo s'il y en a une) ;
        // à défaut, la photo de couverture brute.
        $ogImage = ($ogImage ?? null) ?: ($wedding->cover_photo_url ? url($wedding->cover_photo_url) : null);
    @endphp
    @if ($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
        @if (str_starts_with($ogImage, 'https://'))
            <meta property="og:image:secure_url" content="{{ $ogImage }}">
        @endif
        <meta property="og:image:type" content="image/jpeg">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:alt" content="Invitation au mariage de {{ $couple }}, {{ $dateLong }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:image" content="{{ $ogImage }}">
    @endif
    <meta name="twitter:title" content="{{ $couple }} vous invitent à leur mariage">
    <meta name="twitter:description" content="{{ $dateLong }} · Invitation personnelle pour {{ $guest->display_name }}.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="{{ $theme->fontsUrl() }}">

    {{-- Signale au CSS que JavaScript est actif (sinon : pas d'enveloppe ni d'animation d'entrée). --}}
    <script>document.documentElement.classList.add('js')</script>

    <style>
        @include($theme->view('style'))
        {{-- Couleurs personnalisées du mariage (hexadécimaux validés), par-dessus le thème. --}}
        {!! $palette['css'] !!}
        @include('invitation.partials.style')
    </style>
</head>
<body class="{{ $justAnswered ? '' : 'is-locked' }}">
    @if ($preview ?? false)
        {{-- Aperçu admin : bandeau visible, réponses désactivées. --}}
        <div style="position:fixed;top:0;left:0;right:0;z-index:70;padding:8px 12px;background:#1C1714;color:#F0D27E;font:600 12px/1.4 system-ui,sans-serif;text-align:center;letter-spacing:.06em">APERÇU · les réponses sont désactivées</div>
    @endif

    {{-- Poussière d'or flottante (canvas léger, désactivé si « réduire les animations »). --}}
    <canvas class="dust" data-dust aria-hidden="true"></canvas>
    <div class="scroll-progress" data-scroll-progress aria-hidden="true"></div>

    {{-- ================= L'enveloppe ================= --}}
    @unless ($justAnswered)
        <div class="envelope-screen" data-envelope-screen>
            @include($theme->view('corner'), ['class' => 'corner--tl'])
            @include($theme->view('corner'), ['class' => 'corner--br'])

            <p class="woezo" lang="ee">Woezɔ&nbsp;!</p>
            <p class="for">Une invitation vous attend</p>
            <p class="guest-name script">Pour {{ $guest->display_name }}</p>

            <button type="button" class="envelope" data-envelope aria-label="Ouvrir l'invitation">
                <span class="env-back"></span>
                <span class="env-letter">
                    <span class="script">{{ $couple }}</span>
                    <small>{{ $date->format('d · m · Y') }}</small>
                </span>
                <span class="env-front"></span>
                <span class="env-flap"><span class="env-flap-inner"></span></span>
                <span class="env-seal">{{ $initials }}</span>
            </button>

            <p class="hint">Touchez l'enveloppe pour l'ouvrir</p>
        </div>
    @endunless

    <div class="band"></div>

    <main>
        {{-- ================= 1. L'annonce ================= --}}
        <header class="hero" data-reveal="hero">
            @include($theme->view('corner'), ['class' => 'corner--tl'])
            @include($theme->view('corner'), ['class' => 'corner--tr'])
            @include($theme->view('corner'), ['class' => 'corner--bl'])
            @include($theme->view('corner'), ['class' => 'corner--br'])

            <div class="arch">
                {{-- Arche dorée qui se trace autour des prénoms. --}}
                <svg class="arch-frame" viewBox="0 0 300 440" fill="none" stroke="currentColor" preserveAspectRatio="none" aria-hidden="true">
                    <path class="draw" pathLength="1" stroke-width="1.4" d="M14 432V150A136 136 0 0 1 286 150V432"/>
                    <path class="draw" pathLength="1" stroke-width=".8" d="M26 432V154A124 124 0 0 1 274 154V432"/>
                </svg>

                <div class="arch-content">
                    @if ($wedding->families_line)
                        {{-- Formule traditionnelle : ce sont les familles qui invitent. --}}
                        <p class="eyebrow">Les familles</p>
                        <p class="families">{{ $wedding->families_line }}</p>
                        <p class="intro">ont l'honneur et la joie de vous convier au mariage de leurs enfants</p>
                    @else
                        <p class="eyebrow">Ensemble avec leurs familles</p>
                        <p class="intro">ont la joie de vous convier à leur mariage</p>
                    @endif

                    <h1 class="names script">
                        <span class="name">{{ $wedding->groom_name }}</span>
                        <span class="amp">&amp;</span>
                        <span class="name">{{ $wedding->bride_name }}</span>
                    </h1>

                    @include($theme->view('divider'))
                    <p class="date">{{ $dateLong }}</p>
                    <p class="place">Lomé · Togo</p>
                </div>
            </div>

            <a class="scroll-cue" href="#bienvenue" aria-label="Découvrir l'invitation">
                <span>Découvrir</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </a>
        </header>

        <div class="wrap">
            {{-- ================= 2. Carte personnelle ================= --}}
            <section class="paper welcome" id="bienvenue" data-reveal="zoom">
                <div class="band"></div>
                <p class="eyebrow">Invitation personnelle pour</p>
                <p class="guest script">{{ $guest->display_name }}</p>
                @include($theme->view('divider'))
                @if ($wedding->welcome_message)
                    <p class="message">{{ $wedding->welcome_message }}</p>
                @endif
                <p class="sign script">{{ $couple }}</p>
            </section>

            {{-- ================= 3. Compte à rebours ================= --}}
            <section class="countdown" data-reveal="up" aria-label="Compte à rebours">
                <p class="eyebrow">Le grand jour approche</p>
                <h2 class="section-title script">Plus que…</h2>
                <div class="rings" data-countdown="{{ $countdownTarget->toIso8601String() }}" @if ($past) hidden @endif>
                    @foreach ([['days', 'Jours', $diff->days, 365], ['hours', 'Heures', $diff->h, 24], ['minutes', 'Minutes', $diff->i, 60], ['seconds', 'Secondes', $diff->s, 60]] as [$unit, $label, $value, $max])
                        <div class="ring" style="--p: {{ $past ? 0 : min(1, $value / $max) }}">
                            <svg viewBox="0 0 64 64" aria-hidden="true">
                                <circle class="track" cx="32" cy="32" r="28"/>
                                <circle class="value" cx="32" cy="32" r="28" pathLength="1" data-ring="{{ $unit }}" data-max="{{ $max }}"/>
                            </svg>
                            <span class="num" data-unit="{{ $unit }}">{{ $unit === 'days' ? $value : sprintf('%02d', $value) }}</span>
                            <span class="lbl">{{ $label }}</span>
                        </div>
                    @endforeach
                </div>
                <p class="done script" data-countdown-done @unless ($past) hidden @endunless>C'est le grand jour&nbsp;!</p>
            </section>

            {{-- ================= 4. Le programme (uniquement les événements de l'invité) ================= --}}
            @if ($events->isNotEmpty())
                <section class="program" id="programme">
                    <div class="section-head" data-reveal="up">
                        <p class="eyebrow">Le programme</p>
                        <h2 class="section-title script">Les grands moments</h2>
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
                                    <p class="event-when">{{ ucfirst($event->starts_at->translatedFormat('l j F')) }}</p>
                                    <p class="event-time">{{ $event->starts_at->format('H\hi') }}</p>
                                    <h3>{{ $event->title }}</h3>
                                    <p class="venue">{{ $event->venue_name }}</p>
                                    @if ($event->address)
                                        <p class="address">{{ $event->address }}</p>
                                    @endif
                                    @if ($event->dress_code)
                                        <p class="dress"><span>Tenue</span> {{ $event->dress_code }}</p>
                                    @endif
                                    <div class="event-actions">
                                        <a href="{{ $event->directions_url }}" target="_blank" rel="noopener noreferrer">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                                            Itinéraire
                                        </a>
                                        {{-- Google Agenda par défaut (Android) ; le script bascule vers le .ics sur iPhone. --}}
                                        <a href="{{ $event->googleCalendarUrl($couple) }}" data-ics="{{ route('invitation.calendar', [$guest->token, $event]) }}" target="_blank" rel="noopener noreferrer">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/></svg>
                                            Agenda
                                        </a>
                                    </div>
                                </article>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            {{-- ================= 5. Notre histoire ================= --}}
            @if (filled($wedding->love_story))
                <section class="story">
                    <div class="section-head" data-reveal="up">
                        <p class="eyebrow">Il était une fois</p>
                        <h2 class="section-title script">Notre histoire</h2>
                        @include($theme->view('divider'))
                    </div>
                    <div class="story-text">
                        @foreach (preg_split('/\R{2,}/', trim($wedding->love_story)) as $paragraph)
                            <p data-reveal="blur">{{ $paragraph }}</p>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- ================= 6. Bon à savoir ================= --}}
            @if ($wedding->hasPracticalInfo())
                <section class="paper practical" data-reveal="up">
                    <div class="band"></div>
                    <p class="eyebrow">Bon à savoir</p>
                    <h2>Infos pratiques</h2>
                    @include($theme->view('divider'))
                    @if ($wedding->practical_info)
                        <ul class="info-list">
                            @foreach (preg_split('/\R+/', trim($wedding->practical_info)) as $line)
                                <li>{{ ltrim($line, "-•* \t") }}</li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($wedding->protocol_phone)
                        <a class="btn-whatsapp" href="https://wa.me/{{ PhoneNumber::forWhatsApp($wedding->protocol_phone) }}?text={{ rawurlencode("Bonjour, je suis {$guest->display_name}, invité(e) au mariage de {$couple}.") }}" target="_blank" rel="noopener noreferrer">
                            @include('invitation.partials.whatsapp-icon')
                            Écrire au protocole{{ $wedding->protocol_name ? ' ('.$wedding->protocol_name.')' : '' }}
                        </a>
                    @endif
                </section>
            @endif

            {{-- ================= 7. La réponse ================= --}}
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

            {{-- ================= Billet d'entrée (invités confirmés) ================= --}}
            @if ($ticketQr)
                <section class="paper ticket" id="billet" data-reveal="zoom">
                    <div class="band"></div>
                    <p class="eyebrow">Votre billet d'entrée</p>
                    <h2>À présenter à l'accueil</h2>
                    @include($theme->view('divider'))

                    <div class="ticket-qr" aria-label="QR code d'entrée">{!! $ticketQr !!}</div>
                    <p class="ticket-code">{{ $guest->checkin_code_formatted }}</p>
                    <p class="ticket-people">
                        Valable pour <strong>{{ $guest->expected_people }} personne{{ $guest->expected_people > 1 ? 's' : '' }}</strong>
                        @if ($guest->table_name) · <span style="white-space:nowrap">{{ $guest->table_name }}</span> @endif
                    </p>

                    <a class="btn-primary" href="{{ route('invitation.ticket', $guest->token) }}">
                        Télécharger mon invitation (PDF)
                    </a>
                    <p class="ticket-hint">Une capture d'écran de ce QR code suffit aussi. Il ne fonctionne qu'une seule fois à l'entrée.</p>
                </section>
            @endif
        </div>

        {{-- ================= 8. Livre d'or : défilement continu ================= --}}
        @if ($guestbook->isNotEmpty())
            <section class="guestbook" data-reveal="up">
                <div class="section-head">
                    <p class="eyebrow">Livre d'or</p>
                    <h2 class="section-title script">Vos mots doux</h2>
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

        {{-- ================= 9. Contributions : carte dorée ================= --}}
        @if (count($accounts))
            <section class="wrap gifts" data-reveal="up">
                <div class="section-head">
                    <p class="eyebrow">Pour ceux qui le souhaitent</p>
                    <h2 class="section-title script">Contribuer à notre foyer</h2>
                    <p class="gift-message">{{ $wedding->gift_message ?: 'Votre présence est notre plus beau cadeau. Pour ceux qui souhaitent néanmoins nous gâter, voici nos numéros.' }}</p>
                </div>
                <div class="cards">
                    @foreach ($accounts as $account)
                        <div class="gold-card" data-reveal="{{ $loop->odd ? 'left' : 'right' }}">
                            <div class="gold-card-top">
                                <span class="operator">{{ $account['operator'] ?? 'Mobile Money' }}</span>
                                <span class="chip" aria-hidden="true"></span>
                            </div>
                            <p class="number">{{ PhoneNumber::format($account['number']) }}</p>
                            <div class="gold-card-bottom">
                                <span class="holder">{{ $account['name'] ?? $couple }}</span>
                                <button type="button" class="btn-copy" data-copy="{{ preg_replace('/^\+228/', '', PhoneNumber::normalize($account['number'])) }}">Copier</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- ================= 10. Signature ================= --}}
        <footer class="footer" data-reveal="up">
            @include($theme->view('corner'), ['class' => 'corner--bl'])
            @include($theme->view('corner'), ['class' => 'corner--br'])
            <p class="eyebrow">Avec tout notre amour</p>
            <p class="script footer-names">{{ $couple }}</p>
            @include($theme->view('divider'))
            <p class="made">Invitation créée avec <a href="{{ url('/') }}">OuiDay</a></p>
        </footer>
    </main>

    <div class="band"></div>

    {{-- ================= Boutons flottants ================= --}}
    @if ($wedding->music_url)
        {{-- Musique : jamais en lecture automatique. --}}
        <audio data-music src="{{ $wedding->music_url }}" preload="none" loop></audio>
        <button type="button" class="fab-music" data-music-toggle aria-pressed="false" aria-label="Activer la musique">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2.5"/><path d="M12 3a9 9 0 0 1 9 9"/></svg>
        </button>
    @endif
    @if ($rsvpOpen && ! $justAnswered)
        <a class="fab-reply" href="#reponse" data-fab-reply>{{ $hasAnswered ? 'Ma réponse' : 'Répondre' }}</a>
    @endif

    <script>
        @include('invitation.partials.script')
    </script>
</body>
</html>
