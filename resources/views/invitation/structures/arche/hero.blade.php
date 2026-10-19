{{-- Gabarit « arche » : l'annonce sous une arche dorée qui se trace, prénoms calligraphiés. --}}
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

        <div class="arch-content hero-lines">
            @if ($isOver)
                <p class="eyebrow">{{ __('Merci d\'avoir été là') }}</p>
                <p class="intro">{{ __('Les jeunes mariés') }}</p>
            @elseif ($wedding->families_line)
                {{-- Formule traditionnelle : ce sont les familles qui invitent. --}}
                <p class="eyebrow">{{ __('Les familles') }}</p>
                <p class="families">{{ $wedding->families_line }}</p>
                <p class="intro">{{ __('ont l\'honneur et la joie de vous convier au mariage de leurs enfants') }}</p>
            @else
                <p class="eyebrow">{{ __('Ensemble avec leurs familles') }}</p>
                <p class="intro">{{ __('ont la joie de vous convier à leur mariage') }}</p>
            @endif

            <h1 class="names script">
                <span class="name">{{ $wedding->groom_name }}</span>
                <span class="amp">&amp;</span>
                <span class="name">{{ $wedding->bride_name }}</span>
            </h1>

            @include($theme->view('divider'))
            <p class="date">{{ $dateLong }}</p>
            @if ($hijriDate)<p class="hijri">{{ $hijriDate }}</p>@endif
            @if ($wedding->city)<p class="place">{{ $wedding->city }}</p>@endif
        </div>
    </div>

    <a class="scroll-cue" href="#{{ $isOver ? 'merci' : 'bienvenue' }}" aria-label="{{ __('Découvrir l\'invitation') }}">
        <span>{{ __('Découvrir') }}</span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </a>
</header>
