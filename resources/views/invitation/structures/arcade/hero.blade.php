{{--
    Gabarit « arcade » : l'annonce sous un arc brisé, comme un mihrab.
    L'arc se trace, une étoile à huit branches éclot à son sommet et une
    frise de carreaux court à sa base. Composition parfaitement symétrique.
--}}
<header class="hero hero--arcade" data-reveal="hero">
    <div class="arc-frame">
        <svg class="arc-shape" viewBox="0 0 300 470" fill="none" stroke="currentColor" preserveAspectRatio="none" aria-hidden="true">
            <path class="draw" pathLength="1" stroke-width="1.6" d="M10 466V196Q10 92 150 14Q290 92 290 196V466"/>
            <path class="draw draw--late" pathLength="1" stroke-width=".8" d="M24 466V200Q24 104 150 32Q276 104 276 200V466"/>
        </svg>
        <svg class="arc-star" viewBox="0 0 40 40" aria-hidden="true">
            <g fill="currentColor"><rect x="10" y="10" width="20" height="20"/><rect x="10" y="10" width="20" height="20" transform="rotate(45 20 20)"/></g>
            <circle cx="20" cy="20" r="5" fill="var(--bg)"/>
        </svg>

        <div class="arc-content hero-lines">
            @if ($wedding->local_greeting)
                <p class="arc-blessing">{{ $wedding->local_greeting }}</p>
            @endif
            @if ($isOver)
                <p class="eyebrow">{{ __('Merci d\'avoir été là') }}</p>
                <p class="intro">{{ __('Les jeunes mariés') }}</p>
            @elseif ($wedding->families_line)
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
            @if ($wedding->city)
                <p class="place">{{ $wedding->city }}</p>
            @endif
        </div>
        <span class="arc-tiles" aria-hidden="true"></span>
    </div>

    <a class="scroll-cue" href="#{{ $isOver ? 'merci' : 'bienvenue' }}" aria-label="{{ __('Découvrir l\'invitation') }}">
        <span>{{ __('Découvrir') }}</span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </a>
</header>
