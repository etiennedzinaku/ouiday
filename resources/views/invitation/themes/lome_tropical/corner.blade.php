{{--
    Ornement d'angle Lomé Tropical : une palme de cocotier qui retombe dans
    le coin, et un soleil. Les traits (pathLength=1) se dessinent.
--}}
<svg class="corner {{ $class ?? '' }}" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    {{-- Tige de la palme. --}}
    <path class="draw" pathLength="1" stroke-width="1.6" d="M8 8c30 6 56 26 72 58"/>
    {{-- Folioles de chaque côté. --}}
    <path class="draw" pathLength="1" stroke-width="1.2" d="M22 11c2-6 7-9 12-9M34 16c3-6 8-8 14-7M46 23c4-5 9-6 15-4M57 32c5-4 10-4 15-1M66 43c5-3 10-2 14 2"/>
    <path class="draw" pathLength="1" stroke-width="1.2" d="M20 13c-4 5-5 10-3 15M31 19c-4 5-4 11-1 15M42 26c-3 5-2 11 1 15M52 35c-2 6 0 11 4 14M61 46c-1 5 1 10 5 12"/>
    <circle class="draw" pathLength="1" cx="26" cy="86" r="10" stroke-width="1.3"/>
    <circle class="pop" cx="26" cy="86" r="4" fill="currentColor"/>
    <circle class="pop" cx="94" cy="20" r="2" fill="currentColor"/>
</svg>
