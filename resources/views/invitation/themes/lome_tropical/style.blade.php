{{--
    Thème LOMÉ TROPICAL : un mariage en bord de mer. Sable clair, bleu
    océan, corail et vert palmier ; vagues et palmes en ornements.
    Ce fichier ne contient que des variables : la mise en page et les
    animations viennent du gabarit commun (invitation/partials/style).
--}}
:root {
    --bg: #FCF6EC;
    --bg-2: #F3E5CC;
    --on-bg: #183A40;
    --muted-on-bg: rgba(24, 58, 64, .68);

    --paper: #FFFDF8;
    --paper-2: #F7EEDD;
    --ink: #183A40;
    --ink-soft: #4C6A6E;
    --line: rgba(31, 122, 140, .26);

    /* Accents : océan, corail, palmier. */
    --accent: #1F7A8C;
    --accent-light: #7FC8C9;
    --accent-dark: #145763;
    --accent-2: #F28C6B;
    --accent-3: #3E8E5A;
    --title: #145763;
    --accent-rgb: 31, 122, 140;

    --glass: rgba(31, 122, 140, .07);
    --glass-strong: rgba(255, 253, 248, .93);

    /* Cartes de contribution : nacre et lagon. */
    --card-gradient: linear-gradient(135deg, #6FBDC0 0%, #BFE6E2 35%, #FFFFFF 50%, #B5E0DB 68%, #5FB0B5 100%);
    --card-ink: #0F3A40;

    /* Prénoms : bleu océan, reflet corail. */
    --gold-foil: linear-gradient(100deg, #145763 0%, #1F7A8C 22%, #145763 40%, #F28C6B 50%, #145763 60%, #1F7A8C 78%, #145763 100%);

    --font-script: 'Sacramento', cursive;
    --font-title: 'Playfair Display', Georgia, serif;
    --font-body: 'Lora', Georgia, serif;

    /* Bande : vagues bleues et perles de corail sur le sable. */
    --band: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='12'%3E%3Crect width='24' height='12' fill='%23F3E5CC'/%3E%3Cpath d='M0 7c3-4 9-4 12 0s9 4 12 0' fill='none' stroke='%231F7A8C' stroke-width='1.5'/%3E%3Ccircle cx='12' cy='3' r='1.3' fill='%23F28C6B'/%3E%3C/svg%3E") repeat-x center / auto 100%;

    /* Motif de fond : vaguelettes et palmes, presque invisibles. */
    --pattern: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='100' height='100'%3E%3Cg fill='none' stroke='%231F7A8C' stroke-opacity='.08' stroke-width='1.3' stroke-linecap='round'%3E%3Cpath d='M10 80c5-5 12-5 17 0s12 5 17 0'/%3E%3Cpath d='M62 20c10 4 18 12 22 22M70 22c-2 6-1 11 3 14M76 28c-1 6 1 10 5 12M68 30c-6 0-10 3-11 7'/%3E%3C/g%3E%3C/svg%3E");

    --env: #FFFDF8;
    --env-dark: #F1E2C6;
    --env-inside: #1F7A8C;

    --seal: radial-gradient(circle at 35% 30%, #FFD2BF 0%, #F28C6B 45%, #B5523A 100%);
    --seal-ink: #FFF6EE;

    --dust: 127, 200, 201;
    --petals: #F28C6B, #1F7A8C, #F3E5CC, #FFFFFF, #3E8E5A;
}
