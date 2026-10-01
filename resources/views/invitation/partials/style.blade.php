{{--
    Mise en page commune à toutes les invitations, quel que soit le thème.
    Uniquement des variables CSS (définies par le thème) : aucun code
    spécifique à un couple. CSS en ligne = zéro requête supplémentaire en 3G.
--}}
*, *::before, *::after { box-sizing: border-box; }
html { -webkit-text-size-adjust: 100%; }
body {
    margin: 0;
    min-height: 100vh;
    background: var(--pattern), radial-gradient(ellipse at top, var(--bg) 0%, var(--bg-2) 70%);
    background-color: var(--bg-2);
    color: var(--on-bg);
    font-family: var(--font-body);
    font-size: 17px;
    line-height: 1.65;
    -webkit-font-smoothing: antialiased;
}
img { max-width: 100%; display: block; }
a { color: inherit; }
.sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }

/* Bande décorative (motif du thème). */
.band { height: 14px; background: var(--band); }

/* Colonne principale : lisible sur mobile, centrée sur grand écran. */
.wrap { width: 100%; max-width: 36rem; margin: 0 auto; padding: 0 20px; }

.eyebrow {
    font-family: var(--font-title);
    font-size: .72rem;
    letter-spacing: .28em;
    text-transform: uppercase;
    color: var(--accent);
}
.divider { display: block; width: 210px; max-width: 70%; height: 22px; margin: 22px auto; color: var(--accent); }
.script { font-family: var(--font-script); font-weight: 400; line-height: 1.1; }
.title { font-family: var(--font-title); font-weight: 500; letter-spacing: .06em; }

/* ------------------------------------------------------------------
 | Écran d'enveloppe (affiché seulement si JavaScript est actif)
 | ------------------------------------------------------------------ */
.envelope-screen { display: none; }
.js .envelope-screen {
    position: fixed; inset: 0; z-index: 50;
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    padding: 24px; text-align: center;
    background: var(--pattern), radial-gradient(ellipse at center, var(--bg) 0%, var(--bg-2) 80%);
    background-color: var(--bg-2);
    transition: opacity .7s ease, visibility .7s;
}
.js .envelope-screen.is-gone { opacity: 0; visibility: hidden; }
.js body.is-locked { overflow: hidden; }

.envelope-screen .for { margin: 0; font-size: .95rem; color: var(--muted-on-bg); }
.envelope-screen .guest-name { margin: 2px 0 clamp(64px, 12vh, 110px); font-size: clamp(2.6rem, 11vw, 3.6rem); color: var(--accent-light); }

.envelope {
    position: relative;
    width: min(84vw, 340px);
    aspect-ratio: 7 / 5;
    padding: 0; border: 0; background: none; cursor: pointer;
    perspective: 1200px;
    -webkit-tap-highlight-color: transparent;
    animation: float 3.2s ease-in-out infinite;
}
.envelope:focus-visible { outline: 2px solid var(--accent); outline-offset: 8px; border-radius: 8px; }
.env-back { position: absolute; inset: 0; border-radius: 6px; background: var(--env-inside); box-shadow: 0 30px 50px -20px rgba(0,0,0,.6); }
.env-letter {
    position: absolute; left: 6%; right: 6%; top: 8%; bottom: 6%;
    z-index: 2;
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    border-radius: 4px; background: var(--paper); color: var(--ink);
    box-shadow: 0 2px 6px rgba(0,0,0,.15);
    transition: transform 1s cubic-bezier(.2,.8,.2,1) .9s;
}
.env-letter .script { font-size: 2.1rem; color: var(--accent-dark); }
.env-letter small { font-family: var(--font-title); font-size: .6rem; letter-spacing: .25em; color: var(--ink-soft); }
.env-front {
    position: absolute; inset: 0; z-index: 3;
    border-radius: 6px;
    background: linear-gradient(160deg, var(--env) 0%, var(--env-dark) 100%);
    clip-path: polygon(0 0, 50% 54%, 100% 0, 100% 100%, 0 100%);
}
.env-flap {
    position: absolute; left: 0; right: 0; top: 0; height: 58%;
    z-index: 4;
    transform-origin: top center;
    transition: transform .8s cubic-bezier(.4,0,.2,1) .25s, z-index 0s .65s;
}
.env-flap-inner {
    position: absolute; inset: 0;
    background: linear-gradient(180deg, var(--env-dark) 0%, var(--env) 100%);
    clip-path: polygon(0 0, 100% 0, 50% 100%);
    filter: drop-shadow(0 4px 6px rgba(0,0,0,.25));
}
.env-seal {
    position: absolute; left: 50%; top: 58%; z-index: 5;
    width: 68px; height: 68px; margin: -34px 0 0 -34px;
    display: flex; align-items: center; justify-content: center;
    border-radius: 50%;
    background: var(--seal);
    color: var(--seal-ink);
    font-family: var(--font-script); font-size: 1.7rem;
    box-shadow: 0 6px 14px rgba(0,0,0,.35), inset 0 -3px 6px rgba(0,0,0,.25), inset 0 2px 4px rgba(255,255,255,.4);
    transition: transform .35s ease, opacity .35s ease;
}
.env-seal::before { content: ''; position: absolute; inset: 6px; border-radius: 50%; border: 1px dashed rgba(58,42,8,.35); }
.envelope-screen .hint {
    margin-top: 34px; font-family: var(--font-title); font-size: .72rem; letter-spacing: .25em; text-transform: uppercase;
    color: var(--accent); animation: pulse 2s ease-in-out infinite;
}

