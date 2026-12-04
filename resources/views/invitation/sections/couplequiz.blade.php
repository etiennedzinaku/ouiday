{{--
    Quiz « Connaissez-vous les mariés ? », en bas de l'invitation, avant le mariage.
    L'invité répond une seule fois et ne voit jamais les bonnes réponses ni son
    score : seul le couple découvre qui le connaît le mieux.
--}}
<section class="paper quiz couple-quiz" id="connaissez-vous" data-reveal="up">
    <div class="band"></div>
    <p class="eyebrow">{{ __('Le défi des invités') }}</p>
    <h2>{{ __('Qui connaît le mieux :couple ?', ['couple' => $couple]) }}</h2>
    @include($theme->view('divider'))

    @if ($quizPlayed)
        <p class="quiz-thanks"><span class="quiz-thanks-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12.4 2.7 2.6L16 9.5"/></svg></span>{{ __('Défi relevé !') }}</p>
        <p class="help">{{ __('Vos réponses sont gardées sous scellé. :couple découvriront votre score… et le verdict restera entre leurs mains.', ['couple' => $couple]) }}</p>
    @else
        <p>{{ __('Vous pensez tout savoir sur eux ? Prouvez-le ! :n questions, une seule chance. Vos réponses restent sous scellé : seuls les mariés découvriront qui les connaît vraiment… et qui va devoir réviser avant le grand jour.', ['n' => $quizQuestions->count()]) }}</p>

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

            <button type="submit" class="btn-primary" data-sending="{{ __('Envoi en cours…') }}" @disabled($preview ?? false)>{{ __('Je relève le défi') }}</button>
        </form>
    @endif
</section>
