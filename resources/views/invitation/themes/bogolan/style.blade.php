{{--
    Thème BOGOLAN : la toile de boue malienne. Brun terre, ocre et blanc
    d'argile, motifs de zigzags, de points et de croix tracés à la main.
    Ce fichier ne contient que des variables : la mise en page et les
    animations viennent du gabarit commun (invitation/partials/style).
--}}
:root {
    /* Fonds : terre brune. */
    --bg: #3B2416;
    --bg-2: #24150C;
    --on-bg: #F3E6CF;
    --muted-on-bg: rgba(243, 230, 207, .72);

    /* Papier des cartes : toile écrue. */
    --paper: #F4E8D4;
    --paper-2: #E8D6B8;
    --ink: #2A1A0F;
    --ink-soft: #6B4F38;
    --line: rgba(122, 74, 38, .36);

    /* Accents : ocre, argile, noir de boue. */
    --accent: #D08A3E;
    --accent-light: #EDBE7C;
    --accent-dark: #9A5E22;
    --accent-2: #1F1209;
    --accent-3: #C4B79C;
    --title: #EDBE7C;
    --accent-rgb: 208, 138, 62;

    --glass: rgba(0, 0, 0, .2);
    --glass-strong: rgba(36, 21, 12, .88);

    --card-gradient: linear-gradient(135deg, #A9682A 0%, #D69A52 35%, #F2D1A0 50%, #CC8A45 68%, #9A5E22 100%);
    --card-ink: #2A1708;

    --gold-foil: linear-gradient(100deg, #C98436 0%, #EDBE7C 22%, #D08A3E 40%, #FBE4BF 50%, #D08A3E 60%, #EDBE7C 78%, #C98436 100%);

    --font-script: 'Allura', cursive;
    --font-title: 'Marcellus', Georgia, serif;
    --font-body: 'EB Garamond', Georgia, serif;

    /* Bande : zigzags et points d'argile sur fond de boue. */
    --band: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='14'%3E%3Crect width='24' height='14' fill='%231F1209'/%3E%3Cpath d='M0 10l3-6 3 6 3-6 3 6 3-6 3 6 3-6 3 6' fill='none' stroke='%23F3E6CF' stroke-width='1.3'/%3E%3Ccircle cx='3' cy='12' r='.9' fill='%23D08A3E'/%3E%3Ccircle cx='15' cy='12' r='.9' fill='%23D08A3E'/%3E%3C/svg%3E") repeat-x center / auto 100%;

    /* Motif de fond : croix et points tracés à la main. */
    --pattern: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='60' height='60'%3E%3Cg stroke='%23F3E6CF' stroke-opacity='.08' stroke-width='1.5' stroke-linecap='round'%3E%3Cpath d='M12 8v8M8 12h8M42 38v8M38 42h8'/%3E%3C/g%3E%3Cg fill='%23F3E6CF' fill-opacity='.08'%3E%3Ccircle cx='42' cy='12' r='1.6'/%3E%3Ccircle cx='12' cy='42' r='1.6'/%3E%3Ccircle cx='27' cy='27' r='1.1'/%3E%3C/g%3E%3C/svg%3E");

    --env: #EFDDBF;
    --env-dark: #D8BE93;
    --env-inside: #3B2416;

    --seal: radial-gradient(circle at 35% 30%, #F2C98B 0%, #D08A3E 45%, #7A4518 100%);
    --seal-ink: #2A1708;

    --dust: 237, 190, 124;
    --petals: #D08A3E, #F3E6CF, #9A5E22, #C4B79C, #EDBE7C;
}
