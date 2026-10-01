{{--
    Thème JARDIN FLORAL : rose poudré, vert sauge et blanc, ambiance douce
    et romantique. Ce fichier ne contient que des variables : la mise en
    page et les animations viennent du gabarit commun.
--}}
:root {
    /* Fonds */
    --bg: #FBF3F1;
    --bg-2: #F3E3E0;
    --on-bg: #3E3236;
    --muted-on-bg: rgba(62, 50, 54, .64);

    /* Papier des cartes */
    --paper: #FFFFFF;
    --paper-2: #FBEFEF;
    --ink: #3E3236;
    --ink-soft: #7A6A6E;
    --line: rgba(200, 138, 148, .3);

    /* Accents : rose poudré, sauge, touche de miel. */
    --accent: #C88A94;
    --accent-light: #E9B9C0;
    --accent-dark: #A0606C;
    --accent-2: #6F8F72;
    --accent-3: #D9A86C;
    --title: #A0606C;
    --accent-rgb: 200, 138, 148;

    /* Surfaces translucides (livre d'or, bouton musique). */
    --glass: rgba(200, 138, 148, .08);
    --glass-strong: rgba(255, 255, 255, .92);

    /* Cartes de contribution : or rose. */
    --card-gradient: linear-gradient(135deg, #B9747F 0%, #E7B3BA 38%, #FBE3E6 52%, #D69CA5 70%, #A9636F 100%);
    --card-ink: #4A2A31;

    /* Prénoms en or rose, avec reflet. */
    --gold-foil: linear-gradient(100deg, #8E4F5B 0%, #C88A94 22%, #B06F7B 40%, #F6D3D8 50%, #B06F7B 60%, #C88A94 78%, #8E4F5B 100%);

    /* Typographies : calligraphie romantique, Playfair, Lora. */
    --font-script: 'Parisienne', cursive;
    --font-title: 'Playfair Display', Georgia, serif;
    --font-body: 'Lora', Georgia, serif;

    /* Bande : guirlande de petites fleurs et feuilles. */
    --band: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='36' height='14'%3E%3Cpath d='M0 7c6-4 12 4 18 0s12 4 18 0' fill='none' stroke='%236F8F72' stroke-width='.9'/%3E%3Cpath d='M9 6c1-3 4-3 4-3s-1 3-4 3zM27 8c-1 3-4 3-4 3s1-3 4-3z' fill='%236F8F72'/%3E%3Cg fill='%23C88A94'%3E%3Ccircle cx='18' cy='4.6' r='1.6'/%3E%3Ccircle cx='20.3' cy='6.3' r='1.6'/%3E%3Ccircle cx='19.4' cy='9' r='1.6'/%3E%3Ccircle cx='16.6' cy='9' r='1.6'/%3E%3Ccircle cx='15.7' cy='6.3' r='1.6'/%3E%3C/g%3E%3Ccircle cx='18' cy='7' r='1.1' fill='%23D9A86C'/%3E%3C/svg%3E") repeat-x center / auto 100%;

    /* Motif de fond : semis de petits pétales. */
    --pattern: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='72' height='72'%3E%3Cg fill='%23C88A94' fill-opacity='.10'%3E%3Cellipse cx='14' cy='18' rx='3' ry='1.6' transform='rotate(30 14 18)'/%3E%3Cellipse cx='52' cy='46' rx='3' ry='1.6' transform='rotate(-25 52 46)'/%3E%3C/g%3E%3Ccircle cx='40' cy='12' r='1.4' fill='%236F8F72' fill-opacity='.14'/%3E%3C/svg%3E");

    /* Enveloppe : papier blanc, intérieur sauge. */
    --env: #FFFFFF;
    --env-dark: #F3DCDF;
    --env-inside: #8FA58A;

    /* Sceau de cire rose */
    --seal: radial-gradient(circle at 35% 30%, #F8D3D8 0%, #C88A94 42%, #8E4F5B 100%);
    --seal-ink: #FFFFFF;

    /* Bokeh rosé et pétales */
    --dust: 214, 150, 162;
    --petals: #E9B9C0, #C88A94, #FFFFFF, #B9CBB4, #F4D6A8;
}
