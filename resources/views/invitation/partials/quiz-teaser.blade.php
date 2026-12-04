{{-- Avant-goût du défi des invités : donne envie de descendre jusqu'au quiz, tant qu'on n'y a pas joué. --}}
@if (($quizQuestions ?? collect())->isNotEmpty() && ! ($quizPlayed ?? false))
    <a href="#connaissez-vous" class="quiz-teaser">
        <span class="quiz-teaser-icon" aria-hidden="true">🎯</span>
        <span>
            <strong>{{ $title }}</strong>
            <span>{{ __(':couple ont hâte de découvrir qui les connaît le mieux. Le défi vous attend tout en bas !', ['couple' => $couple]) }}</span>
        </span>
    </a>
@endif
