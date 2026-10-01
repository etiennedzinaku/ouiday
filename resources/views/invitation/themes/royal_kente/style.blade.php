{{--
    Thème ROYAL KENTE : or, vert profond, terre.
    Ce fichier ne contient que des variables et des ornements : la mise en
    page vient du gabarit commun (invitation/partials/style).
--}}
:root {
    /* Fonds */
    --bg: #0B2E24;
    --bg-2: #072019;
    --on-bg: #F6EBD4;
    --muted-on-bg: rgba(246, 235, 212, .68);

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
}

/* Le titre principal (prénoms) en dégradé doré. */
.names {
    background: linear-gradient(180deg, #F6DC8E 0%, #D9AE45 55%, #B88A2C 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

/* Rabat de l'enveloppe bordé d'une bande kente. */
.env-flap::after {
    content: '';
    position: absolute;
    inset: 0 0 auto 0;
    height: 12px;
    border-radius: 6px 6px 0 0;
    background: var(--band);
    opacity: .9;
}
