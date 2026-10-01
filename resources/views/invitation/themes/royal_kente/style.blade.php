{{--
    Thème ROYAL KENTE : émeraude profond, ivoire, or et terre.
    Ce fichier ne contient que des variables : la mise en page et les
    animations viennent du gabarit commun (invitation/partials/style).
--}}
:root {
    /* Fonds */
    --bg: #0B2E24;
    --bg-2: #061B15;
    --on-bg: #F6EBD4;
    --muted-on-bg: rgba(246, 235, 212, .7);

    /* Papier des cartes */
    --paper: #F8EFDC;
    --paper-2: #EFE1C3;
    --ink: #1F1A12;
    --ink-soft: #5A4B35;
    --line: rgba(160, 120, 40, .35);

    /* Accents */
    --accent: #D9AE45;
    --accent-light: #F0D27E;
    --accent-dark: #9C7420;
    --accent-2: #1E6B47;
    --accent-3: #B5532A;

    /* Couleur des grands titres sur le fond, et accent en RGB (transparences). */
    --title: #F0D27E;
    --accent-rgb: 217, 174, 69;

    /* Surfaces translucides (livre d'or, bouton musique). */
    --glass: rgba(0, 0, 0, .22);
    --glass-strong: rgba(6, 27, 21, .85);

    /* Cartes de contribution Mobile Money. */
    --card-gradient: linear-gradient(135deg, #8E6A1C 0%, #D9AE45 35%, #F6DC8E 50%, #C9972B 68%, #8E6A1C 100%);
    --card-ink: #2A1E06;

    /* Or « feuille » des grands titres, avec reflet animé. */
    --gold-foil: linear-gradient(100deg, #B88A2C 0%, #F6DC8E 22%, #D9AE45 40%, #FFF3C4 50%, #D9AE45 60%, #F6DC8E 78%, #B88A2C 100%);

    /* Typographies */
    --font-script: 'Great Vibes', cursive;
    --font-title: 'Cinzel', Georgia, serif;
    --font-body: 'Lora', Georgia, serif;

    /* Bande décorative : motif tissé inspiré des pagnes kente. */
    --band: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='48' height='16'%3E%3Crect width='16' height='16' fill='%23D9AE45'/%3E%3Crect x='3.5' y='3.5' width='9' height='9' fill='none' stroke='%231A1208' stroke-width='1.6'/%3E%3Crect x='6.5' y='6.5' width='3' height='3' fill='%23B5532A'/%3E%3Crect x='16' width='3' height='16' fill='%231A1208'/%3E%3Crect x='19' width='12' height='16' fill='%231E6B47'/%3E%3Cpath d='M19 3h4v5h4v5h4' stroke='%23F0D27E' stroke-width='1.6' fill='none'/%3E%3Crect x='31' width='3' height='16' fill='%231A1208'/%3E%3Crect x='34' width='14' height='16' fill='%23B5532A'/%3E%3Crect x='34' y='2' width='14' height='2' fill='%23F0D27E'/%3E%3Crect x='34' y='12' width='14' height='2' fill='%23F0D27E'/%3E%3Crect x='39' y='6' width='4' height='4' fill='%231A1208'/%3E%3C/svg%3E") repeat-x center / auto 100%;

    /* Motif de fond : losanges dorés très discrets. */
    --pattern: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='56' height='56'%3E%3Cg fill='none' stroke='%23D9AE45' stroke-opacity='.10'%3E%3Cpath d='M28 2 54 28 28 54 2 28Z'/%3E%3Cpath d='M28 16 40 28 28 40 16 28Z'/%3E%3C/g%3E%3Ccircle cx='28' cy='28' r='1.6' fill='%23D9AE45' fill-opacity='.18'/%3E%3C/svg%3E");

    /* Enveloppe */
    --env: #F3E4C3;
    --env-dark: #DCC593;
    --env-inside: #123D30;

    /* Sceau de cire doré */
    --seal: radial-gradient(circle at 35% 30%, #F6DC8E 0%, #D9AE45 38%, #9C7420 100%);
    --seal-ink: #3A2A08;

    /* Particules d'or qui flottent et pétales de célébration. */
    --dust: 240, 210, 126;
    --petals: #D9AE45, #F0D27E, #F8EFDC, #B5532A, #1E6B47;
}
