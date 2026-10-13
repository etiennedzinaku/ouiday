{{--
    Thème PORTRAIT : la plus belle photo du couple occupe tout l'écran
    d'accueil, voilée d'un dégradé sombre ; les prénoms s'écrivent en
    blanc par-dessus. Le reste de l'invitation : anthracite, ivoire et
    champagne, très sobre pour laisser parler la photo.
    La photo est fournie par la page (variable --hero-photo) ; sans photo,
    un dégradé chaleureux la remplace.
--}}
:root {
    --bg: #1A1816;
    --bg-2: #0E0D0C;
    --on-bg: #F7F2EA;
    --muted-on-bg: rgba(247, 242, 234, .74);

    --paper: #FBF8F3;
    --paper-2: #EFE8DD;
    --ink: #1C1A17;
    --ink-soft: #5E574E;
    --line: rgba(200, 164, 110, .34);

    --accent: #C8A46E;
    --accent-light: #E9D3AA;
    --accent-dark: #8E6D3C;
    --accent-2: #3A342D;
    --accent-3: #A6927A;
    --title: #F7F2EA;
    --accent-rgb: 200, 164, 110;

    --glass: rgba(255, 255, 255, .06);
    --glass-strong: rgba(14, 13, 12, .86);

    --card-gradient: linear-gradient(135deg, #9C7B48 0%, #D6B98A 35%, #F6E8CF 50%, #CDAE7D 68%, #9C7B48 100%);
    --card-ink: #241A0B;

    /* Prénoms : blanc nacré, reflet champagne. */
    --gold-foil: linear-gradient(100deg, #E9E2D6 0%, #FFFFFF 25%, #F3ECE0 42%, #E9D3AA 50%, #F3ECE0 58%, #FFFFFF 75%, #E9E2D6 100%);

    --font-script: 'Great Vibes', cursive;
    --font-title: 'Playfair Display', Georgia, serif;
    --font-body: 'Lora', Georgia, serif;

    /* Bande : un simple filet champagne. */
    --band: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='20' height='8'%3E%3Crect width='20' height='8' fill='%230E0D0C'/%3E%3Cpath d='M0 4h20' stroke='%23C8A46E' stroke-width='.8'/%3E%3Ccircle cx='10' cy='4' r='1.2' fill='%23E9D3AA'/%3E%3C/svg%3E") repeat-x center / auto 100%;

    /* Pas de motif : la photo et les textes suffisent. */
    --pattern: linear-gradient(transparent, transparent);

    --env: #F4EEE4;
    --env-dark: #DDD2C2;
    --env-inside: #2A2622;

    --seal: radial-gradient(circle at 35% 30%, #F6E8CF 0%, #C8A46E 45%, #7A5C30 100%);
    --seal-ink: #2A1F10;

    --dust: 233, 211, 170;
    --petals: #FFFFFF, #E9D3AA, #E8CFC3, #C8A46E, #F7F2EA;
}

/* L'accueil : la photo du couple en plein écran, voilée pour que le texte reste lisible. */
.hero {
    background:
        linear-gradient(180deg, rgba(14, 13, 12, .55) 0%, rgba(14, 13, 12, .2) 38%, rgba(14, 13, 12, .35) 62%, rgba(14, 13, 12, .92) 100%),
        var(--hero-photo, radial-gradient(ellipse at 50% 20%, #5A4A3A 0%, #2A2420 55%, #0E0D0C 100%)) center 30% / cover no-repeat;
}
.hero .arch-frame { opacity: .55; }
.hero .names .name, .hero .names .amp { filter: drop-shadow(0 2px 14px rgba(0, 0, 0, .45)); }
.hero .eyebrow, .hero .intro, .hero .date, .hero .place { text-shadow: 0 1px 10px rgba(0, 0, 0, .55); }
