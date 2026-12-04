{{-- Avant-goût du défi des invités : donne envie de descendre jusqu'au quiz, tant qu'on n'y a pas joué. --}}
@if (($quizQuestions ?? collect())->isNotEmpty() && ! ($quizPlayed ?? false))
    <a href="#connaissez-vous" class="quiz-teaser">
        <span class="quiz-teaser-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 8.4a4.3 4.3 0 0 1 7.5 2.4C19.5 16.4 12 21 12 21Z"/><path d="M10.6 11.6a1.5 1.5 0 1 1 2.1 1.4c-.5.2-.7.6-.7 1.1M12 16.3h.01"/></svg></span>
        <span>
            <strong>{{ $title }}</strong>
            <span>{{ __(':couple ont hâte de découvrir qui les connaît le mieux. Le défi vous attend tout en bas !', ['couple' => $couple]) }}</span>
        </span>
    </a>
@endif
