{{--
    Mise en page commune des invitations (une page qui défile).
    Uniquement des variables CSS fournies par le thème : aucun code
    spécifique à un couple. CSS en ligne = zéro requête supplémentaire en 3G.

    Système d'animation :
    - [data-reveal="up|zoom|left|right|blur|hero"] : entrée en scène au défilement ;
    - .draw (SVG, pathLength=1) : le trait se dessine quand son bloc apparaît ;
    - .pop : petits ornements qui éclosent après le tracé.
--}}
*, *::before, *::after { box-sizing: border-box; }
html { -webkit-text-size-adjust: 100%; scroll-behavior: smooth; }
body {
    margin: 0;
    min-height: 100vh;
    background: var(--pattern), radial-gradient(ellipse at top, var(--bg) 0%, var(--bg-2) 70%) fixed;
    background-color: var(--bg-2);
    color: var(--on-bg);
    font-family: var(--font-body);
    font-size: 17px;
    line-height: 1.65;
    -webkit-font-smoothing: antialiased;
    overflow-x: hidden;
    /* Chiffres alignés (certaines polices dessinent un 9 qui descend). */
    font-variant-numeric: lining-nums;
}
img { max-width: 100%; display: block; }
a { color: inherit; }
button { font: inherit; }
p { margin: 0; }
.sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }

.band { height: 12px; background: var(--band); }
.wrap { position: relative; z-index: 1; width: 100%; max-width: 34rem; margin: 0 auto; padding: 0 20px; }
.eyebrow { font-family: var(--font-title); font-size: .72rem; letter-spacing: .3em; text-transform: uppercase; color: var(--accent); }
.script { font-family: var(--font-script); font-weight: 400; line-height: 1.1; }
/* Très grands prénoms : la taille s'ajuste à la longueur (--len) pour tenir sur une ligne. */
.fit { font-size: clamp(var(--fit-min, 2.4rem), calc(min(100vw, 34rem) * var(--fit-k, 1.1) / max(var(--len, 6), 5)), var(--fit-max, 5.4rem)); overflow-wrap: anywhere; }
.divider { display: block; width: 200px; max-width: 64%; height: 22px; margin: 20px auto; color: var(--accent); }
.section-head { text-align: center; }
.section-title { margin: 4px 0 0; font-size: clamp(2.8rem, 13vw, 3.6rem); color: var(--title); }

/* ==================================================================
 | Animations d'entrée (seulement avec JavaScript)
 | ================================================================== */
.js [data-reveal] { opacity: 0; transition: opacity 1s ease, transform 1.1s cubic-bezier(.2,.75,.2,1), filter 1.1s ease; transition-delay: var(--delay, 0s); }
.js [data-reveal="up"] { transform: translateY(40px); }
.js [data-reveal="zoom"] { transform: scale(.88); }
.js [data-reveal="left"] { transform: translateX(-48px); }
.js [data-reveal="right"] { transform: translateX(48px); }
.js [data-reveal="blur"] { filter: blur(8px); transform: translateY(14px); }
.js [data-reveal="hero"] { opacity: 1; }
.js [data-reveal].is-in { opacity: 1; transform: none; filter: none; }

/* Tracé des ornements : le trait « s'écrit » à l'apparition. */
.draw { stroke-dasharray: 1; stroke-dashoffset: 0; }
.js .draw { stroke-dashoffset: 1; transition: stroke-dashoffset 2.2s cubic-bezier(.6,.1,.2,1); }
.js .is-in .draw, .js .is-in.draw { stroke-dashoffset: 0; }
.js .draw--late { transition-delay: .8s; }
.pop { transform-box: fill-box; transform-origin: center; }
.js .pop { transform: scale(0); transition: transform .6s cubic-bezier(.3,1.7,.5,1) 1.2s; }
.js .is-in .pop { transform: scale(1); }
/* Les ornements hors section animée (enveloppe) se dessinent d'emblée. */
.js .envelope-screen .draw { animation: drawIn 2.4s cubic-bezier(.6,.1,.2,1) .2s both; }
.js .envelope-screen .pop { animation: popIn .6s cubic-bezier(.3,1.7,.5,1) 1.4s both; }

@keyframes drawIn { from { stroke-dashoffset: 1; } to { stroke-dashoffset: 0; } }
@keyframes popIn { from { transform: scale(0); } to { transform: scale(1); } }
@keyframes float { 50% { transform: translateY(-8px); } }
@keyframes pulse { 50% { opacity: .45; } }
@keyframes shimmer { from { background-position: 200% 0; } to { background-position: -200% 0; } }
@keyframes riseIn { from { opacity: 0; transform: translateY(26px); filter: blur(6px); } to { opacity: 1; transform: none; filter: none; } }
@keyframes bob { 50% { transform: translateY(6px); } }
@keyframes spin { to { transform: rotate(360deg); } }
@keyframes marquee { to { transform: translateX(-50%); } }
@keyframes sheen { 0%, 60% { transform: translateX(-120%) skewX(-20deg); } 100% { transform: translateX(220%) skewX(-20deg); } }

/* ==================================================================
 | Décor : poussière d'or et barre de progression
 | ================================================================== */
.dust { position: fixed; inset: 0; z-index: 0; width: 100%; height: 100%; pointer-events: none; }
.scroll-progress { position: fixed; top: 0; left: 0; z-index: 45; height: 3px; width: 100%; background: linear-gradient(90deg, var(--accent-dark), var(--accent-light)); transform-origin: left; transform: scaleX(0); }