/* Ouverture : le sceau saute, le rabat s'ouvre, la carte sort. */
.envelope.is-open { animation: none; }
.envelope.is-open .env-seal { transform: scale(1.3); opacity: 0; }
.envelope.is-open .env-flap { transform: rotateX(180deg); z-index: 1; }
.envelope.is-open .env-letter { transform: translateY(-52%); }
/* Les textes s'effacent pour laisser la place à la carte qui sort. */
.envelope-screen .for, .envelope-screen .guest-name, .envelope-screen .hint { transition: opacity .5s ease; }
.envelope-screen.is-opening .for,
.envelope-screen.is-opening .guest-name,
.envelope-screen.is-opening .hint { opacity: 0; }

@keyframes float { 50% { transform: translateY(-8px); } }
@keyframes pulse { 50% { opacity: .45; } }
@keyframes rise { from { opacity: 0; transform: translateY(18px); } to { opacity: 1; transform: none; } }

/* ------------------------------------------------------------------
 | En-tête de l'invitation
 | ------------------------------------------------------------------ */
.hero { padding: 56px 0 40px; text-align: center; }
.js .is-revealed .hero > * { animation: rise .9s cubic-bezier(.2,.8,.2,1) both; }
.js .is-revealed .hero > *:nth-child(2) { animation-delay: .1s; }
.js .is-revealed .hero > *:nth-child(3) { animation-delay: .2s; }
.js .is-revealed .hero > *:nth-child(4) { animation-delay: .3s; }
.js .is-revealed .hero > *:nth-child(5) { animation-delay: .4s; }
.js .is-revealed .hero > *:nth-child(6) { animation-delay: .5s; }

.cover {
    width: 230px; height: 290px; margin: 0 auto 34px;
    border-radius: 999px 999px 18px 18px;
    padding: 6px; background: linear-gradient(180deg, var(--accent-light), var(--accent-dark));
}
.cover img { width: 100%; height: 100%; object-fit: cover; border-radius: 999px 999px 14px 14px; }
.hero .intro { margin: 18px 0 0; font-style: italic; color: var(--muted-on-bg); }
.names { margin: 6px 0 4px; font-size: clamp(3.6rem, 17vw, 5.6rem); }
.names .amp { display: block; font-size: .55em; line-height: .8; }
.hero .date { margin: 0; font-size: 1.15rem; color: var(--on-bg); }
.hero .place { margin: 6px 0 0; font-size: .8rem; letter-spacing: .3em; text-transform: uppercase; color: var(--muted-on-bg); }

/* ------------------------------------------------------------------
 | Cartes « papier »
 | ------------------------------------------------------------------ */
.paper {
    position: relative;
    margin: 0 0 28px;
    padding: 40px 26px 36px;
    border-radius: 6px;
    background: var(--paper);
    color: var(--ink);
    text-align: center;
    box-shadow: 0 24px 50px -24px rgba(0,0,0,.6);
}
.paper::before { content: ''; position: absolute; inset: 9px; border: 1px solid var(--line); border-radius: 3px; pointer-events: none; }
.paper .band { position: absolute; left: 0; right: 0; top: 0; border-radius: 6px 6px 0 0; }
.paper h2 { margin: 6px 0 0; font-family: var(--font-title); font-weight: 500; font-size: 1.45rem; letter-spacing: .06em; color: var(--ink); }
.paper .eyebrow { color: var(--accent-dark); }
.paper .divider { color: var(--accent-dark); }
.paper p { color: var(--ink-soft); }

