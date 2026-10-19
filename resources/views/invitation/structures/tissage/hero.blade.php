{{--
    Gabarit « tissage » : l'annonce dans un cadre rectangulaire bordé de
    tissu, angles droits, prénoms en capitales gravées, initiales dans
    un médaillon en losange posé sur le cadre.
--}}
<header class="hero hero--tissage" data-reveal="hero">
    <div class="tis-frame">
        <span class="tis-medal" aria-hidden="true"><span>{{ $initials }}</span></span>
        @include($theme->view('corner'), ['class' => 'corner--tl'])
        @include($theme->view('corner'), ['class' => 'corner--tr'])
        @include($theme->view('corner'), ['class' => 'corner--bl'])
        @include($theme->view('corner'), ['class' => 'corner--br'])
        <div class="tis-inner hero-lines">

            @if ($isOver)
                <p class="eyebrow">{{ __('Merci d\'avoir été là') }}</p>
            @elseif ($wedding->families_line)
                <p class="eyebrow">{{ __('Les familles') }}</p>
                <p class="families">{{ $wedding->families_line }}</p>
            @else
                <p class="eyebrow">{{ __('Ensemble avec leurs familles') }}</p>
            @endif

            <h1 class="tis-names">
                <span class="name fit" style="--len: {{ mb_strlen($wedding->groom_name) }}">{{ $wedding->groom_name }}</span>
                <span class="amp script">&amp;</span>
                <span class="name fit" style="--len: {{ mb_strlen($wedding->bride_name) }}">{{ $wedding->bride_name }}</span>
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

            <p class="tis-date" aria-label="{{ $dateLong }}">
                <span>{{ $date->format('d') }}</span><i aria-hidden="true"></i><span>{{ $date->format('m') }}</span><i aria-hidden="true"></i><span>{{ $date->format('Y') }}</span>
            </p>
            <p class="date">{{ $dateLong }}</p>
            @if ($hijriDate)<p class="hijri">{{ $hijriDate }}</p>@endif
            @if ($wedding->city)
                <p class="place">{{ $wedding->city }}</p>
            @endif
        </div>
    </div>

    <a class="scroll-cue" href="#{{ $isOver ? 'merci' : 'bienvenue' }}" aria-label="{{ __('Découvrir l\'invitation') }}">
        <span>{{ __('Découvrir') }}</span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </a>
</header>
