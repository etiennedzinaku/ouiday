{{--
    Thème NUIT ROYALE : bleu nuit profond semé d'étoiles d'or, pour les
    mariages du soir. Capitales romaines, calligraphie fine.
    Ce fichier ne contient que des variables : la mise en page et les
    animations viennent du gabarit commun (invitation/partials/style).
--}}
:root {
    /* Fonds : ciel de minuit. */
    --bg: #0E1B33;
    --bg-2: #070F21;
    --on-bg: #F4EBD6;
    --muted-on-bg: rgba(244, 235, 214, .7);

    /* Papier des cartes : ivoire chaud. */
    --paper: #F8F1E2;
    --paper-2: #EDE1C6;
    --ink: #18202F;
    --ink-soft: #4F5566;
    --line: rgba(180, 150, 80, .38);

    /* Accents : or, champagne, bleu étoilé. */
    --accent: #D4B26A;
    --accent-light: #F1DA9C;
    --accent-dark: #9A7A35;
    --accent-2: #2B3F6B;
    --accent-3: #8A9BC4;
    --title: #F1DA9C;
    --accent-rgb: 212, 178, 106;

    --glass: rgba(255, 255, 255, .06);
    --glass-strong: rgba(7, 15, 33, .86);

    --card-gradient: linear-gradient(135deg, #8E6E2A 0%, #D4B26A 35%, #F7E3AC 50%, #C9A453 68%, #8E6E2A 100%);
    --card-ink: #1E1606;

    /* Or « feuille » des prénoms, reflet clair comme une étoile filante. */
    --gold-foil: linear-gradient(100deg, #B08A3E 0%, #F1DA9C 22%, #D4B26A 40%, #FFF6D8 50%, #D4B26A 60%, #F1DA9C 78%, #B08A3E 100%);

    --font-script: 'Pinyon Script', cursive;
    --font-title: 'Cinzel', Georgia, serif;
    --font-body: 'EB Garamond', Georgia, serif;

    /* Bande : nuit étoilée. */
    --band: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='28' height='14'%3E%3Crect width='28' height='14' fill='%23142546'/%3E%3Cpath d='M14 2.2l1.3 3.2 3.4.2-2.6 2.2.8 3.3L14 9.3l-2.9 1.8.8-3.3-2.6-2.2 3.4-.2z' fill='%23D4B26A'/%3E%3Ccircle cx='3' cy='4' r='.9' fill='%23F1DA9C'/%3E%3Ccircle cx='24' cy='10' r='.9' fill='%23F1DA9C'/%3E%3C/svg%3E") repeat-x center / auto 100%;

    /* Motif de fond : étoiles éparses et poussière d'or. */
    --pattern: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='140' height='140'%3E%3Cg fill='%23F1DA9C'%3E%3Cpath fill-opacity='.22' d='M30 20l1.2 3 3.1.2-2.4 2 .8 3-2.7-1.7-2.7 1.7.8-3-2.4-2 3.1-.2z'/%3E%3Cpath fill-opacity='.14' d='M104 88l.9 2.2 2.3.1-1.8 1.5.6 2.3-2-1.3-2 1.3.6-2.3-1.8-1.5 2.3-.1z'/%3E%3Ccircle cx='80' cy='30' r='1' fill-opacity='.3'/%3E%3Ccircle cx='18' cy='100' r='.8' fill-opacity='.25'/%3E%3Ccircle cx='120' cy='130' r='1.1' fill-opacity='.2'/%3E%3Ccircle cx='60' cy='70' r='.7' fill-opacity='.3'/%3E%3C/g%3E%3C/svg%3E");

    --env: #F3E6C6;
    --env-dark: #DCC78F;
    --env-inside: #142546;

    --seal: radial-gradient(circle at 35% 30%, #FFF0C2 0%, #D4B26A 40%, #8E6E2A 100%);
    --seal-ink: #2A1F05;

    --dust: 241, 218, 156;
    --petals: #D4B26A, #F1DA9C, #F8F1E2, #8A9BC4, #FFFFFF;
}
