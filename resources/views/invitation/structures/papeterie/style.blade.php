{{--
    Gabarit « papeterie » (Wax Ankara) : le faire-part de luxe, en version
    numérique. Matières avant tout : papier ivoire au grain visible, relief
    ton sur ton, cachet de cire doré, filets d'or, pagne en doublure et en
    bande latérale. Peu d'éléments, beaucoup d'air, mouvements lents.
    Le thème fournit --fabric (le tissu), --emboss-dark et --emboss-light
    (le relief) en plus des variables habituelles.
--}}
@php
    // Grain du papier : bruit très léger, une tuile de 220 px.
    $grain = "<svg xmlns='http://www.w3.org/2000/svg' width='220' height='220'><filter id='g'><feTurbulence type='fractalNoise' baseFrequency='.85' numOctaves='3' stitchTiles='stitch'/><feColorMatrix values='0 0 0 0 .32 0 0 0 0 .26 0 0 0 0 .16 0 0 0 .075 0'/></filter><rect width='100%' height='100%' filter='url(#g)'/></svg>";
    // Bord festonné de la bande de tissu, et passepoil d'or qui le suit.
    $wave = 'M0 0H44C51 6 51 18 44 24C37 30 37 42 44 48H0Z';
    $waveMask = "<svg xmlns='http://www.w3.org/2000/svg' width='52' height='48'><path d='{$wave}'/></svg>";
    $piping = "<svg xmlns='http://www.w3.org/2000/svg' width='52' height='48'><path d='M44 0C51 6 51 18 44 24C37 30 37 42 44 48' fill='none' stroke='#C9A55E' stroke-width='1.6'/></svg>";
@endphp
.s-papeterie {
    --grain: url("data:image/svg+xml,{{ rawurlencode($grain) }}");
    --soft-shadow: 0 1px 2px rgba(60, 40, 10, .08), 0 18px 40px -20px rgba(60, 40, 10, .35), 0 50px 90px -50px rgba(60, 40, 10, .35);
    --hairline: 1px solid rgba(var(--accent-rgb), .45);
}
body.s-papeterie { background: var(--grain), linear-gradient(180deg, var(--bg) 0%, var(--bg-2) 100%) fixed; background-color: var(--bg); }
.s-papeterie .names .name, .s-papeterie .names .amp { animation: none; }
.s-papeterie .scroll-progress { height: 2px; background: var(--accent); }
.s-papeterie .lang-switch { background: rgba(251, 248, 241, .7); }
.s-papeterie .lang-switch a[aria-current] { background: var(--ink); color: var(--paper); }

/* ==================================================================
 | Ouverture : l'enveloppe plein écran
 | ================================================================== */
.js .open-pap { padding: 0; overflow: hidden; background: var(--bg-2); perspective: 1600px; transition: opacity .9s ease, visibility .9s; }
.pap-liner { position: absolute; inset: 0; background: linear-gradient(rgba(0,0,0,.18), rgba(0,0,0,.05) 30%, rgba(0,0,0,.25)), var(--fabric) center / 132px; }
.pap-flap-shadow { position: absolute; inset: 0; filter: drop-shadow(0 1px 2px rgba(60, 40, 10, .22)); transition: transform 1.25s cubic-bezier(.65,0,.25,1), opacity .9s ease; will-change: transform; }
.pap-flap {
    position: absolute; inset: 0;
    background: var(--emboss-light) 1px 1px / 140px, var(--emboss-dark) 0 0 / 140px, var(--grain), var(--paper);
}
.pap-flap::after { content: ''; position: absolute; inset: 0; }
.pap-flap--left { clip-path: polygon(0 0, 53% 50%, 0 100%); }
.pap-flap--left::after { background: linear-gradient(90deg, rgba(255,255,255,.2), rgba(60,40,10,.05)); }
.pap-flap--right { clip-path: polygon(100% 0, 47% 50%, 100% 100%); }
.pap-flap--right::after { background: linear-gradient(270deg, rgba(255,255,255,.12), rgba(60,40,10,.07)); }
.pap-flap--bottom { clip-path: polygon(0 100%, 50% 46%, 100% 100%); }
.pap-flap--bottom::after { background: linear-gradient(0deg, rgba(255,255,255,.18), rgba(60,40,10,.03)); }
.pap-flap--top { clip-path: polygon(0 0, 100% 0, 50% 56%); }
.pap-flap--top::after { background: linear-gradient(180deg, rgba(255,255,255,.3), rgba(255,255,255,0) 70%); }
.pap-flap-shadow--top { z-index: 3; transform-origin: 50% 0; filter: drop-shadow(0 3px 5px rgba(60, 40, 10, .25)); }
.pap-flap-shadow--bottom { z-index: 2; transform-origin: 50% 100%; }
.pap-flap-shadow--left { z-index: 1; transform-origin: 0 50%; }
.pap-flap-shadow--right { z-index: 1; transform-origin: 100% 50%; }
.open-pap.is-opening .pap-flap-shadow--top { transform: rotateX(-165deg); opacity: 0; transition-delay: .35s; }
.open-pap.is-opening .pap-flap-shadow--left { transform: rotateY(165deg); opacity: 0; transition-delay: .7s; }
.open-pap.is-opening .pap-flap-shadow--right { transform: rotateY(-165deg); opacity: 0; transition-delay: .7s; }
.open-pap.is-opening .pap-flap-shadow--bottom { transform: rotateX(165deg); opacity: 0; transition-delay: .85s; }

