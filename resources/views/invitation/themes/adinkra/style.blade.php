{{--
    Thème ADINKRA : les symboles akan du Ghana et du Togo. Parchemin clair,
    noir, rouge brique et or ; ornements tirés des symboles de l'amour
    (Osram ne Nsoromma, la lune et l'étoile), de l'union (Nkonsonkonson,
    les maillons) et du cœur (Akoma).
    Ce fichier ne contient que des variables : la mise en page et les
    animations viennent du gabarit commun (invitation/partials/style).
--}}
:root {
    --bg: #F4ECDC;
    --bg-2: #E9DDC3;
    --on-bg: #1E1A15;
    --muted-on-bg: rgba(30, 26, 21, .66);

    --paper: #FFFBF2;
    --paper-2: #F3E9D4;
    --ink: #1E1A15;
    --ink-soft: #5C5144;
    --line: rgba(30, 26, 21, .2);

    /* Accents : rouge brique, or, noir. */
    --accent: #A3301C;
    --accent-light: #D8A642;
    --accent-dark: #7A2213;
    --accent-2: #1E1A15;
    --accent-3: #D8A642;
    --title: #7A2213;
    --accent-rgb: 163, 48, 28;

    --glass: rgba(30, 26, 21, .05);
    --glass-strong: rgba(255, 251, 242, .93);

    --card-gradient: linear-gradient(135deg, #A57A24 0%, #D8A642 35%, #F6DFA6 50%, #CF9B3A 68%, #A57A24 100%);
    --card-ink: #1E1A15;

    /* Prénoms : noir profond, éclat d'or. */
    --gold-foil: linear-gradient(100deg, #1E1A15 0%, #3D3226 22%, #1E1A15 40%, #D8A642 50%, #1E1A15 60%, #3D3226 78%, #1E1A15 100%);

    --font-script: 'Great Vibes', cursive;
    --font-title: 'Cinzel', Georgia, serif;
    --font-body: 'Lora', Georgia, serif;

    /* Bande : Nkonsonkonson, les maillons de l'union, en or sur noir. */
    --band: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='14'%3E%3Crect width='24' height='14' fill='%231E1A15'/%3E%3Cg fill='none' stroke='%23D8A642' stroke-width='1.3'%3E%3Cellipse cx='6' cy='7' rx='5' ry='3.5'/%3E%3Cellipse cx='18' cy='7' rx='5' ry='3.5'/%3E%3C/g%3E%3Cpath d='M0 13h24' stroke='%23A3301C' stroke-width='1.2'/%3E%3C/svg%3E") repeat-x center / auto 100%;

    /* Motif de fond : Adinkrahene, cercles concentriques de la royauté. */
    --pattern: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='76' height='76'%3E%3Cg fill='none' stroke='%231E1A15' stroke-opacity='.06' stroke-width='1.6'%3E%3Ccircle cx='38' cy='38' r='22'/%3E%3Ccircle cx='38' cy='38' r='14'/%3E%3Ccircle cx='38' cy='38' r='6'/%3E%3C/g%3E%3C/svg%3E");

    --env: #FFFBF2;
    --env-dark: #E9DCC2;
    --env-inside: #1E1A15;

    --seal: radial-gradient(circle at 35% 30%, #E07A5F 0%, #A3301C 45%, #5A170B 100%);
    --seal-ink: #FFE9C2;

    --dust: 216, 166, 66;
    --petals: #A3301C, #D8A642, #1E1A15, #FFFBF2, #F3E9D4;
}