/* ==================================================================
 | L'enveloppe
 | ================================================================== */
.envelope-screen { display: none; }
.js .envelope-screen {
    position: fixed; inset: 0; z-index: 50;
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    padding: 24px; text-align: center;
    background: var(--pattern), radial-gradient(ellipse at center, var(--bg) 0%, var(--bg-2) 80%);
    background-color: var(--bg-2);
    transition: opacity .8s ease, visibility .8s;
}
.js .envelope-screen.is-gone { opacity: 0; visibility: hidden; }
.js body.is-locked { overflow: hidden; }
.envelope-screen .corner { position: absolute; width: 96px; height: 96px; color: var(--accent); opacity: .8; }

.woezo { font-style: italic; font-size: 1.35rem; color: var(--accent); }
.envelope-screen .for { font-size: .95rem; color: var(--muted-on-bg); }
.envelope-screen .guest-name { margin: 2px 0 clamp(56px, 10vh, 96px); font-size: clamp(2.6rem, 11vw, 3.6rem); color: var(--title); }
.envelope-screen > p { transition: opacity .5s ease; }
.envelope-screen.is-opening > p { opacity: 0; }

.envelope {
    position: relative; width: min(84vw, 340px); aspect-ratio: 7 / 5;
    padding: 0; border: 0; background: none; cursor: pointer; perspective: 1200px;
    -webkit-tap-highlight-color: transparent;
    animation: float 3.2s ease-in-out infinite;
}
.envelope:focus-visible { outline: 2px solid var(--accent); outline-offset: 8px; border-radius: 8px; }
.env-back { position: absolute; inset: 0; border-radius: 6px; background: var(--env-inside); box-shadow: 0 30px 50px -20px rgba(0,0,0,.6); }
.env-letter {
    position: absolute; left: 6%; right: 6%; top: 8%; bottom: 6%; z-index: 2;
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    border-radius: 4px; background: var(--paper); color: var(--ink);
    transition: transform 1s cubic-bezier(.2,.8,.2,1) .9s;
}
.env-letter .script { font-size: 2.1rem; color: var(--accent-dark); }
.env-letter small { font-family: var(--font-title); font-size: .6rem; letter-spacing: .25em; color: var(--ink-soft); }
.env-front { position: absolute; inset: 0; z-index: 3; border-radius: 6px; background: linear-gradient(160deg, var(--env) 0%, var(--env-dark) 100%); clip-path: polygon(0 0, 50% 54%, 100% 0, 100% 100%, 0 100%); }
.env-flap { position: absolute; left: 0; right: 0; top: 0; height: 58%; z-index: 4; transform-origin: top center; transition: transform .8s cubic-bezier(.4,0,.2,1) .25s, z-index 0s .65s; }
.env-flap-inner { position: absolute; inset: 0; background: linear-gradient(180deg, var(--env-dark) 0%, var(--env) 100%); clip-path: polygon(0 0, 100% 0, 50% 100%); filter: drop-shadow(0 4px 6px rgba(0,0,0,.25)); }
.env-flap::after { content: ''; position: absolute; inset: 0 0 auto 0; height: 12px; border-radius: 6px 6px 0 0; background: var(--band); }
.env-seal {
    position: absolute; left: 50%; top: 58%; z-index: 5;
    width: 68px; height: 68px; margin: -34px 0 0 -34px;
    display: flex; align-items: center; justify-content: center;
    border-radius: 50%; background: var(--seal); color: var(--seal-ink);
    font-family: var(--font-script); font-size: 1.7rem;
    box-shadow: 0 6px 14px rgba(0,0,0,.35), inset 0 -3px 6px rgba(0,0,0,.25), inset 0 2px 4px rgba(255,255,255,.4);
    transition: transform .35s ease, opacity .35s ease;
}
.env-seal::before { content: ''; position: absolute; inset: 6px; border-radius: 50%; border: 1px dashed rgba(58,42,8,.35); }
.envelope-screen .hint { margin-top: 34px; font-family: var(--font-title); font-size: .72rem; letter-spacing: .25em; text-transform: uppercase; color: var(--accent); animation: pulse 2s ease-in-out infinite; }
.envelope.is-open { animation: none; }
.envelope.is-open .env-seal { transform: scale(1.3); opacity: 0; }
.envelope.is-open .env-flap { transform: rotateX(180deg); z-index: 1; }
.envelope.is-open .env-letter { transform: translateY(-52%); }

/* ==================================================================
 | 1. L'annonce : arche dorée, ornements d'angle
 | ================================================================== */
.hero {
    position: relative; z-index: 1;
    min-height: 100vh; min-height: 100svh;
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    padding: 70px 22px 90px; text-align: center; overflow: hidden;
}
.corner { position: absolute; width: 104px; height: 104px; color: var(--accent); }
.corner--tl { top: 14px; left: 14px; }
.corner--tr { top: 14px; right: 14px; transform: scaleX(-1); }
.corner--bl { bottom: 14px; left: 14px; transform: scaleY(-1); }
.corner--br { bottom: 14px; right: 14px; transform: scale(-1, -1); }
.hero .corner { opacity: .85; }

.arch { position: relative; width: min(100%, 340px); padding: 96px 26px 40px; }
.arch-frame { position: absolute; inset: 0; width: 100%; height: 100%; color: var(--accent); }
.arch-content { position: relative; }

