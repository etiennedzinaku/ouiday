{{--
    Gabarit « papeterie » : l'annonce est une carte de faire-part posée sur
    le lin. Papier ivoire texturé, double filet d'or, bande de pagne au bord
    gauche découpée en vagues. Typographie de papetier : petites capitales
    espacées, prénoms calligraphiés, date entre deux filets.
--}}
<header class="hero hero--pap" data-reveal="hero">
    <div class="pap-card">
        <span class="pap-fabric-shadow" aria-hidden="true"><span class="pap-fabric"></span></span>

        <div class="pap-card-body hero-lines">
            @if ($isOver)
                <p class="pap-small">{{ __('Merci d\'avoir été là') }}</p>
                <p class="pap-intro">{{ __('Les jeunes mariés') }}</p>
            @elseif ($wedding->families_line)
                <p class="pap-small">{{ __('Les familles') }}</p>
                <p class="pap-families">{{ $wedding->families_line }}</p>
                <p class="pap-intro">{{ __('ont l\'honneur et la joie de vous convier au mariage de leurs enfants') }}</p>
            @else
                <p class="pap-small">{{ __('Ensemble avec leurs familles') }}</p>
                <p class="pap-intro">{{ __('ont la joie de vous convier à leur mariage') }}</p>
            @endif

            <h1 class="pap-names">
                <span class="name">{{ $wedding->groom_name }}</span>
                <span class="amp">&amp;</span>
                <span class="name">{{ $wedding->bride_name }}</span>
            </h1>

            <p class="pap-date" aria-label="{{ $dateLong }}">
                <span>{{ $date->translatedFormat('l') }}</span>
                <strong>{{ $date->format('j') }}</strong>
                <span>{{ $date->translatedFormat('F') }}</span>
            </p>
            <p class="pap-year">{{ $date->format('Y') }}</p>
            @if ($hijriDate)<p class="hijri">{{ $hijriDate }}</p>@endif
            @if ($wedding->city)
                <p class="pap-city">{{ $wedding->city }}</p>
            @endif
        </div>
    </div>

    <a class="scroll-cue" href="#{{ $isOver ? 'merci' : 'bienvenue' }}" aria-label="{{ __('Découvrir l\'invitation') }}">
        <span>{{ __('Découvrir') }}</span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </a>
</header>
