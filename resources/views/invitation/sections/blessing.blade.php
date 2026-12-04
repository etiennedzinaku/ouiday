{{--
    Bénédiction vocale : une minute pour bénir les mariés, écoutée par eux seuls.
    Le message s'enregistre ici, avec le micro du téléphone : pas d'import de fichier.
--}}
@php
    $myBlessing ??= null;
@endphp
<section class="paper voice" id="benediction" data-reveal="up">
    <div class="band"></div>
    <p class="eyebrow">{{ __('Un vocal pour les mariés') }}</p>
    <h2>{{ __('Laissez-leur votre voix') }}</h2>
    @include($theme->view('divider'))
    <p>{{ __('Un conseil, un souvenir, une blague ou simplement « je suis tellement heureux pour vous » : enregistrez jusqu\'à une minute, dans la langue de votre choix. :couple seuls l\'écouteront, et le garderont pour toujours.', ['couple' => $couple]) }}</p>

    @if ($myBlessing)
        <div class="voice-sent">
            <p class="table-badge">{{ session('blessing_saved') ? __('Merci ! Votre vocal est bien arrivé.') : __('Votre vocal a été envoyé.') }}</p>
            <audio controls preload="none" src="{{ route('invitation.blessing.play', $guest->token) }}"></audio>
            <button type="button" class="btn-link" data-voice-again>{{ __('Enregistrer à nouveau') }}</button>
        </div>
    @endif

    <form method="POST" action="{{ route('invitation.blessing', $guest->token) }}"
          class="voice-form {{ $myBlessing ? 'is-hidden' : '' }}" data-voice data-max="60"
          data-denied="{{ __('Le micro est bloqué. Autorisez-le pour ce site dans votre navigateur, puis touchez à nouveau « Enregistrer ».') }}"
          data-failed="{{ __('L\'envoi a échoué. Vérifiez votre connexion et réessayez.') }}">
        @csrf

        {{-- L'enregistreur, affiché par le script quand le téléphone sait enregistrer. --}}
        <div class="voice-recorder is-hidden" data-voice-recorder>
            <button type="button" class="voice-mic" data-voice-mic aria-pressed="false"
                    data-start="{{ __('Enregistrer') }}" data-stop="{{ __('Arrêter') }}" @disabled($preview ?? false)>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg>
                <span data-voice-label>{{ __('Enregistrer') }}</span>
            </button>
            <p class="voice-timer" aria-live="polite"><span data-voice-time>0:00</span> / 1:00</p>

            <div class="voice-preview is-hidden" data-voice-preview>
                <audio controls data-voice-audio></audio>
                <button type="submit" class="btn-primary" data-sending="{{ __('Envoi en cours…') }}">{{ __('Envoyer mon vocal') }}</button>
                <button type="button" class="btn-link" data-voice-restart>{{ __('Recommencer') }}</button>
            </div>
        </div>

        {{-- Téléphone ou navigateur qui ne sait pas enregistrer (ou JavaScript coupé). --}}
        <p class="help" data-voice-unsupported>{{ __('Votre navigateur ne permet pas d\'enregistrer un vocal. Ouvrez cette invitation dans Chrome ou Safari pour leur laisser votre voix.') }}</p>

        <p class="errors {{ $errors->has('audio') ? '' : 'is-hidden' }}" role="alert" data-voice-error>{{ $errors->first('audio') }}</p>
    </form>
</section>