/* L'annonce s'écrit ligne par ligne une fois l'enveloppe ouverte. */
.js .hero-lines > * { opacity: 0; }
.js body.is-revealed .hero-lines > * { animation: riseIn 1.1s cubic-bezier(.2,.75,.2,1) both; }
.js body.is-revealed .hero-lines > *:nth-child(2) { animation-delay: .25s; }
.js body.is-revealed .hero-lines > *:nth-child(3) { animation-delay: .45s; }
.js body.is-revealed .hero-lines > *:nth-child(4) { animation-delay: .7s; }
.js body.is-revealed .hero-lines > *:nth-child(5) { animation-delay: 1.1s; }
.js body.is-revealed .hero-lines > *:nth-child(6) { animation-delay: 1.3s; }
.js body.is-revealed .hero-lines > *:nth-child(7) { animation-delay: 1.45s; }
.js body.is-revealed .hero-lines > *:nth-child(n+8) { animation-delay: 1.6s; }

.families { margin-top: 8px; font-family: var(--font-title); font-size: 1rem; letter-spacing: .14em; color: var(--on-bg); }
.intro { margin: 10px auto 0; max-width: 17rem; font-style: italic; font-size: .98rem; color: var(--muted-on-bg); text-wrap: balance; }
.names { margin: 16px 0 0; font-size: clamp(3.8rem, 18vw, 5.4rem); }
.names .name, .names .amp {
    display: block;
    background: var(--gold-foil); background-size: 300% 100%;
    -webkit-background-clip: text; background-clip: text; color: transparent;
    animation: shimmer 7s linear infinite;
}
.names .amp { font-size: .5em; line-height: .9; }
.hero .date { font-family: var(--font-title); font-size: 1.06rem; letter-spacing: .06em; }
.hero .place { margin-top: 6px; font-size: .76rem; letter-spacing: .32em; text-transform: uppercase; color: var(--muted-on-bg); }
.hero .hijri { margin-top: 4px; font-family: var(--font-title); font-style: italic; font-size: .9rem; letter-spacing: .04em; color: var(--muted-on-bg); }

.scroll-cue {
    position: absolute; bottom: 26px; left: 50%; transform: translateX(-50%);
    display: flex; flex-direction: column; align-items: center; gap: 2px;
    font-family: var(--font-title); font-size: .62rem; letter-spacing: .3em; text-transform: uppercase;
    color: var(--accent); text-decoration: none;
}
.scroll-cue svg { width: 22px; height: 22px; animation: bob 1.6s ease-in-out infinite; }

/* ==================================================================
 | Cartes « papier »
 | ================================================================== */
.paper {
    position: relative; margin: 0 0 34px; padding: 42px 26px 36px;
    border-radius: 6px; background: var(--paper); color: var(--ink); text-align: center;
    box-shadow: 0 30px 60px -28px rgba(0,0,0,.7);
}
.paper::before { content: ''; position: absolute; inset: 9px; border: 1px solid var(--line); border-radius: 3px; pointer-events: none; }
.paper > .band { position: absolute; left: 0; right: 0; top: 0; border-radius: 6px 6px 0 0; }
.paper h2 { margin: 6px 0 0; font-family: var(--font-title); font-weight: 500; font-size: 1.45rem; letter-spacing: .06em; color: var(--ink); }
.paper .eyebrow { color: var(--accent-dark); }
.paper .divider { color: var(--accent-dark); }
.paper p { color: var(--ink-soft); }

.welcome .guest { margin: 2px 0 0; font-size: clamp(2.6rem, 12vw, 3.3rem); color: var(--accent-dark); }
.welcome .message { font-size: 1.05rem; line-height: 1.75; color: var(--ink); white-space: pre-line; }
.welcome .sign { margin-top: 20px; font-size: 2rem; color: var(--accent-dark); }
.welcome .blessing { margin: 18px auto 22px; max-width: 30em; }
.welcome .blessing blockquote { margin: 0; font-family: var(--font-title); font-style: italic; font-size: 1.02rem; line-height: 1.7; color: var(--ink); white-space: pre-line; }
.welcome .blessing blockquote::before { content: '« '; color: var(--accent-dark); }
.welcome .blessing blockquote::after { content: ' »'; color: var(--accent-dark); }
.welcome .blessing figcaption { margin-top: 8px; font-size: .7rem; letter-spacing: .26em; text-transform: uppercase; color: var(--accent-dark); }

/* ==================================================================
 | 3. Compte à rebours : tuiles bordées d'or, chiffres qui défilent
 | ================================================================== */