.pap-address { position: absolute; z-index: 4; left: 50%; top: 13%; width: min(78%, 320px); transform: translateX(-50%); text-align: center; transition: opacity .5s ease; }
.open-pap.is-opening .pap-address, .open-pap.is-opening .pap-hint { opacity: 0; }
.pap-greeting { font-style: italic; font-size: 1.1rem; color: var(--accent-dark); }
.pap-for { margin-top: 10px; font-family: var(--font-title); font-weight: 600; font-size: .66rem; letter-spacing: .34em; text-transform: uppercase; color: var(--ink-soft); }
.pap-guest { margin-top: 6px; font-family: var(--font-script); font-size: clamp(2.2rem, 10vw, 2.9rem); line-height: 1.15; color: var(--title); text-wrap: balance; }
.pap-hint { position: absolute; z-index: 4; left: 0; right: 0; bottom: max(9%, 54px); font-family: var(--font-title); font-weight: 600; font-size: .64rem; letter-spacing: .36em; text-transform: uppercase; color: var(--accent-dark); animation: pulse 3s ease-in-out infinite; transition: opacity .4s; }

.pap-seal {
    position: absolute; z-index: 5; left: 50%; top: 54%; width: 112px; height: 112px; margin: -56px 0 0 -56px;
    padding: 0; border: 0; background: none; cursor: pointer; -webkit-tap-highlight-color: transparent;
    filter: drop-shadow(0 7px 9px rgba(70, 45, 10, .38)) drop-shadow(0 1px 1px rgba(70, 45, 10, .3));
    transition: transform .6s cubic-bezier(.5,0,.3,1), opacity .5s ease .1s;
}
.pap-seal svg { display: block; width: 100%; height: 100%; }
.pap-seal-initials {
    position: absolute; inset: 0; display: grid; place-items: center; padding-top: 4px;
    font-family: var(--font-script); font-size: 1.85rem; color: #6A4A14;
    text-shadow: 0 1px 0 rgba(255, 243, 205, .75), 0 -1px 0 rgba(80, 55, 15, .35);
}
.pap-seal:hover { transform: translateY(-2px); }
.pap-seal:focus-visible { outline: 1px solid var(--accent-dark); outline-offset: 8px; border-radius: 50%; }
.pap-seal.is-open { transform: translateY(-24px) scale(1.12); opacity: 0; }

/* ==================================================================
 | Annonce : la carte de faire-part
 | ================================================================== */
