{{--
    Thème WAX ANKARA : la couture africaine. Papier ivoire texturé, encre
    indigo, filets d'or ; le pagne wax n'apparaît qu'en doublure d'enveloppe
    et en bande sur le côté de la carte, comme sur un faire-part de luxe.
    Gabarit : « papeterie » (invitation/structures/papeterie).
--}}
@php
    // Le pagne : rosace orange et pétales soleil sur fond indigo, éventails verts aux angles.
    $petals = collect(range(0, 9))->map(fn ($i) => "<ellipse cx='60' cy='31' rx='4.6' ry='8.5' transform='rotate(".($i * 36)." 60 60)'/>")->implode('');
    $corners = collect([[0, 0], [120, 0], [0, 120], [120, 120]]);
    $fabric = "<svg xmlns='http://www.w3.org/2000/svg' width='120' height='120' viewBox='0 0 120 120'>"
        ."<rect width='120' height='120' fill='#1C2C66'/>"
        ."<g fill='#1D7350'>".$corners->map(fn ($c) => "<circle cx='{$c[0]}' cy='{$c[1]}' r='23'/>")->implode('').'</g>'
        ."<g fill='none' stroke='#F2E4C6' stroke-width='1.1'>".$corners->map(fn ($c) => "<circle cx='{$c[0]}' cy='{$c[1]}' r='16'/>")->implode('').'</g>'
        ."<g fill='#E3A535'>".$corners->map(fn ($c) => "<circle cx='{$c[0]}' cy='{$c[1]}' r='7'/>")->implode('').'</g>'
        ."<circle cx='60' cy='60' r='33' fill='#C24F1F'/>"
        ."<g fill='#EDB13F'>{$petals}</g>"
        ."<circle cx='60' cy='60' r='16' fill='#F2E4C6'/><circle cx='60' cy='60' r='10.5' fill='#1C2C66'/><circle cx='60' cy='60' r='3.6' fill='#EDB13F'/>"
        ."<circle cx='60' cy='60' r='41' fill='none' stroke='#F2E4C6' stroke-width='1.3' stroke-dasharray='.1 4.6' stroke-linecap='round'/>"
        ."<g fill='#F2E4C6'><circle cx='60' cy='0' r='2.6'/><circle cx='60' cy='120' r='2.6'/><circle cx='0' cy='60' r='2.6'/><circle cx='120' cy='60' r='2.6'/></g>"
        .'</svg>';

    // Relief ton sur ton (gaufrage) : la même rosace, en simple trait.
    $embossPetals = collect(range(0, 7))->map(fn ($i) => "<path d='M70 46c5-7 5-14 0-20-5 6-5 13 0 20z' transform='rotate(".($i * 45)." 70 70)'/>")->implode('');
    $emboss = fn (string $color) => "<svg xmlns='http://www.w3.org/2000/svg' width='140' height='140'><g fill='none' stroke='{$color}' stroke-width='1'>"
        ."<circle cx='70' cy='70' r='22'/><circle cx='70' cy='70' r='8'/>{$embossPetals}"
        ."<circle cx='0' cy='0' r='18'/><circle cx='140' cy='0' r='18'/><circle cx='0' cy='140' r='18'/><circle cx='140' cy='140' r='18'/>"
        .'</g></svg>';
@endphp
:root {
    /* Fonds : lin chaud, papier ivoire. */
    --bg: #EFE8DB;
    --bg-2: #E6DCCB;
    --on-bg: #222846;
    --muted-on-bg: rgba(34, 40, 70, .66);

    --paper: #FBF8F1;
    --paper-2: #F3EDE1;
    --ink: #1E2547;
    --ink-soft: #5A5C6E;
    --line: rgba(176, 136, 62, .38);

    /* Or et indigo ; le pagne apporte l'orange et le vert. */
    --accent: #B0883E;
    --accent-light: #E2C98D;
    --accent-dark: #8A6626;
    --accent-2: #1C2C66;
    --accent-3: #C24F1F;
    --title: #1E2547;
    --accent-rgb: 176, 136, 62;

    --glass: rgba(30, 37, 71, .06);
    --glass-strong: rgba(251, 248, 241, .94);

    --card-gradient: linear-gradient(135deg, #A47A33 0%, #D9BC7A 38%, #F3E3B8 50%, #D2B26E 64%, #9C722C 100%);
    --card-ink: #2A1F0B;

    /* Prénoms : encre indigo, sans reflet. */
    --gold-foil: linear-gradient(#1E2547, #1E2547);

    --font-script: 'Pinyon Script', cursive;
    --font-title: 'Cormorant Garamond', Georgia, serif;
    --font-body: 'EB Garamond', Georgia, serif;

    --fabric: url("data:image/svg+xml,{{ rawurlencode($fabric) }}");
    --emboss-dark: url("data:image/svg+xml,{{ rawurlencode($emboss('rgba(120,90,40,.13)')) }}");
    --emboss-light: url("data:image/svg+xml,{{ rawurlencode($emboss('rgba(255,255,255,.85)')) }}");

    --band: var(--fabric) repeat-x center / auto 100%;
    --pattern: linear-gradient(transparent, transparent);

    --env: #FBF8F1;
    --env-dark: #EDE5D6;
    --env-inside: #1C2C66;

    /* Cachet de cire doré. */
    --seal: radial-gradient(circle at 34% 28%, #FBEBC0 0%, #DDBB6E 30%, #B48A3C 62%, #7E5A1E 100%);
    --seal-ink: #6E4E17;

    --dust: 226, 201, 141;
    --petals: #E2C98D, #FBF8F1, #C24F1F, #EDB13F, #1C2C66;
}
