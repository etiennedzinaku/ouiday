{{--
    Ornement d'angle Adinkra : Osram ne Nsoromma (la lune et l'étoile),
    symbole de l'amour fidèle, entre deux filets. Les traits se dessinent.
--}}
<svg class="corner {{ $class ?? '' }}" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-linecap="round" aria-hidden="true">
    <path class="draw" pathLength="1" stroke-width="1.2" d="M6 116V6h110"/>
    <path class="draw" pathLength="1" stroke-width=".8" d="M14 116V14h102"/>
    {{-- La lune : un croissant ouvert vers l'étoile. --}}
    <path class="draw" pathLength="1" stroke-width="1.8" d="M30 64a24 24 0 0 0 36-30"/>
    <path class="draw" pathLength="1" stroke-width="1.2" d="M34 58a18 18 0 0 0 26-22"/>
    {{-- L'étoile au creux de la lune. --}}
    <path class="pop" fill="currentColor" d="M44 34l2.2 5.4 5.8.4-4.5 3.7 1.4 5.6L44 46l-4.9 3.1 1.4-5.6-4.5-3.7 5.8-.4z"/>
    <circle class="pop" cx="100" cy="20" r="2" fill="currentColor"/>
    <circle class="pop" cx="20" cy="100" r="2" fill="currentColor"/>
</svg>
