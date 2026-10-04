{{--
    Thème MOKA CHAMPAGNE : blanc nuage, moka et champagne, la palette
    des mariages de 2025-2026. Feuillages fins et perles, capitales
    éditoriales et calligraphie moderne.
    Ce fichier ne contient que des variables : la mise en page et les
    animations viennent du gabarit commun (invitation/partials/style).
--}}
:root {
    /* Fonds : blanc nuage légèrement chaud, ombré de moka. */
    --bg: #F7F2EB;
    --bg-2: #ECE2D7;
    --on-bg: #3B2A22;
    --muted-on-bg: rgba(59, 42, 34, .66);

    /* Papier des cartes */
    --paper: #FFFDF9;
    --paper-2: #F5EDE4;
    --ink: #3B2A22;
    --ink-soft: #7A6253;
    --line: rgba(164, 120, 100, .28);

    /* Accents : moka, champagne, expresso. */
    --accent: #A47864;
    --accent-light: #CFAE98;
    --accent-dark: #6F4E3D;
    --accent-2: #3B2A22;
    --accent-3: #C9A97C;
    --title: #6F4E3D;
    --accent-rgb: 164, 120, 100;

    /* Surfaces translucides (livre d'or, bouton musique). */
    --glass: rgba(164, 120, 100, .07);
    --glass-strong: rgba(255, 253, 249, .92);

    /* Cartes de contribution : moka satiné et reflet champagne. */
    --card-gradient: linear-gradient(135deg, #7A5644 0%, #B98F75 35%, #EFDCC8 50%, #C29C83 68%, #6F4E3D 100%);
    --card-ink: #2A1C15;

    /* Prénoms : moka profond traversé d'un reflet champagne. */
    --gold-foil: linear-gradient(100deg, #553A2C 0%, #8E6650 22%, #6F4E3D 40%, #D3B48A 50%, #6F4E3D 60%, #8E6650 78%, #553A2C 100%);

    /* Typographies : calligraphie moderne, capitales éditoriales, Garamond. */
    --font-script: 'Allura', cursive;
    --font-title: 'Italiana', 'Cormorant Garamond', Georgia, serif;
    --font-body: 'EB Garamond', Georgia, serif;

    /* Bande : filet champagne ponctué de perles. */
    --band: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='26' height='12'%3E%3Cpath d='M0 6h26' stroke='%23C9A97C' stroke-width='.8'/%3E%3Ccircle cx='13' cy='6' r='2.2' fill='%23FFFDF9' stroke='%23A47864' stroke-width='.8'/%3E%3C/svg%3E") repeat-x center / auto 100%;

    /* Motif de fond : brins de feuillage presque invisibles. */
    --pattern: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='90' height='90'%3E%3Cg fill='none' stroke='%23A47864' stroke-opacity='.075' stroke-width='1'%3E%3Cpath d='M20 70C30 52 44 40 62 32'/%3E%3Cpath d='M30 56c-6-6-6-12-2-16 4 6 4 11 2 16zM40 47c-2-8 1-13 6-15 1 7-1 12-6 15zM50 39c0-8 4-12 9-13-1 7-4 11-9 13zM34 52c7-2 12 0 14 5-7 1-11-1-14-5zM45 43c7-3 12-1 15 3-7 2-11 0-15-3z'/%3E%3C/g%3E%3C/svg%3E");

    /* Enveloppe : papier coton, intérieur moka clair. */
    --env: #FFFDF9;
    --env-dark: #EEE3D7;
    --env-inside: #CDAE98;

    /* Sceau de cire couleur moka, initiales ivoire. */
    --seal: radial-gradient(circle at 35% 30%, #F2DFCF 0%, #A47864 45%, #5A3D2F 100%);
    --seal-ink: #FFF8F0;

    /* Poussière champagne et pétales crème, moka, blush. */
    --dust: 201, 169, 124;
    --petals: #EFDCC8, #C9A97C, #A47864, #FFFFFF, #E9CBBB;
}
