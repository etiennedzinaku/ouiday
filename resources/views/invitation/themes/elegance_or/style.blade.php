{{--
    Thème ÉLÉGANCE OR : ivoire, blanc cassé et or champagne, esprit Art déco.
    Ce fichier ne contient que des variables : la mise en page et les
    animations viennent du gabarit commun (invitation/partials/style).
--}}
:root {
    /* Fonds */
    --bg: #FBF8F2;
    --bg-2: #F1E9DA;
    --on-bg: #2B2620;
    --muted-on-bg: rgba(43, 38, 32, .64);

    /* Papier des cartes */
    --paper: #FFFFFF;
    --paper-2: #F7F1E6;
    --ink: #2B2620;
    --ink-soft: #6B6152;
    --line: rgba(176, 141, 74, .3);

    /* Accents */
    --accent: #B08D4A;
    --accent-light: #D9BE86;
    --accent-dark: #8A6B30;
    --accent-2: #2B2620;
    --accent-3: #C9A86A;
    --title: #8A6B30;
    --accent-rgb: 176, 141, 74;

    /* Surfaces translucides (livre d'or, bouton musique). */
    --glass: rgba(176, 141, 74, .07);
    --glass-strong: rgba(255, 255, 255, .92);

    /* Cartes de contribution : or champagne. */
    --card-gradient: linear-gradient(135deg, #A9874A 0%, #D9C08C 35%, #F6EBD0 50%, #CDB079 68%, #9A7A40 100%);
    --card-ink: #3A2E14;

    /* Or « feuille » des prénoms, plus profond pour rester lisible sur l'ivoire. */
    --gold-foil: linear-gradient(100deg, #6E5422 0%, #9C7A38 22%, #876629 40%, #C4A35F 50%, #876629 60%, #9C7A38 78%, #6E5422 100%);

    /* Typographies : calligraphie fine, capitales raffinées, Garamond. */
    --font-script: 'Pinyon Script', cursive;
    --font-title: 'Cormorant Garamond', Georgia, serif;
    --font-body: 'EB Garamond', Georgia, serif;

    /* Bande : double filet doré ponctué de losanges. */
    --band: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='28' height='12'%3E%3Cpath d='M0 2.5h28M0 9.5h28' stroke='%23B08D4A' stroke-width='.9'/%3E%3Cpath d='M14 3.5l2.5 2.5-2.5 2.5-2.5-2.5z' fill='%23B08D4A'/%3E%3C/svg%3E") repeat-x center / auto 100%;

    /* Motif de fond : éventails Art déco presque invisibles. */
    --pattern: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='64' height='64'%3E%3Cg fill='none' stroke='%23B08D4A' stroke-opacity='.07'%3E%3Cpath d='M0 64a32 32 0 0 1 64 0M8 64a24 24 0 0 1 48 0M16 64a16 16 0 0 1 32 0'/%3E%3C/g%3E%3C/svg%3E");

    /* Enveloppe : papier blanc, intérieur champagne. */
    --env: #FFFFFF;
    --env-dark: #EFE6D4;
    --env-inside: #D9C7A0;

    /* Sceau de cire doré */
    --seal: radial-gradient(circle at 35% 30%, #F4E3B5 0%, #C9A86A 40%, #8A6B30 100%);
    --seal-ink: #3A2E14;

    /* Poussière d'or et pétales */
    --dust: 176, 141, 74;
    --petals: #B08D4A, #D9BE86, #FFFFFF, #F1E9DA, #C9A86A;
}