.countdown { position: relative; z-index: 1; padding: 24px 0 54px; text-align: center; }
.cd { display: flex; align-items: flex-start; justify-content: center; gap: 10px; margin-top: 26px; }
.cd-unit { flex: 1; max-width: 92px; display: flex; flex-direction: column; align-items: center; }
.cd-tile {
    position: relative; width: 100%; aspect-ratio: 4 / 5; overflow: hidden;
    display: flex; align-items: center; justify-content: center;
    border: 1px solid transparent; border-radius: 16px;
    /* Fond papier, bordure en feuille d'or. */
    background: linear-gradient(180deg, var(--paper), var(--paper-2)) padding-box, var(--gold-foil) border-box;
    background-size: 100% 100%, 300% 100%;
    box-shadow: 0 18px 34px -20px rgba(0,0,0,.55), inset 0 1px 0 rgba(255,255,255,.6);
    animation: shimmerBorder 9s linear infinite;
}
/* Lumière douce sur le haut de la tuile, comme une carte satinée. */
.cd-tile::before { content: ''; position: absolute; inset: 0 0 45% 0; border-radius: 15px 15px 40% 40% / 15px 15px 18px 18px; background: linear-gradient(180deg, rgba(255,255,255,.55), rgba(255,255,255,0)); pointer-events: none; }
/* Reflet qui glisse sur la tuile. */
.cd-tile::after { content: ''; position: absolute; inset: 0; background: linear-gradient(115deg, transparent 35%, rgba(255,255,255,.55) 50%, transparent 65%); transform: translateX(-120%); animation: tileSheen 6s ease-in-out infinite; animation-delay: var(--delay, 0s); }
.cd-num {
    position: relative; z-index: 1;
    font-family: var(--font-title); font-size: clamp(1.7rem, 8.6vw, 2.5rem); line-height: 1; font-variant-numeric: tabular-nums;
    background: var(--gold-foil); background-size: 300% 100%; -webkit-background-clip: text; background-clip: text; color: transparent;
    animation: shimmer 7s linear infinite;
}
/* Nouveau chiffre : il descend en place, net, depuis un léger flou. */
.cd-num.is-rolling { animation: cdRoll .6s cubic-bezier(.2,.8,.2,1), shimmer 7s linear infinite; }
.cd-lbl { margin-top: 9px; font-family: var(--font-title); font-size: .6rem; letter-spacing: .24em; text-transform: uppercase; color: var(--muted-on-bg); }
/* La seconde bat comme un cœur. */
.cd-unit--seconds .cd-tile { animation: shimmerBorder 9s linear infinite, beat 1s ease-in-out infinite; }
.cd-date { display: flex; align-items: center; justify-content: center; gap: 14px; margin-top: 26px; font-family: var(--font-title); font-size: 1.25rem; letter-spacing: .32em; color: var(--title); }
.cd-date i { width: 26px; height: 1px; background: linear-gradient(90deg, transparent, var(--accent), transparent); }
.countdown .done { margin-top: 16px; font-size: 2.8rem; color: var(--title); }
/* Les tuiles se lèvent une à une à l'apparition de la section. */
.js .countdown .cd-unit { opacity: 0; transform: translateY(18px) scale(.94); transition: opacity .8s ease, transform .9s cubic-bezier(.3,1.3,.5,1); transition-delay: calc(var(--delay, 0s) + .2s); }
.js .countdown.is-in .cd-unit { opacity: 1; transform: none; }
@keyframes cdRoll { from { opacity: 0; transform: translateY(-55%); filter: blur(5px); } to { opacity: 1; transform: none; filter: none; } }
@keyframes shimmerBorder { from { background-position: 0 0, 200% 0; } to { background-position: 0 0, -200% 0; } }
@keyframes tileSheen { 0%, 70% { transform: translateX(-120%); } 100% { transform: translateX(120%); } }
@keyframes beat { 0%, 100% { box-shadow: 0 18px 34px -20px rgba(0,0,0,.55), 0 0 0 0 rgba(var(--accent-rgb), .0); } 30% { box-shadow: 0 18px 34px -20px rgba(0,0,0,.55), 0 0 0 5px rgba(var(--accent-rgb), .18); } }

/* ==================================================================
 | 4. Programme : frise qui se trace au défilement
 | ================================================================== */
.program { position: relative; z-index: 1; padding: 20px 0 30px; }
.timeline { position: relative; margin: 26px 0 0; padding: 0 0 0 58px; list-style: none; }
.timeline-line { position: absolute; left: 21px; top: 10px; bottom: 30px; width: 2px; background: rgba(var(--accent-rgb),.18); border-radius: 2px; }
.timeline-line span { display: block; width: 100%; height: 100%; background: linear-gradient(180deg, var(--accent-light), var(--accent)); transform-origin: top; transform: scaleY(var(--fill, 1)); border-radius: 2px; box-shadow: 0 0 10px rgba(var(--accent-rgb),.5); }
.js .timeline-line span { transform: scaleY(var(--fill, 0)); }
.event { position: relative; margin-bottom: 22px; }
.event-dot {
    position: absolute; left: -58px; top: 14px;
    width: 44px; height: 44px; padding: 10px; border-radius: 50%;
    background: var(--bg); border: 1.5px solid var(--accent); color: var(--title);
    box-shadow: 0 0 0 5px var(--bg-2), 0 0 18px rgba(var(--accent-rgb),.35);
}
.event-dot .icon { width: 100%; height: 100%; }
.event-card {
    position: relative; padding: 20px 20px 18px; border-radius: 6px;
    background: var(--paper); color: var(--ink);
    box-shadow: 0 20px 40px -24px rgba(0,0,0,.7);
}
.event-card::before { content: ''; position: absolute; left: -9px; top: 26px; border: 9px solid transparent; border-left: 0; border-right-color: var(--paper); }
.event-when { font-family: var(--font-title); font-size: .74rem; letter-spacing: .14em; text-transform: uppercase; color: var(--accent-dark); }
.event-time { font-family: var(--font-title); font-size: 1.9rem; line-height: 1.1; color: var(--accent-2); }
.event-card h3 { margin: 6px 0 0; font-family: var(--font-body); font-weight: 500; font-size: 1.28rem; line-height: 1.3; }
.event-card .venue { margin-top: 8px; font-weight: 500; }
.event-card .address { font-size: .92rem; color: var(--ink-soft); }
.event-card .dress { margin-top: 10px; padding: 8px 12px; border-radius: 6px; background: var(--paper-2); font-size: .88rem; color: var(--ink-soft); }
.event-card .dress span { font-family: var(--font-title); font-size: .62rem; letter-spacing: .18em; text-transform: uppercase; color: var(--accent-dark); }
.event-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 14px; }
.event-actions a {
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    min-height: 44px; padding: 8px 10px; border-radius: 999px;
    border: 1px solid var(--accent-dark); color: var(--accent-dark);
    font-family: var(--font-title); font-size: .66rem; letter-spacing: .1em; text-transform: uppercase; text-decoration: none;
}
.event-actions svg { width: 15px; height: 15px; flex: none; }
.event-actions a:active { background: var(--paper-2); }