.hero--pap { padding: 26px 14px 84px; }
.pap-card {
    position: relative; display: flex; width: min(100%, 27rem); min-height: min(calc(100svh - 110px), 760px);
    background: var(--grain), var(--paper); box-shadow: var(--soft-shadow);
}
.pap-fabric-shadow { position: absolute; left: 0; top: 0; bottom: 0; width: 52px; filter: drop-shadow(2px 0 2px rgba(30, 20, 0, .28)); }
.pap-fabric {
    position: absolute; inset: 0; background: var(--fabric) 0 0 / 100px;
    -webkit-mask: url("data:image/svg+xml,{{ rawurlencode($waveMask) }}") 0 0 / 52px 48px repeat-y;
            mask: url("data:image/svg+xml,{{ rawurlencode($waveMask) }}") 0 0 / 52px 48px repeat-y;
}
/* Trame du tissu, à peine visible. */
.pap-fabric::after { content: ''; position: absolute; inset: 0; background: repeating-linear-gradient(0deg, rgba(255,255,255,.05) 0 1px, transparent 1px 3px), repeating-linear-gradient(90deg, rgba(0,0,0,.06) 0 1px, transparent 1px 3px); }
.pap-fabric-shadow::after { content: ''; position: absolute; inset: 0; background: url("data:image/svg+xml,{{ rawurlencode($piping) }}") 0 0 / 52px 48px repeat-y; }
.pap-card-body {
    position: relative; flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center;
    margin-left: 52px; padding: 58px 30px 52px 24px; text-align: center; color: var(--ink);
}
.pap-card-body::before, .pap-card-body::after { content: ''; position: absolute; pointer-events: none; }
.pap-card-body::before { inset: 14px 14px 14px 8px; border: var(--hairline); }
.pap-card-body::after { inset: 18px 18px 18px 12px; border: 1px solid rgba(var(--accent-rgb), .22); }
.pap-small { font-family: var(--font-title); font-weight: 600; font-size: .66rem; letter-spacing: .34em; text-transform: uppercase; color: var(--accent-dark); }
.pap-families { margin-top: 8px; font-family: var(--font-title); font-weight: 600; font-size: 1rem; letter-spacing: .14em; text-transform: uppercase; color: var(--ink); text-wrap: balance; }
.pap-intro { margin-top: 12px; max-width: 15rem; font-style: italic; font-size: 1rem; line-height: 1.5; color: var(--ink-soft); text-wrap: balance; }
.pap-names { margin: 26px 0 0; font-family: var(--font-script); font-weight: 400; line-height: 1.02; color: var(--title); }
.pap-names .name { display: block; font-size: clamp(3.1rem, 14.5vw, 4.4rem); }
.pap-names .amp { display: block; margin: 0 0 2px; font-size: 2.7rem; line-height: .9; color: var(--accent); }
.pap-date { display: flex; align-items: center; justify-content: center; gap: 14px; margin-top: 28px; font-family: var(--font-title); font-weight: 600; font-size: .7rem; letter-spacing: .24em; text-transform: uppercase; color: var(--ink); }
.pap-date span { min-width: 5.4rem; padding: 7px 0; border-top: var(--hairline); border-bottom: var(--hairline); }
.pap-date strong { font-size: 2.7rem; font-weight: 500; letter-spacing: 0; line-height: 1; }
.pap-year { margin-top: 10px; font-family: var(--font-title); font-weight: 600; font-size: .82rem; letter-spacing: .5em; color: var(--accent-dark); }
.pap-city { margin-top: 20px; font-size: .68rem; letter-spacing: .32em; text-transform: uppercase; color: var(--ink-soft); }
.hero--pap .scroll-cue { color: var(--accent-dark); }
/* La carte se pose, puis la bande de tissu glisse le long du bord. */
.js .pap-card { opacity: 0; transform: translateY(36px) scale(.98); transition: opacity 1.2s ease, transform 1.4s cubic-bezier(.2,.7,.2,1); }
.js body.is-revealed .pap-card { opacity: 1; transform: none; }
.js .pap-fabric-shadow { clip-path: inset(0 0 100% 0); transition: clip-path 1.6s cubic-bezier(.6,0,.2,1) .5s; }
.js body.is-revealed .pap-fabric-shadow { clip-path: inset(0 -10px 0 0); }

/* ==================================================================
 | Sections : même papier, mêmes filets
 | ================================================================== */
.s-papeterie .paper { padding: 50px 30px 44px; border-radius: 2px; background: var(--grain), var(--paper); box-shadow: var(--soft-shadow); }
.s-papeterie .paper::before { inset: 12px; border: var(--hairline); border-radius: 0; }
.s-papeterie .paper::after { content: ''; position: absolute; inset: 16px; border: 1px solid rgba(var(--accent-rgb), .2); pointer-events: none; }
.s-papeterie .band { display: none; }
.s-papeterie .eyebrow { font-weight: 600; font-size: .64rem; letter-spacing: .34em; color: var(--accent-dark); }
.s-papeterie .section-title { font-size: clamp(2.8rem, 12vw, 3.4rem); color: var(--title); }
.s-papeterie .paper h2 { font-weight: 600; font-size: 1.05rem; letter-spacing: .18em; text-transform: uppercase; }
.s-papeterie .welcome .guest, .s-papeterie .welcome .sign, .s-papeterie .thanks .big { color: var(--title); }
.s-papeterie .divider { color: var(--accent); }
.s-papeterie .story-text p:first-child::first-letter { color: var(--accent); }
.s-papeterie .info-list li::before { content: '—'; top: 11px; color: var(--accent); }