.welcome .guest { margin: 2px 0 4px; font-size: clamp(2.5rem, 12vw, 3.2rem); color: var(--accent-dark); }
.welcome .message { margin: 0; font-size: 1.05rem; line-height: 1.75; color: var(--ink); white-space: pre-line; }
.welcome .sign { margin-top: 22px; font-size: 2rem; color: var(--accent-dark); }

/* ------------------------------------------------------------------
 | Compte à rebours
 | ------------------------------------------------------------------ */
.countdown { padding: 30px 0 46px; text-align: center; }
.countdown .grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-top: 18px; }
.countdown .unit {
    padding: 16px 4px 12px;
    border: 1px solid rgba(217,174,69,.45);
    border-radius: 6px;
    background: rgba(0,0,0,.18);
}
.countdown .num { display: block; font-family: var(--font-title); font-size: clamp(1.7rem, 8vw, 2.3rem); line-height: 1; color: var(--accent-light); font-variant-numeric: tabular-nums; }
.countdown .lbl { display: block; margin-top: 8px; font-size: .62rem; letter-spacing: .2em; text-transform: uppercase; color: var(--muted-on-bg); }
.countdown .done { font-size: 2.6rem; color: var(--accent-light); }

/* ------------------------------------------------------------------
 | Programme
 | ------------------------------------------------------------------ */
.events { margin: 26px 0 0; padding: 0; list-style: none; text-align: left; }
.event { position: relative; padding: 22px 0 22px 64px; border-top: 1px solid var(--line); }
.event:first-child { border-top: 0; padding-top: 6px; }
.event .icon {
    position: absolute; left: 0; top: 24px;
    width: 46px; height: 46px; padding: 11px;
    border-radius: 50%; border: 1px solid var(--line);
    color: var(--accent-dark); background: var(--paper-2);
}
.event:first-child .icon { top: 8px; }
.event .when { margin: 0; font-family: var(--font-title); font-size: .78rem; letter-spacing: .12em; text-transform: uppercase; color: var(--accent-dark); }
.event h3 { margin: 4px 0 6px; font-family: var(--font-body); font-size: 1.3rem; font-weight: 500; color: var(--ink); }
.event .venue { margin: 0; font-weight: 500; color: var(--ink); }
.event .address { margin: 0; font-size: .92rem; }
.event .dress { display: inline-block; margin-top: 10px; padding: 4px 12px; border-radius: 999px; background: var(--paper-2); font-size: .82rem; color: var(--ink-soft); }
.btn-route {
    display: inline-flex; align-items: center; gap: 8px;
    margin-top: 12px; padding: 9px 16px;
    border-radius: 999px; border: 1px solid var(--accent-dark);
    font-family: var(--font-title); font-size: .72rem; letter-spacing: .14em; text-transform: uppercase;
    text-decoration: none; color: var(--accent-dark);
}
.btn-route svg { width: 15px; height: 15px; }
.btn-route:active { background: var(--paper-2); }

/* ------------------------------------------------------------------
 | Notre histoire
 | ------------------------------------------------------------------ */
.story { padding: 20px 0 44px; text-align: center; }
.story h2 { margin: 6px 0 0; font-size: clamp(2.6rem, 12vw, 3.3rem); color: var(--accent-light); }
.story .text { margin-top: 8px; text-align: left; font-style: italic; color: var(--on-bg); }
.story .text p { margin: 0 0 1em; }
.story .text p:first-child::first-letter { float: left; margin: 6px 10px 0 0; font-family: var(--font-title); font-style: normal; font-size: 3.2rem; line-height: .8; color: var(--accent); }

/* ------------------------------------------------------------------
 | Réponse (RSVP)
 | ------------------------------------------------------------------ */
.rsvp form { margin-top: 24px; text-align: left; }
.choices { display: grid; gap: 12px; }
.choice input { position: absolute; opacity: 0; pointer-events: none; }
.choice span {
    display: flex; align-items: center; gap: 14px;
    min-height: 64px; padding: 14px 18px;
    border: 1.5px solid var(--line); border-radius: 12px;
    background: #fff; cursor: pointer;
    font-size: 1.08rem; color: var(--ink);
    transition: border-color .2s, background .2s, transform .1s;
}
.choice span::before {
    content: ''; flex: none; width: 22px; height: 22px; border-radius: 50%;
    border: 1.5px solid var(--line); background: #fff;
    transition: box-shadow .2s, border-color .2s;
}
.choice input:checked + span { border-color: var(--accent-dark); background: var(--paper-2); }
.choice input:checked + span::before { border-color: var(--accent-dark); box-shadow: inset 0 0 0 5px var(--accent-dark); }
.choice input:focus-visible + span { outline: 2px solid var(--accent-dark); outline-offset: 2px; }
.choice span:active { transform: scale(.99); }