/* ==================================================================
 | 5. Notre histoire
 | ================================================================== */
.story { position: relative; z-index: 1; padding: 30px 0 40px; }
.story-text { margin-top: 6px; font-style: italic; font-size: 1.08rem; line-height: 1.8; color: var(--on-bg); }
.story-text p + p { margin-top: 1em; }
.story-text p:first-child::first-letter { float: left; margin: 8px 10px 0 0; font-family: var(--font-title); font-style: normal; font-size: 3.4rem; line-height: .8; color: var(--accent); }

/* ==================================================================
 | 6. Bon à savoir
 | ================================================================== */
.info-list { margin: 0; padding: 0; list-style: none; text-align: left; }
.info-list li { position: relative; padding: 11px 0 11px 26px; border-top: 1px solid var(--line); color: var(--ink); }
.info-list li:first-child { border-top: 0; }
.info-list li::before { content: '◆'; position: absolute; left: 2px; top: 12px; font-size: .7rem; color: var(--accent-dark); }
.btn-whatsapp { display: flex; align-items: center; justify-content: center; gap: 10px; margin-top: 18px; min-height: 52px; padding: 12px 20px; border-radius: 999px; background: #1F8F55; color: #fff; text-decoration: none; }
.btn-whatsapp svg { width: 20px; height: 20px; flex: none; }

/* ==================================================================
 | 7. Réponse
 | ================================================================== */
.rsvp { scroll-margin-top: 20px; }
.rsvp form { margin-top: 22px; text-align: left; }
.deadline { margin-top: 2px; }
.choices { display: grid; gap: 12px; margin: 0; padding: 0; border: 0; }
.choice input { position: absolute; opacity: 0; pointer-events: none; }
.choice > span {
    position: relative; display: flex; align-items: center; gap: 14px;
    min-height: 64px; padding: 14px 18px; overflow: hidden;
    border: 1.5px solid var(--line); border-radius: 12px; background: #fff;
    font-size: 1.08rem; color: var(--ink); cursor: pointer;
    transition: border-color .25s, background .25s, transform .15s;
}
.choice > span::before { content: ''; flex: none; width: 22px; height: 22px; border-radius: 50%; border: 1.5px solid var(--line); transition: box-shadow .25s, border-color .25s; }
.choice input:checked + span { border-color: var(--accent-dark); background: var(--paper-2); }
.choice input:checked + span::before { border-color: var(--accent-dark); box-shadow: inset 0 0 0 5px var(--accent-dark); }
.choice input:focus-visible + span { outline: 2px solid var(--accent-dark); outline-offset: 2px; }
.choice > span:active { transform: scale(.985); }
.field { margin-top: 22px; }
.label { display: block; margin-bottom: 8px; font-family: var(--font-title); font-size: .72rem; letter-spacing: .16em; text-transform: uppercase; color: var(--ink-soft); }
.label small { font-family: var(--font-body); letter-spacing: 0; text-transform: none; }
.help { margin-top: 6px; font-size: .85rem; }
[data-companions].is-hidden { display: none; }
.stepper { display: flex; align-items: center; gap: 14px; }
.stepper button { width: 48px; height: 48px; border-radius: 50%; border: 1.5px solid var(--line); background: #fff; color: var(--ink); font-size: 1.4rem; line-height: 1; cursor: pointer; }
.stepper button:disabled { opacity: .35; }
.stepper input { width: 64px; height: 48px; border: 0; background: transparent; text-align: center; font-family: var(--font-title); font-size: 1.6rem; color: var(--ink); -moz-appearance: textfield; }
.stepper input::-webkit-inner-spin-button, .stepper input::-webkit-outer-spin-button { -webkit-appearance: none; }
textarea { width: 100%; min-height: 104px; padding: 14px 16px; border: 1.5px solid var(--line); border-radius: 12px; background: #fff; font: inherit; font-size: 1rem; color: var(--ink); resize: vertical; }
textarea:focus { outline: none; border-color: var(--accent-dark); }
.check { display: flex; align-items: center; gap: 10px; margin-top: 12px; font-size: .92rem; color: var(--ink-soft); cursor: pointer; }
.check input { flex: none; width: 20px; height: 20px; accent-color: var(--accent-dark); }

.btn-primary {
    position: relative; overflow: hidden;
    display: flex; width: 100%; align-items: center; justify-content: center;
    margin-top: 26px; min-height: 56px; padding: 14px 22px;
    border: 0; border-radius: 999px;
    background: linear-gradient(180deg, var(--accent-light), var(--accent) 60%, var(--accent-dark));
    color: var(--seal-ink);
    font-family: var(--font-title); font-size: .9rem; font-weight: 700; letter-spacing: .16em; text-transform: uppercase;
    cursor: pointer; box-shadow: 0 12px 24px -12px rgba(0,0,0,.6);
}
/* Reflet qui balaie le bouton. */
.btn-primary::after { content: ''; position: absolute; top: 0; bottom: 0; left: 0; width: 40%; background: linear-gradient(90deg, transparent, rgba(255,255,255,.55), transparent); animation: sheen 3.4s ease-in-out infinite; }
.btn-primary:active { transform: translateY(1px); }
.btn-link { margin-top: 18px; border: 0; background: none; color: var(--accent-dark); text-decoration: underline; text-underline-offset: 4px; cursor: pointer; }
.errors { margin-top: 18px; padding: 12px 16px; border-radius: 10px; background: #FBE9E4; color: #8F3F26; font-size: .95rem; text-align: left; }
.status { margin-top: 18px; padding: 16px; border-radius: 12px; background: var(--paper-2); color: var(--ink); }
.status strong { color: var(--accent-dark); }
.closed { margin-top: 18px; font-style: italic; }
.js .is-collapsed { display: none; }

.thanks .check { width: 72px; height: 72px; margin: 4px auto 0; color: var(--accent-2); }
.thanks .big { margin: 8px 0; font-size: clamp(2.6rem, 12vw, 3.2rem); color: var(--accent-dark); }
.thanks p { color: var(--ink); }
.table-badge { display: inline-flex; align-items: center; gap: 8px; margin-top: 16px; padding: 9px 18px; border: 1px solid var(--accent-dark); border-radius: 999px; font-family: var(--font-title); font-size: .72rem; letter-spacing: .12em; text-transform: uppercase; color: var(--accent-dark) !important; }
.table-badge strong { font-family: var(--font-body); font-size: .98rem; letter-spacing: 0; text-transform: none; white-space: nowrap; color: var(--ink); }

/* ==================================================================
 | 8. Livre d'or : défilement continu
 | ================================================================== */
.guestbook { position: relative; z-index: 1; padding: 30px 0 46px; overflow: hidden; }
.marquee { margin-top: 20px; -webkit-mask-image: linear-gradient(90deg, transparent, #000 10%, #000 90%, transparent); mask-image: linear-gradient(90deg, transparent, #000 10%, #000 90%, transparent); }
.marquee-track { display: flex; gap: 14px; width: max-content; animation: marquee calc(var(--count) * 7s) linear infinite; }
.marquee:active .marquee-track, .marquee:hover .marquee-track { animation-play-state: paused; }
.note { width: 260px; margin: 0; padding: 20px; border-radius: 6px; background: var(--glass); border: 1px solid rgba(var(--accent-rgb),.3); }
.note blockquote { margin: 0; font-style: italic; color: var(--on-bg); }
.note figcaption { margin-top: 10px; font-family: var(--font-title); font-size: .68rem; letter-spacing: .16em; text-transform: uppercase; color: var(--accent); }

/* ==================================================================
 | 9. Contributions : cartes dorées
 | ================================================================== */
.gifts { padding: 20px 20px 40px; }
.gift-message { max-width: 26rem; margin: 10px auto 0; font-size: .98rem; color: var(--muted-on-bg); white-space: pre-line; }
.cards { display: grid; gap: 16px; margin-top: 24px; }
.gold-card {
    position: relative; overflow: hidden;
    padding: 22px 22px 18px; border-radius: 16px; aspect-ratio: 1.75;
    display: flex; flex-direction: column; justify-content: space-between;
    background: var(--card-gradient);
    color: var(--card-ink); box-shadow: 0 24px 40px -22px rgba(0,0,0,.55), inset 0 1px 0 rgba(255,255,255,.5);
}
.gold-card::after { content: ''; position: absolute; top: -20%; bottom: -20%; left: 0; width: 35%; background: linear-gradient(90deg, transparent, rgba(255,255,255,.45), transparent); animation: sheen 4.5s ease-in-out infinite; }
.gold-card-top { display: flex; justify-content: space-between; align-items: center; }
.gold-card .operator { font-family: var(--font-title); font-weight: 700; font-size: .82rem; letter-spacing: .2em; text-transform: uppercase; }
.gold-card .chip { width: 40px; height: 30px; border-radius: 6px; background: linear-gradient(135deg, #FFF3C4, #B88A2C); box-shadow: inset 0 0 0 1px rgba(0,0,0,.2); }
.gold-card .number { font-family: var(--font-title); font-size: clamp(1.3rem, 6.4vw, 1.6rem); letter-spacing: .08em; font-variant-numeric: tabular-nums; text-shadow: 0 1px 0 rgba(255,255,255,.4); }
.gold-card-bottom { display: flex; justify-content: space-between; align-items: center; gap: 10px; }
.gold-card .holder { font-size: .82rem; letter-spacing: .1em; text-transform: uppercase; }
.btn-copy { position: relative; z-index: 1; min-height: 40px; padding: 0 18px; border-radius: 999px; border: 0; background: #2A1E06; color: var(--accent-light); font-size: .85rem; cursor: pointer; }
.btn-copy.is-done { background: var(--accent-2); color: #fff; }

/* ==================================================================
 | 10. Signature
 | ================================================================== */
.footer { position: relative; z-index: 1; padding: 50px 20px 70px; text-align: center; }
.footer .corner { width: 80px; height: 80px; opacity: .7; }
.footer-names { margin-top: 8px; font-size: clamp(3rem, 14vw, 3.8rem); color: var(--title); }
.footer .made { font-size: .75rem; color: var(--muted-on-bg); }
.footer .made a { color: var(--accent); text-decoration: none; }

/* ==================================================================
 | Boutons flottants
 | ================================================================== */
.fab-music, .fab-reply { position: fixed; z-index: 40; bottom: max(16px, env(safe-area-inset-bottom)); }
.fab-music {
    left: 16px; width: 50px; height: 50px; padding: 12px; border-radius: 50%;
    border: 1px solid rgba(var(--accent-rgb),.6); background: var(--glass-strong); color: var(--title);
    cursor: pointer; backdrop-filter: blur(6px); box-shadow: 0 10px 24px -10px rgba(0,0,0,.6);
}
.fab-music svg { width: 100%; height: 100%; }
.fab-music.is-playing svg { animation: spin 4s linear infinite; }
.fab-reply {
    right: 16px; display: inline-flex; align-items: center; min-height: 50px; padding: 0 24px;
    border-radius: 999px; text-decoration: none;
    background: linear-gradient(180deg, var(--accent-light), var(--accent) 60%, var(--accent-dark)); color: var(--seal-ink);
    font-family: var(--font-title); font-size: .78rem; font-weight: 700; letter-spacing: .14em; text-transform: uppercase;
    box-shadow: 0 14px 28px -12px rgba(0,0,0,.7);
    transition: opacity .4s, transform .4s cubic-bezier(.3,1.4,.5,1);
}
.js .fab-reply { opacity: 0; transform: translateY(20px) scale(.9); pointer-events: none; }
.js .fab-reply.is-visible { opacity: 1; transform: none; pointer-events: auto; }

.confetti { position: fixed; inset: 0; z-index: 60; pointer-events: none; }

@media (min-width: 640px) {
    body { font-size: 18px; }
    .paper { padding: 48px 44px 42px; }
    .cards { grid-template-columns: 1fr 1fr; }
    .corner { width: 140px; height: 140px; }
}

/* Respect du réglage « réduire les animations » du téléphone. */
@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { animation: none !important; transition-duration: .01s !important; transition-delay: 0s !important; }
    .js .hero-lines > * { opacity: 1; }
}

/* ==================================================================
 | Billet d'entrée (invités confirmés)
 | ================================================================== */
.ticket .ticket-qr {
    width: min(64vw, 230px); margin: 4px auto 0; padding: 12px;
    border-radius: 12px; background: #fff; color: #111;
    box-shadow: 0 0 0 1px var(--line), 0 14px 30px -18px rgba(0,0,0,.5);
}
.ticket .ticket-qr svg { display: block; width: 100%; height: auto; }
.ticket .ticket-code { margin-top: 14px; font-family: var(--font-title); font-size: 1.05rem; letter-spacing: .18em; color: var(--ink); }
.ticket .ticket-people { margin-top: 4px; }
.ticket .ticket-people strong { color: var(--ink); }
.ticket .btn-primary { text-decoration: none; }
.ticket .ticket-hint { margin-top: 12px; font-size: .85rem; font-style: italic; }

/* ==================================================================
 | Langue (français / anglais), au-dessus de l'enveloppe
 | ================================================================== */
.lang-switch {
    position: fixed; z-index: 55; top: max(10px, env(safe-area-inset-top)); right: 12px;
    display: flex; gap: 2px; padding: 3px; border-radius: 999px;
    background: var(--glass); backdrop-filter: blur(6px); -webkit-backdrop-filter: blur(6px);
    font: 600 .68rem/1 system-ui, sans-serif; letter-spacing: .1em;
}
.lang-switch a { padding: 7px 10px; border-radius: 999px; color: var(--muted-on-bg); text-decoration: none; }
.lang-switch a[aria-current] { background: rgba(var(--accent-rgb), .9); color: var(--card-ink, #1F1A12); }

/* ==================================================================
 | Réponse : événements choisis, prénoms des accompagnants
 | ================================================================== */
[data-if-yes].is-hidden, [data-companion-name].is-hidden { display: none; }
.event-choices { margin: 22px 0 0; padding: 0; border: 0; text-align: left; }
.event-check { align-items: flex-start; padding: 12px 14px; border: 1.5px solid var(--line); border-radius: 12px; background: #fff; }
.event-check input { margin-top: 2px; }
.event-check strong { display: block; color: var(--ink); font-weight: 600; }
.event-check small { color: var(--ink-soft); }
.companion-names { display: grid; gap: 8px; margin-top: 14px; }
.companion-names input, .gift-amount input {
    width: 100%; min-height: 48px; padding: 12px 14px; border: 1.5px solid var(--line); border-radius: 12px;
    background: #fff; font: inherit; font-size: 1rem; color: var(--ink);
}
.companion-names input:focus, .gift-amount input:focus { outline: none; border-color: var(--accent-dark); }

/* ==================================================================
 | Cagnotte : « j'ai participé »
 | ================================================================== */
.gift-declare { margin-top: 22px; text-align: center; }
.gift-declare summary { display: inline-block; list-style: none; color: var(--title); }
.gift-declare summary::-webkit-details-marker { display: none; }
.gift-form { margin-top: 16px; padding: 22px; border-radius: 16px; background: var(--paper); color: var(--ink); text-align: left; box-shadow: 0 20px 40px -26px rgba(0,0,0,.6); }
.gift-form .label { margin-top: 12px; }
.gift-form .label:first-child { margin-top: 0; }
.gift-form .help { color: var(--ink-soft); }
.gift-amount { display: flex; align-items: center; gap: 10px; }
.gift-amount span { font-family: var(--font-title); font-size: .8rem; letter-spacing: .12em; color: var(--ink-soft); }
.gift-form textarea { min-height: 72px; }
.gift-thanks { display: inline-flex; align-items: center; gap: 10px; padding: 12px 20px; border-radius: 999px; background: var(--glass); color: var(--on-bg); }

/* ==================================================================
 | Billet personnel, remerciements et album photo
 | ================================================================== */
.ticket .ticket-personal {
    display: inline-block; margin-top: 14px; padding: 6px 14px; border: 1px dashed var(--accent-dark); border-radius: 999px;
    font-family: var(--font-title); font-size: .68rem; letter-spacing: .14em; text-transform: uppercase; color: var(--accent-dark) !important;
}
.thanks-card .btn-primary { display: inline-flex; margin-top: 22px; text-decoration: none; }
.album-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; margin-top: 18px; }
.album-grid a { display: block; aspect-ratio: 1; overflow: hidden; border-radius: 8px; background: var(--paper-2); }
.album-grid img { width: 100%; height: 100%; object-fit: cover; }
.album-form { margin-top: 20px; }
.album-pick { position: relative; display: flex; align-items: center; justify-content: center; min-height: 64px; padding: 14px; border: 2px dashed var(--line); border-radius: 14px; color: var(--accent-dark); font-weight: 600; cursor: pointer; }
.album-pick input { position: absolute; width: 1px; height: 1px; opacity: 0; }
.album .btn-primary { margin-top: 14px; }

/* ==================================================================
 | Bénédiction vocale et jeu des mariés
 | ================================================================== */
.voice .is-hidden, .quiz .is-hidden { display: none !important; }
.voice audio { display: block; width: 100%; margin-top: 16px; }
.voice-form { margin-top: 22px; }
.voice-recorder { display: flex; flex-direction: column; align-items: center; }
.voice-mic {
    display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px;
    width: 128px; height: 128px; border: 0; border-radius: 50%;
    background: radial-gradient(circle at 35% 30%, var(--accent-light), var(--accent) 55%, var(--accent-dark));
    color: var(--seal-ink); font-family: var(--font-title); font-size: .68rem; font-weight: 700; letter-spacing: .14em; text-transform: uppercase;
    cursor: pointer; box-shadow: 0 18px 34px -16px rgba(0,0,0,.65), inset 0 1px 0 rgba(255,255,255,.35);
}
.voice-mic svg { width: 34px; height: 34px; }
.voice-mic.is-recording { background: radial-gradient(circle at 35% 30%, #E6806A, #B5432C 60%, #8F3F26); color: #fff; animation: voicePulse 1.4s ease-in-out infinite; }
.voice-mic:disabled { opacity: .55; cursor: default; }
@keyframes voicePulse { 0%, 100% { box-shadow: 0 0 0 0 rgba(181,67,44,.45); } 50% { box-shadow: 0 0 0 18px rgba(181,67,44,0); } }
.voice-timer { margin-top: 14px; font-family: var(--font-title); font-size: 1.05rem; letter-spacing: .12em; color: var(--ink) !important; }
.voice-preview { width: 100%; }

.quiz-live { margin-top: 22px; min-height: 120px; }
.quiz-wait { font-family: var(--font-title); font-size: 1.15rem; color: var(--ink) !important; animation: pulse 2.4s ease-in-out infinite; }
.quiz-progress { font-family: var(--font-title); font-size: .72rem; letter-spacing: .18em; text-transform: uppercase; color: var(--accent-dark) !important; }
.quiz-question { margin: 8px 0 0; font-family: var(--font-title); font-size: 1.25rem; line-height: 1.4; color: var(--ink) !important; }
.quiz-timer { height: 6px; margin: 18px 0 4px; overflow: hidden; border-radius: 999px; background: var(--paper-2); }
.quiz-timer i { display: block; height: 100%; width: 100%; border-radius: inherit; background: linear-gradient(90deg, var(--accent-dark), var(--accent-light)); }
.quiz-choices { display: grid; gap: 10px; margin-top: 16px; }
.quiz-choice {
    display: flex; align-items: center; gap: 14px; width: 100%; min-height: 60px; padding: 12px 16px;
    border: 0; border-radius: 14px; color: #fff; font: inherit; font-size: 1.02rem; font-weight: 600; text-align: left;
    cursor: pointer; box-shadow: 0 10px 20px -14px rgba(0,0,0,.7); transition: transform .15s ease, opacity .2s ease;
}
.quiz-choice:active { transform: scale(.98); }
.quiz-choice:disabled { cursor: default; opacity: .4; }
.quiz-choice.is-picked { opacity: 1; outline: 3px solid var(--ink); outline-offset: 2px; }
.quiz-letter { display: inline-flex; flex: none; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 50%; background: rgba(255,255,255,.22); font-family: var(--font-title); font-size: .85rem; }
/* Mêmes couleurs que sur le grand écran, pour s'y retrouver d'un coup d'œil. */
.quiz-choice--0 { background: #A8803A; }
.quiz-choice--1 { background: #4F6F5E; }
.quiz-choice--2 { background: #9A4E37; }
.quiz-choice--3 { background: #34405A; }
.quiz-sent { margin-top: 16px; font-weight: 600; color: var(--accent-dark) !important; }
.quiz-verdict { font-family: var(--font-title); font-size: 1.35rem; }
.quiz-verdict.is-right { color: #3F6B52 !important; }
.quiz-verdict.is-wrong { color: #8F3F26 !important; }
.quiz-score { margin-top: 14px; font-family: var(--font-title); font-size: 1.6rem; color: var(--ink) !important; }
.quiz-rank { margin-top: 4px; font-family: var(--font-title); font-size: .8rem; letter-spacing: .18em; text-transform: uppercase; color: var(--accent-dark) !important; }
