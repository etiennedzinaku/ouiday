{{--
    Ornement d'angle Baraka : arc outrepassé (arc de mosquée) et étoile à
    huit branches. Les traits (pathLength=1) se dessinent à l'apparition.
--}}
<svg class="corner {{ $class ?? '' }}" viewBox="0 0 120 120" fill="none" stroke="currentColor" aria-hidden="true">
    <path class="draw" pathLength="1" stroke-width="1" d="M6 116V6h110"/>
    <path class="draw" pathLength="1" stroke-width="1.3" d="M16 116V58c0-24 16-40 34-44 18 4 34 20 34 44"/>
    <path class="draw" pathLength="1" stroke-width=".8" d="M24 116V60c0-19 12-32 26-36 14 4 26 17 26 36"/>
    <g class="pop" stroke-width="1.2">
        <rect x="42" y="50" width="16" height="16"/>
        <rect x="42" y="50" width="16" height="16" transform="rotate(45 50 58)"/>
    </g>
    <circle class="pop" cx="50" cy="58" r="2.4" fill="currentColor"/>
    <circle class="pop" cx="100" cy="16" r="2.2" fill="currentColor"/>
    <circle class="pop" cx="108" cy="28" r="1.4" fill="currentColor"/>
</svg>
