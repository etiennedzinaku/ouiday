{{--
    Thème BARAKA : le mariage musulman. Ivoire, émeraude et or, étoiles à
    huit branches et arabesques. La police Amiri écrit aussi l'arabe : les
    mariés peuvent mettre une bénédiction (« بارك الله لكما ») en mot d'accueil.
    Ce fichier ne contient que des variables : la mise en page et les
    animations viennent du gabarit commun (invitation/partials/style).
--}}
:root {
    --bg: #FAF6EC;
    --bg-2: #F0E8D4;
    --on-bg: #12352A;
    --muted-on-bg: rgba(18, 53, 42, .68);

    --paper: #FFFDF8;
    --paper-2: #F4EEDF;
    --ink: #12352A;
    --ink-soft: #4F6A5E;
    --line: rgba(176, 141, 74, .4);

    /* Accents : or, émeraude. */
    --accent: #B08D4A;
    --accent-light: #D9BE7E;
    --accent-dark: #8A6B30;
    --accent-2: #0F5C45;
    --accent-3: #1C7A5C;
    --title: #0F5C45;
    --accent-rgb: 176, 141, 74;

    --glass: rgba(15, 92, 69, .06);
    --glass-strong: rgba(255, 253, 248, .93);

    --card-gradient: linear-gradient(135deg, #8A6B30 0%, #C9A75F 35%, #F3E2B4 50%, #BF9C55 68%, #8A6B30 100%);
    --card-ink: #1C1608;

    /* Prénoms : émeraude profond, éclat d'or. */
    --gold-foil: linear-gradient(100deg, #0B4A37 0%, #137255 22%, #0F5C45 40%, #D9BE7E 50%, #0F5C45 60%, #137255 78%, #0B4A37 100%);

    /* Amiri en secours : les lettres arabes du mot d'accueil s'affichent avec elle. */
    --font-script: 'Great Vibes', 'Amiri', cursive;
    --font-title: 'Amiri', Georgia, serif;
    --font-body: 'Amiri', Georgia, serif;

    /* Bande : étoiles à huit branches dorées sur émeraude. */
    --band: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='16'%3E%3Crect width='24' height='16' fill='%230F5C45'/%3E%3Cg fill='none' stroke='%23D9BE7E' stroke-width='1'%3E%3Crect x='7.5' y='3.5' width='9' height='9'/%3E%3Crect x='7.5' y='3.5' width='9' height='9' transform='rotate(45 12 8)'/%3E%3C/g%3E%3Ccircle cx='12' cy='8' r='1.3' fill='%23D9BE7E'/%3E%3C/svg%3E") repeat-x center / auto 100%;

    /* Motif de fond : réseau d'étoiles à huit branches, très discret. */
    --pattern: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='64' height='64'%3E%3Cg fill='none' stroke='%23B08D4A' stroke-opacity='.12' stroke-width='1'%3E%3Crect x='20' y='20' width='24' height='24'/%3E%3Crect x='20' y='20' width='24' height='24' transform='rotate(45 32 32)'/%3E%3Cpath d='M0 32h15M49 32h15M32 0v15M32 49v15'/%3E%3C/g%3E%3C/svg%3E");

    --env: #FFFDF8;
    --env-dark: #EDE3CB;
    --env-inside: #0F5C45;

    --seal: radial-gradient(circle at 35% 30%, #4FB08D 0%, #0F5C45 50%, #073626 100%);
    --seal-ink: #F5E3B0;

    --dust: 217, 190, 126;
    --petals: #D9BE7E, #0F5C45, #FFFDF8, #1C7A5C, #F4EEDF;
}
