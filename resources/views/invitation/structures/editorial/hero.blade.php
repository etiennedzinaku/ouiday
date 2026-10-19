{{--
    Gabarit « éditorial » : l'annonce comme une couverture de magazine.
    Bandeau en haut, date en très grands chiffres, prénoms alignés à
    gauche, filet fin et lieu en pied de page. Avec le thème Portrait, la
    photo du couple occupe tout le fond.
--}}
<header class="hero hero--editorial" data-reveal="hero">
    <div class="ed-hero hero-lines">
        <p class="ed-masthead">
            <span>{{ $isOver ? __('Merci d\'avoir été là') : __('Invitation') }}</span>
            <span>{{ $initials }}</span>
        </p>

        <p class="ed-big-date" aria-hidden="true"><span>{{ $date->format('d') }}</span><span class="ed-sep">.</span><span>{{ $date->format('m') }}</span></p>

        @if ($wedding->families_line && ! $isOver)
            <p class="families">{{ __('Les familles') }} {{ $wedding->families_line }}</p>
        @endif

        <h1 class="ed-names">
            <span class="name">{{ $wedding->groom_name }}</span>
            <span class="amp">&amp;</span>
            <span class="name">{{ $wedding->bride_name }}</span>
        </h1>

        <p class="intro">
            @if ($isOver)
                {{ __('Les jeunes mariés') }}
            @elseif ($wedding->families_line)
                {{ __('ont l\'honneur et la joie de vous convier au mariage de leurs enfants') }}
            @else
                {{ __('ont la joie de vous convier à leur mariage') }}
            @endif
        </p>

        <p class="ed-footline">
            <span>{{ $dateLong }}</span>
            @if ($hijriDate)<span>{{ $hijriDate }}</span>@endif
            @if ($wedding->city)
                <span>{{ $wedding->city }}</span>
            @endif
        </p>
    </div>

    <a class="scroll-cue" href="#{{ $isOver ? 'merci' : 'bienvenue' }}" aria-label="{{ __('Découvrir l\'invitation') }}">
        <span>{{ __('Découvrir') }}</span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><path d="M12 4v16m-6-6 6 6 6-6"/></svg>
    </a>
</header>
