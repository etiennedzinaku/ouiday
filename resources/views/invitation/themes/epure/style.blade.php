{{--
    Thème ÉPURE : le minimalisme moderne. Blanc pur, encre noire, filets
    très fins ; les prénoms en italique Garamond plutôt qu'en calligraphie.
    Ce fichier contient les variables du thème et deux retouches de
    typographie ; la mise en page vient du gabarit commun.
--}}
:root {
    --bg: #FFFFFF;
    --bg-2: #F4F4F2;
    --on-bg: #1A1A1A;
    --muted-on-bg: rgba(26, 26, 26, .6);

    --paper: #FFFFFF;
    --paper-2: #F6F6F4;
    --ink: #1A1A1A;
    --ink-soft: #6B6B6B;
    --line: rgba(26, 26, 26, .14);

    --accent: #1A1A1A;
    --accent-light: #9A9A9A;
    --accent-dark: #1A1A1A;
    --accent-2: #4A4A4A;
    --accent-3: #C9C9C9;
    --title: #1A1A1A;
    --accent-rgb: 26, 26, 26;

    --glass: rgba(0, 0, 0, .035);
    --glass-strong: rgba(255, 255, 255, .94);

    /* Cartes de contribution : argent satiné. */
    --card-gradient: linear-gradient(135deg, #B5B5B3 0%, #E3E3E1 35%, #FFFFFF 50%, #DADAD8 68%, #A8A8A6 100%);
    --card-ink: #1A1A1A;

    /* Prénoms : encre noire, à peine un reflet gris. */
    --gold-foil: linear-gradient(100deg, #1A1A1A 0%, #1A1A1A 44%, #6B6B6B 50%, #1A1A1A 56%, #1A1A1A 100%);

    --font-script: 'Cormorant Garamond', Georgia, serif;
    --font-title: 'Italiana', Georgia, serif;
    --font-body: 'EB Garamond', Georgia, serif;

    /* Bande : un filet d'encre. */
    --band: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Crect width='10' height='6' fill='%23FFFFFF'/%3E%3Cpath d='M0 3h10' stroke='%231A1A1A' stroke-width='.7'/%3E%3C/svg%3E") repeat-x center / auto 100%;

    --pattern: linear-gradient(transparent, transparent);

    --env: #FFFFFF;
    --env-dark: #EDEDEB;
    --env-inside: #1A1A1A;

    --seal: radial-gradient(circle at 35% 30%, #6B6B6B 0%, #2A2A2A 50%, #000000 100%);
    --seal-ink: #FFFFFF;

    --dust: 170, 170, 170;
    --petals: #FFFFFF, #E8E8E6, #C9C9C9, #1A1A1A;
}

/* Les prénoms en italique fin plutôt qu'en lettres calligraphiées. */
{{-- Sélecteurs renforcés : ce fichier passe avant le gabarit commun. --}}
body .script { font-style: italic; font-weight: 500; letter-spacing: -.01em; }
body .names .amp { font-style: normal; }
