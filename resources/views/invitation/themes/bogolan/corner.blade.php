{{--
    Ornement d'angle Bogolan : zigzags, rangées de points et croix, comme
    les motifs peints à la boue. Les traits (pathLength=1) se dessinent.
--}}
<svg class="corner {{ $class ?? '' }}" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path class="draw" pathLength="1" stroke-width="1.4" d="M6 116V6h110"/>
    <path class="draw" pathLength="1" stroke-width="1.6" d="M16 104l6-10 6 10 6-10 6 10M16 16l10 6-10 6 10 6-10 6"/>
    <path class="draw" pathLength="1" stroke-width="1.6" d="M40 16l10 6 10-6 10 6 10-6 10 6"/>
    <path class="draw" pathLength="1" stroke-width="1.4" d="M38 38h16v16H38z"/>
    <path class="pop" stroke-width="1.8" d="M46 42v8M42 46h8"/>
    <circle class="pop" cx="104" cy="16" r="2" fill="currentColor"/>
    <circle class="pop" cx="16" cy="70" r="2" fill="currentColor"/>
    <circle class="pop" cx="16" cy="80" r="1.4" fill="currentColor"/>
    <circle class="pop" cx="70" cy="34" r="1.4" fill="currentColor"/>
</svg>
