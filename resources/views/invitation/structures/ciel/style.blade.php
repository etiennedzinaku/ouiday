{{--
    Gabarit « ciel » (Nuit Royale) : une nuit de fête. Rideau étoilé qui se
    lève, médaillon céleste, étoiles qui scintillent en fond, cartes aux
    angles très doux, compte à rebours en lunes, pluie d'étoiles.
--}}
/* Ciel étoilé en CSS (aucune image) : trois couches de points. */
.s-ciel { --stars:
    radial-gradient(1px 1px at 12% 18%, #fff 50%, transparent 51%),
    radial-gradient(1px 1px at 72% 12%, #fff 50%, transparent 51%),
    radial-gradient(1.5px 1.5px at 38% 42%, rgba(255,255,255,.9) 50%, transparent 51%),
    radial-gradient(1px 1px at 86% 54%, #fff 50%, transparent 51%),
    radial-gradient(1.5px 1.5px at 22% 74%, rgba(255,255,255,.8) 50%, transparent 51%),
    radial-gradient(1px 1px at 58% 86%, #fff 50%, transparent 51%),
    radial-gradient(1px 1px at 94% 90%, rgba(255,255,255,.7) 50%, transparent 51%),
    radial-gradient(1px 1px at 4% 46%, #fff 50%, transparent 51%); }

/* ---------- Ouverture : le rideau de nuit ---------- */
.js .open-ciel { background: radial-gradient(ellipse at 50% 120%, var(--accent-2) 0%, var(--bg) 45%, var(--bg-2) 100%); transition: transform 1.2s cubic-bezier(.7,0,.2,1) .2s, opacity .6s ease .9s, visibility 0s 1.4s; }
.ciel-sky { position: absolute; inset: 0; background: var(--stars); background-size: 240px 240px; animation: cielTwinkle 4s ease-in-out infinite alternate; }
.ciel-sky::after { content: ''; position: absolute; inset: 0; background: var(--stars); background-size: 170px 170px; background-position: 60px 30px; opacity: .6; animation: cielTwinkle 3s ease-in-out infinite alternate-reverse; }
.open-ciel > p { position: relative; }
.open-ciel .guest-name { margin-bottom: 44px; }
.js .open-ciel.is-opening { transform: translateY(-100%); }
.ciel-moon { position: relative; width: 150px; height: 150px; padding: 0; border: 0; background: none; cursor: pointer; -webkit-tap-highlight-color: transparent; }
.ciel-moon:focus-visible { outline: 2px solid var(--accent); outline-offset: 10px; border-radius: 50%; }
.ciel-moon-halo { position: absolute; inset: -30px; border-radius: 50%; background: radial-gradient(circle, rgba(var(--accent-rgb), .35) 0%, rgba(var(--accent-rgb), 0) 65%); animation: pulse 3s ease-in-out infinite; }
.ciel-moon-disc {
    position: absolute; inset: 0; display: grid; place-items: center; border-radius: 50%;
    background: radial-gradient(circle at 34% 30%, #FFF8E4 0%, var(--accent-light) 40%, var(--accent) 100%);
    box-shadow: inset -14px -10px 0 rgba(0,0,0,.12), 0 0 40px rgba(var(--accent-rgb), .55);
    color: var(--bg-2); transition: transform .8s cubic-bezier(.3,1.4,.5,1), box-shadow .8s;
}
.ciel-moon-disc .script { font-size: 2.6rem; }
.ciel-moon.is-open .ciel-moon-disc { transform: scale(1.18); box-shadow: inset 0 0 0 rgba(0,0,0,0), 0 0 120px 40px rgba(var(--accent-rgb), .7); }
.open-ciel .hint { position: relative; }
@keyframes cielTwinkle { from { opacity: .45; } to { opacity: 1; } }

/* ---------- Annonce : le médaillon céleste ---------- */
.hero--ciel { padding: 60px 16px 110px; }
.ciel-constellation { width: min(92%, 380px); height: auto; margin-bottom: -6px; color: var(--accent-light); opacity: .85; }
.ciel-medallion { position: relative; display: grid; place-items: center; width: min(96vw, 420px); aspect-ratio: 1; }
.ciel-ring { position: absolute; inset: 0; width: 100%; height: 100%; color: var(--accent); }
.ciel-ring circle:nth-child(2) { transform-origin: 200px 200px; animation: spin 90s linear infinite; opacity: .8; }
.ciel-content { position: relative; padding: 0 44px; }
.ciel-crescent { width: 26px; height: 26px; margin: 0 auto 4px; color: var(--accent-light); filter: drop-shadow(0 0 8px rgba(var(--accent-rgb), .8)); }
.hero--ciel .names { margin-top: 2px; font-size: clamp(2.4rem, 11vw, 3.5rem); }
.hero--ciel .names .amp { line-height: .7; }
.hero--ciel .families { font-size: .85rem; }
.hero--ciel .date { margin-top: 8px; font-size: .92rem; }
.hero--ciel .place { margin-top: 4px; }
.ciel-intro { position: relative; max-width: 18rem; margin-top: 18px; font-style: italic; color: var(--muted-on-bg); text-wrap: balance; }
.js .ciel-intro { opacity: 0; transition: opacity 1.2s ease 1.6s; }
.js body.is-revealed .ciel-intro { opacity: 1; }
.js .ciel-medallion { scale: .7; opacity: 0; transition: scale 1.6s cubic-bezier(.2,.8,.2,1), opacity 1.2s; }
.js body.is-revealed .ciel-medallion { scale: 1; opacity: 1; }

/* ---------- Cartes : douces, une étoile au sommet ---------- */
.s-ciel .paper { border-radius: 28px; box-shadow: 0 0 0 1px rgba(var(--accent-rgb), .35), 0 30px 70px -30px rgba(0,0,0,.9), 0 0 60px -20px rgba(var(--accent-rgb), .35); }
.s-ciel .paper::before { border-radius: 20px; }
.s-ciel .paper > .band { display: none; }
.s-ciel .paper::after { content: '✦'; position: absolute; top: -15px; left: 50%; width: 30px; height: 30px; margin-left: -15px; display: grid; place-items: center; border-radius: 50%; background: var(--bg-2); color: var(--accent-light); font-size: .95rem; box-shadow: 0 0 0 1px var(--accent); }
.s-ciel .event-card { border-radius: 20px; }
.s-ciel .note { border-radius: 18px; }

/* ---------- Compte à rebours : quatre lunes ---------- */
.s-ciel .cd-tile { aspect-ratio: 1; border-radius: 50%; background: radial-gradient(circle at 35% 30%, rgba(255,255,255,.12), rgba(255,255,255,0) 60%), var(--bg-2); border: 1px solid rgba(var(--accent-rgb), .6); box-shadow: 0 0 24px -6px rgba(var(--accent-rgb), .55), inset 0 0 18px rgba(0,0,0,.6); animation: none; }
.s-ciel .cd-tile::before { display: none; }
.s-ciel .cd-tile::after { border-radius: 50%; }
.s-ciel .cd-num { font-size: clamp(1.5rem, 7.4vw, 2.2rem); }
.s-ciel .cd-unit--seconds .cd-tile { animation: cielGlow 1s ease-in-out infinite; }
@keyframes cielGlow { 50% { box-shadow: 0 0 34px 0 rgba(var(--accent-rgb), .8), inset 0 0 18px rgba(0,0,0,.6); } }

/* ---------- Programme : une ligne d'étoiles ---------- */
.s-ciel .timeline-line { width: 4px; left: 20px; background: radial-gradient(circle, rgba(var(--accent-rgb), .35) 1.2px, transparent 1.6px) 0 0 / 4px 12px repeat-y; }
.s-ciel .timeline-line span { background: radial-gradient(circle, var(--accent-light) 1.4px, transparent 1.8px) 0 0 / 4px 12px repeat-y; box-shadow: none; filter: drop-shadow(0 0 4px var(--accent)); }
.s-ciel .event-dot { border-color: rgba(var(--accent-rgb), .7); background: var(--bg-2); color: var(--accent-light); box-shadow: 0 0 0 5px var(--bg), 0 0 24px rgba(var(--accent-rgb), .6); }

/* ---------- Boutons ---------- */
.s-ciel .btn-primary, .s-ciel .fab-reply { box-shadow: 0 0 30px -6px rgba(var(--accent-rgb), .8), 0 12px 24px -12px rgba(0,0,0,.6); }
