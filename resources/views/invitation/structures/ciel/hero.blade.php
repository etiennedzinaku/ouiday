{{--
    Gabarit « ciel » : l'annonce dans un médaillon céleste. Un anneau
    d'étoiles tourne lentement autour des prénoms, une constellation se
    trace au-dessus, la lune veille.
--}}
<header class="hero hero--ciel" data-reveal="hero">
    <svg class="ciel-constellation" viewBox="0 0 320 120" fill="none" stroke="currentColor" aria-hidden="true">
        <path class="draw" pathLength="1" stroke-width=".7" d="M18 92L64 58l46 18 52-46 48 26 44-30 46 40"/>
        @foreach ([[18, 92], [64, 58], [110, 76], [162, 30], [210, 56], [254, 26], [300, 66]] as [$x, $y])
            <circle class="pop" cx="{{ $x }}" cy="{{ $y }}" r="{{ $loop->index % 3 ? 2 : 3 }}" fill="currentColor"/>
        @endforeach
    </svg>

    <div class="ciel-medallion">
        <svg class="ciel-ring" viewBox="0 0 400 400" fill="none" stroke="currentColor" aria-hidden="true">
            <circle class="draw" pathLength="1" cx="200" cy="200" r="194" stroke-width="1"/>
            <circle cx="200" cy="200" r="182" stroke-width="2.4" stroke-dasharray="1 13" stroke-linecap="round"/>
            <circle class="draw draw--late" pathLength="1" cx="200" cy="200" r="170" stroke-width=".6"/>
        </svg>

        <div class="ciel-content hero-lines">
            <svg class="ciel-crescent" viewBox="0 0 40 40" aria-hidden="true"><path fill="currentColor" d="M24 4a16 16 0 1 0 12 26A13 13 0 1 1 24 4z"/></svg>
            @if ($isOver)
                <p class="eyebrow">{{ __('Merci d\'avoir été là') }}</p>
            @elseif ($wedding->families_line)
                <p class="eyebrow">{{ __('Les familles') }}</p>
                <p class="families">{{ $wedding->families_line }}</p>
            @else
                <p class="eyebrow">{{ __('Ensemble avec leurs familles') }}</p>
            @endif

            <h1 class="names script">
                <span class="name">{{ $wedding->groom_name }}</span>
                <span class="amp">&amp;</span>
                <span class="name">{{ $wedding->bride_name }}</span>
            </h1>

            <p class="date">{{ $dateLong }}</p>
            @if ($hijriDate)<p class="hijri">{{ $hijriDate }}</p>@endif
            @if ($wedding->city)
                <p class="place">{{ $wedding->city }}</p>
            @endif
        </div>
    </div>

    <p class="ciel-intro">
        @if ($isOver)
            {{ __('Les jeunes mariés') }}
        @elseif ($wedding->families_line)
            {{ __('ont l\'honneur et la joie de vous convier au mariage de leurs enfants') }}
        @else
            {{ __('ont la joie de vous convier à leur mariage') }}
        @endif
    </p>

    <a class="scroll-cue" href="#{{ $isOver ? 'merci' : 'bienvenue' }}" aria-label="{{ __('Découvrir l\'invitation') }}">
        <span>{{ __('Découvrir') }}</span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </a>
</header>
