{{--
    Ornement d'angle Nuit Royale : croissant de lune, étoiles et filets
    d'or. Les traits (pathLength=1) se dessinent à l'apparition.
--}}
<svg class="corner {{ $class ?? '' }}" viewBox="0 0 120 120" fill="none" stroke="currentColor" aria-hidden="true">
    <path class="draw" pathLength="1" stroke-width="1" d="M6 116V6h110"/>
    <path class="draw" pathLength="1" stroke-width=".7" d="M14 116V14h102"/>
    <path class="draw" pathLength="1" stroke-width="1.4" d="M52 26a18 18 0 1 0 14 30 15 15 0 1 1-14-30z"/>
    <path class="pop" fill="currentColor" d="M88 30l1.6 4 4.2.3-3.2 2.7 1 4.1-3.6-2.3-3.6 2.3 1-4.1-3.2-2.7 4.2-.3z"/>
    <path class="pop" fill="currentColor" d="M28 86l1.2 3 3.1.2-2.4 2 .8 3-2.7-1.7-2.7 1.7.8-3-2.4-2 3.1-.2z"/>
    <circle class="pop" cx="104" cy="52" r="1.6" fill="currentColor"/>
    <circle class="pop" cx="48" cy="102" r="1.6" fill="currentColor"/>
    <circle class="pop" cx="74" cy="72" r="1.1" fill="currentColor"/>
</svg>
