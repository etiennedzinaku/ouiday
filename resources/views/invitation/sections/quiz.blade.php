{{--
    Jeu des mariés : le téléphone de l'invité suit l'écran de la salle.
    Les états (attente, question, réponse, classement, fin) sont remplis par
    le script de la page, qui interroge le serveur toutes les 2 secondes.
--}}
<section class="paper quiz" id="jeu" data-reveal="up" data-quiz
         data-state-url="{{ route('invitation.quiz', $guest->token) }}"
         data-answer-url="{{ route('invitation.quiz.answer', $guest->token) }}" data-csrf="{{ csrf_token() }}"
         data-points="{{ __(':count points') }}" data-progress="{{ __('Question :n sur :total') }}">
    <div class="band"></div>
    <p class="eyebrow">{{ __('Pendant l\'attente') }}</p>
    <h2>{{ __('Le jeu des mariés') }}</h2>
    @include($theme->view('divider'))
    <p>{{ __('Regardez le grand écran : quand une question apparaît, touchez la bonne réponse ici. Plus vous êtes rapide, plus vous gagnez de points !') }}</p>

    <div class="quiz-live" aria-live="polite">
        {{-- Avant la première question. --}}
        <div class="quiz-state" data-quiz-state="accueil">
            <p class="quiz-wait">{{ __('La partie va bientôt commencer…') }}</p>
            <p class="help">{{ __('Gardez cette page ouverte.') }}</p>
        </div>

        {{-- Question en cours. --}}
        <div class="quiz-state is-hidden" data-quiz-state="question">
            <p class="quiz-progress" data-quiz-progress></p>
            <p class="quiz-question" data-quiz-question></p>
            <div class="quiz-timer" aria-hidden="true"><i data-quiz-timer></i></div>
            <div class="quiz-choices" data-quiz-choices></div>
            <p class="quiz-sent is-hidden" data-quiz-sent>{{ __('Réponse enregistrée ! Regardez l\'écran…') }}</p>
        </div>

        {{-- Bonne réponse révélée. --}}
        <div class="quiz-state is-hidden" data-quiz-state="reponse">
            <p class="quiz-verdict" data-quiz-verdict
               data-right="{{ __('Bravo, bonne réponse !') }}" data-wrong="{{ __('Raté…') }}" data-none="{{ __('Pas de réponse cette fois.') }}"></p>
            <p class="help">{{ __('La bonne réponse :') }} <strong data-quiz-correct></strong></p>
            <p class="quiz-score" data-quiz-score></p>
        </div>

        {{-- Classement entre deux questions. --}}
        <div class="quiz-state is-hidden" data-quiz-state="classement">
            <p class="quiz-score" data-quiz-score></p>
            <p class="quiz-rank" data-quiz-rank></p>
            <p class="help">{{ __('Le classement est sur le grand écran.') }}</p>
        </div>

        {{-- Fin de la partie. --}}
        <div class="quiz-state is-hidden" data-quiz-state="fin">
            <p class="quiz-wait">{{ __('Partie terminée, merci d\'avoir joué !') }}</p>
            <p class="quiz-score" data-quiz-score></p>
            <p class="quiz-rank" data-quiz-rank></p>
        </div>
    </div>

    <noscript><p class="help">{{ __('Activez JavaScript pour jouer.') }}</p></noscript>
</section>