/* Compte à rebours : chiffres fins entre deux filets d'or. */
.s-papeterie .cd { gap: 0; margin-top: 24px; padding: 14px 0; border-top: var(--hairline); border-bottom: var(--hairline); }
.s-papeterie .cd-unit + .cd-unit { border-left: var(--hairline); }
.s-papeterie .cd-tile { aspect-ratio: auto; border: 0; background: none; box-shadow: none; animation: none; overflow: visible; }
.s-papeterie .cd-tile::before, .s-papeterie .cd-tile::after { display: none; }
.s-papeterie .cd-num { font-size: clamp(2rem, 9vw, 2.6rem); font-weight: 500; background: none; color: var(--title); -webkit-text-fill-color: currentColor; animation: none; }
.s-papeterie .cd-num.is-rolling { animation: papTick .6s ease; }
.s-papeterie .cd-unit--seconds .cd-tile { animation: none; }
.s-papeterie .cd-lbl { margin-top: 4px; font-weight: 600; color: var(--ink-soft); }
.s-papeterie .cd-date { color: var(--accent-dark); font-weight: 600; font-size: 1rem; }
.s-papeterie .cd-date i { background: var(--accent); }
@keyframes papTick { from { opacity: .25; transform: translateY(-5px); } }

/* Programme : filet d'or, médaillons ivoire. */
.s-papeterie .timeline-line { width: 1px; left: 21px; background: rgba(var(--accent-rgb), .3); }
.s-papeterie .timeline-line span { background: var(--accent); box-shadow: none; }
.s-papeterie .event-dot { background: var(--paper); border: 1px solid var(--accent); color: var(--accent-dark); box-shadow: 0 0 0 5px var(--bg), 0 4px 10px rgba(60, 40, 10, .15); }
.s-papeterie .event-card { border-radius: 2px; background: var(--grain), var(--paper); box-shadow: var(--soft-shadow); }
.s-papeterie .event-when { font-weight: 600; letter-spacing: .22em; color: var(--accent-dark); }
.s-papeterie .event-time { font-weight: 500; color: var(--title); }
.s-papeterie .event-card h3 { font-family: var(--font-title); font-weight: 600; font-size: 1.35rem; }
.s-papeterie .event-card .dress { border-radius: 0; background: var(--paper-2); }
.s-papeterie .event-actions a { border-color: rgba(var(--accent-rgb), .6); color: var(--ink); font-weight: 600; letter-spacing: .16em; }

/* Boutons et champs : encre indigo, lettres d'or. */
.s-papeterie .btn-primary, .s-papeterie .fab-reply { background: var(--ink); color: #EBD9AE; font-weight: 600; letter-spacing: .26em; box-shadow: 0 12px 26px -14px rgba(20, 22, 50, .75); }
.s-papeterie .btn-primary::after { display: none; }
.s-papeterie .choice > span, .s-papeterie textarea, .s-papeterie .event-check, .s-papeterie .companion-names input, .s-papeterie .gift-amount input { border-radius: 2px; background: #FFFEFB; }
.s-papeterie .choice input:checked + span { border-color: var(--ink); background: var(--paper-2); }
.s-papeterie .choice input:checked + span::before { border-color: var(--ink); box-shadow: inset 0 0 0 5px var(--ink); }
.s-papeterie .stepper button { background: #FFFEFB; }

/* Livre d'or, cagnotte, billet, signature. */
.s-papeterie .note { border: 0; border-radius: 2px; background: var(--grain), var(--paper); box-shadow: var(--soft-shadow); }
.s-papeterie .note blockquote { color: var(--ink); }
.s-papeterie .note figcaption { color: var(--accent-dark); font-weight: 600; }
.s-papeterie .gold-card { border-radius: 8px; }
.s-papeterie .gift-form { border-radius: 2px; background: var(--grain), var(--paper); }
.s-papeterie .ticket .ticket-qr { border-radius: 2px; box-shadow: 0 0 0 1px var(--line), var(--soft-shadow); }
.s-papeterie .footer-names { color: var(--title); }
.s-papeterie .footer .corner { display: none; }
