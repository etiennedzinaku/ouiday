{{--
    Ornement d'angle Portrait : un simple coin de cadre photo, très fin,
    pour ne pas gêner l'image. Les traits (pathLength=1) se dessinent.
--}}
<svg class="corner {{ $class ?? '' }}" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-linecap="round" aria-hidden="true">
    <path class="draw" pathLength="1" stroke-width="1.2" d="M10 64V10h54"/>
    <path class="draw" pathLength="1" stroke-width=".6" d="M18 44V18h26"/>
    <circle class="pop" cx="10" cy="10" r="2.4" fill="currentColor"/>
</svg>
