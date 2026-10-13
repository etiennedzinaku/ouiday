{{--
    Gabarit « papeterie » : l'enveloppe occupe tout l'écran. Quatre rabats
    de papier ivoire gaufré se rejoignent sous un cachet de cire doré ;
    au toucher, le cachet se détache, les rabats s'ouvrent et dévoilent la
    doublure (le pagne du thème).
--}}
@php
    // Cire coulée : un cercle au bord irrégulier, lissé par des courbes.
    $radii = [54, 51, 55, 52, 56, 50, 54, 53, 51, 56, 52, 55, 50, 54, 52, 56, 51, 53];
    $points = collect($radii)->map(fn ($r, $i) => [60 + $r * cos(2 * M_PI * $i / 18), 60 + $r * sin(2 * M_PI * $i / 18)]);
    $mid = fn ($a, $b) => [($a[0] + $b[0]) / 2, ($a[1] + $b[1]) / 2];
    $first = $mid($points->last(), $points->first());
    $sealPath = sprintf('M%.1f %.1f', ...$first);
    foreach ($points as $i => $point) {
        $sealPath .= sprintf(' Q%.1f %.1f %.1f %.1f', $point[0], $point[1], ...$mid($point, $points[($i + 1) % 18]));
    }
    $sealPath .= 'Z';
@endphp
<div class="envelope-screen open-pap" data-envelope-screen>
    <span class="pap-liner" aria-hidden="true"></span>

    <span class="pap-flap-shadow pap-flap-shadow--left" aria-hidden="true"><span class="pap-flap pap-flap--left"></span></span>
    <span class="pap-flap-shadow pap-flap-shadow--right" aria-hidden="true"><span class="pap-flap pap-flap--right"></span></span>
    <span class="pap-flap-shadow pap-flap-shadow--bottom" aria-hidden="true"><span class="pap-flap pap-flap--bottom"></span></span>
    <span class="pap-flap-shadow pap-flap-shadow--top" aria-hidden="true">
        <span class="pap-flap pap-flap--top"></span>
    </span>

    <div class="pap-address">
        <p class="pap-greeting">{{ $greeting }}</p>
        <p class="pap-for">{{ $isOver ? __('Un mot des mariés vous attend') : __('Une invitation vous attend') }}</p>
        <p class="pap-guest">{{ $guest->display_name }}</p>
    </div>

    <button type="button" class="pap-seal" data-envelope aria-label="{{ __('Ouvrir l\'invitation') }}">
        <svg viewBox="0 0 120 120" aria-hidden="true">
            <defs>
                <radialGradient id="pap-wax" cx="38%" cy="32%" r="75%">
                    <stop offset="0" stop-color="#FCEFC8"/>
                    <stop offset=".28" stop-color="#E2C17A"/>
                    <stop offset=".62" stop-color="#B78D3F"/>
                    <stop offset="1" stop-color="#7A561C"/>
                </radialGradient>
                <radialGradient id="pap-wax-in" cx="62%" cy="68%" r="70%">
                    <stop offset="0" stop-color="#F3DDA3"/>
                    <stop offset=".55" stop-color="#C49A4C"/>
                    <stop offset="1" stop-color="#8F6A27"/>
                </radialGradient>
            </defs>
            {{-- Cire coulée : bord irrégulier. --}}
            <path fill="url(#pap-wax)" d="{{ $sealPath }}"/>
            {{-- Empreinte du cachet, en creux. --}}
            <circle cx="60" cy="60" r="38" fill="url(#pap-wax-in)"/>
            <circle cx="60" cy="60" r="38" fill="none" stroke="#6E4E17" stroke-opacity=".35" stroke-width="1.4"/>
            <circle cx="60" cy="60" r="33" fill="none" stroke="#FFF3D1" stroke-opacity=".55" stroke-width=".8" stroke-dasharray="1 3"/>
        </svg>
        <span class="pap-seal-initials">{{ $initials }}</span>
    </button>

    <p class="pap-hint">{{ __('Touchez le cachet pour ouvrir') }}</p>
</div>
