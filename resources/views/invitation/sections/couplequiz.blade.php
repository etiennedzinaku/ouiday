{{--
    Quiz « Connaissez-vous les mariés ? », en bas de l'invitation, avant le mariage.
    L'invité répond une seule fois et ne voit jamais les bonnes réponses ni son
    score : seul le couple découvre qui le connaît le mieux.
--}}
<section class="paper quiz couple-quiz" id="connaissez-vous" data-reveal="up">
    <div class="band"></div>
    <p class="eyebrow">{{ __('Petit jeu') }}</p>
    <h2>{{ __('Connaissez-vous bien :couple ?', ['couple' => $couple]) }}</h2>
    @include($theme->view('divider'))

    @if ($quizPlayed)
        <p class="quiz-thanks">{{ __('Merci, vos réponses sont enregistrées !') }}</p>
        <p class="help">{{ __('Les bonnes réponses restent secrètes : :couple découvriront qui les connaît le mieux.', ['couple' => $couple]) }}</p>
    @else
        <p>{{ __('Quelques questions pour voir si vous les connaissez vraiment. Les réponses restent secrètes : seuls les mariés sauront qui a tout bon !') }}</p>

        <form method="POST" action="{{ route('invitation.couple-quiz', $guest->token) }}" class="couple-quiz-form"
              onsubmit="var b = this.querySelector('[type=submit]'); b.disabled = true; b.textContent = b.getAttribute('data-sending');">
            @csrf
            @foreach ($quizQuestions as $question)
                <fieldset class="couple-quiz-question">
                    <legend>
                        <span class="quiz-progress">{{ __('Question :n sur :total', ['n' => $loop->iteration, 'total' => $loop->count]) }}</span>
                        <span class="quiz-question">{{ $question->question }}</span>
                    </legend>
                    <div class="quiz-choices">
                        @foreach ($question->choices as $index => $choice)
                            <label class="quiz-choice quiz-choice--{{ $index }}">
                                <input type="radio" name="answers[{{ $question->id }}]" value="{{ $index }}" required @checked((string) old("answers.{$question->id}") === (string) $index)>
                                <span class="quiz-letter">{{ ['A', 'B', 'C', 'D'][$index] }}</span>
                                <span>{{ $choice }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach

            @if ($errors->has('answers.*'))
                <div class="errors" role="alert">{{ $errors->first('answers.*') }}</div>
            @endif

            <button type="submit" class="btn-primary" data-sending="{{ __('Envoi en cours…') }}" @disabled($preview ?? false)>{{ __('Envoyer mes réponses') }}</button>
        </form>
    @endif
</section>