.field { margin-top: 22px; }
.field label, .field .label { display: block; margin-bottom: 8px; font-family: var(--font-title); font-size: .72rem; letter-spacing: .16em; text-transform: uppercase; color: var(--ink-soft); }
.field .help { margin: 6px 0 0; font-size: .85rem; }
.stepper { display: flex; align-items: center; gap: 14px; }
.stepper button {
    width: 48px; height: 48px; border-radius: 50%;
    border: 1.5px solid var(--line); background: #fff; color: var(--ink);
    font-size: 1.4rem; line-height: 1; cursor: pointer;
}
.stepper button:disabled { opacity: .35; }
.stepper input {
    width: 64px; height: 48px; border: 0; background: transparent; text-align: center;
    font-family: var(--font-title); font-size: 1.6rem; color: var(--ink);
    -moz-appearance: textfield;
}
.stepper input::-webkit-inner-spin-button, .stepper input::-webkit-outer-spin-button { -webkit-appearance: none; }
textarea {
    width: 100%; min-height: 104px; padding: 14px 16px;
    border: 1.5px solid var(--line); border-radius: 12px; background: #fff;
    font: inherit; font-size: 1rem; color: var(--ink); resize: vertical;
}
textarea:focus { outline: none; border-color: var(--accent-dark); }

.btn-primary {
    display: flex; width: 100%; align-items: center; justify-content: center; gap: 10px;
    margin-top: 26px; min-height: 56px; padding: 14px 22px;
    border: 0; border-radius: 999px;
    background: linear-gradient(180deg, var(--accent-light), var(--accent) 60%, var(--accent-dark));
    color: var(--seal-ink);
    font-family: var(--font-title); font-size: .9rem; font-weight: 700; letter-spacing: .16em; text-transform: uppercase;
    cursor: pointer; box-shadow: 0 10px 22px -10px rgba(0,0,0,.5);
}
.btn-primary:active { transform: translateY(1px); }
.btn-link { margin-top: 18px; border: 0; background: none; font: inherit; color: var(--accent-dark); text-decoration: underline; text-underline-offset: 4px; cursor: pointer; }

.errors { margin: 18px 0 0; padding: 12px 16px; border-radius: 10px; background: #FBE9E4; color: #8F3F26; font-size: .95rem; text-align: left; }
.status { margin-top: 22px; padding: 18px; border-radius: 12px; background: var(--paper-2); color: var(--ink); }
.status strong { color: var(--accent-dark); }
.thanks { margin-top: 8px; }
.thanks .big { margin: 6px 0 8px; font-size: clamp(2.6rem, 12vw, 3.2rem); color: var(--accent-dark); }
.thanks p { margin: 0; color: var(--ink); }
.closed { margin-top: 18px; font-style: italic; }
.js .is-collapsed { display: none; }
[data-companions].is-hidden { display: none; }

/* ------------------------------------------------------------------
 | Pied de page, musique, confettis
 | ------------------------------------------------------------------ */
.footer { padding: 24px 0 60px; text-align: center; }
.footer .script { font-size: 2.6rem; color: var(--accent-light); }
.footer .made { margin-top: 26px; font-size: .75rem; color: var(--muted-on-bg); }
.footer .made a { color: var(--accent); text-decoration: none; }

.music {
    position: fixed; right: 16px; bottom: 16px; z-index: 40;
    display: none; align-items: center; gap: 8px;
    height: 48px; padding: 0 18px 0 14px;
    border: 1px solid rgba(217,174,69,.5); border-radius: 999px;
    background: rgba(7,32,25,.88); color: var(--accent-light);
    font-family: var(--font-title); font-size: .68rem; letter-spacing: .14em; text-transform: uppercase;
    cursor: pointer; backdrop-filter: blur(6px);
}
.js .is-revealed .music { display: inline-flex; }
.music svg { width: 18px; height: 18px; }
.music .pause, .music.is-playing .play { display: none; }
.music.is-playing .pause { display: block; }

.confetti { position: fixed; inset: 0; z-index: 60; pointer-events: none; }

@media (min-width: 640px) {
    body { font-size: 18px; }
    .paper { padding: 48px 44px 42px; }
}

/* Respect du réglage « réduire les animations » du téléphone. */
@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { animation: none !important; transition-duration: .01s !important; transition-delay: 0s !important; }
}
