{{--
    Gabarit « arcade » (Baraka) : l'élégance des palais et des mosquées.
    Porte en arc brisé qui s'ouvre sur la lumière, arc tracé autour des
    prénoms, cartes coiffées d'un arc, compte à rebours en octogones,
    étoiles à huit branches. Tout est symétrique.
--}}
.s-arcade { --octagon: polygon(29% 0, 71% 0, 100% 29%, 100% 71%, 71% 100%, 29% 100%, 0 71%, 0 29%); }

/* ---------- Ouverture : la porte ---------- */
.arc-greeting { font-family: var(--font-title); font-size: 1.9rem; line-height: 1.3; color: var(--accent-2); }
.open-arcade .guest-name { margin-bottom: 30px; }
.arc-gate {
    position: relative; width: min(64vw, 240px); aspect-ratio: 300 / 440; padding: 0; border: 0; background: none; cursor: pointer;
    perspective: 900px; color: var(--accent); -webkit-tap-highlight-color: transparent;
    -webkit-mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 300 440' preserveAspectRatio='none'%3E%3Cpath d='M0 440V172Q0 68 150 0Q300 68 300 172V440Z'/%3E%3C/svg%3E") center / 100% 100% no-repeat;
            mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 300 440' preserveAspectRatio='none'%3E%3Cpath d='M0 440V172Q0 68 150 0Q300 68 300 172V440Z'/%3E%3C/svg%3E") center / 100% 100% no-repeat;
}
.arc-gate:focus-visible { outline: 3px solid var(--accent); }
.arc-light { position: absolute; inset: 0; background: radial-gradient(ellipse at 50% 70%, #FFFDF4 0%, var(--accent-light, #F4E3B5) 45%, var(--accent) 100%); }
.arc-leaf {
    position: absolute; top: 0; bottom: 0; width: 50%;
    background: var(--pattern), linear-gradient(180deg, var(--accent-3, var(--accent-2)), var(--accent-2));
    background-size: 46px 46px, auto;
    transition: transform 1.3s cubic-bezier(.6,0,.2,1) .15s;
}
.arc-leaf::after { content: ''; position: absolute; inset: 14px 12px; border: 1px solid rgba(255,255,255,.35); border-radius: 50% 50% 0 0 / 22% 22% 0 0; }
.arc-leaf--left { left: 0; transform-origin: left center; box-shadow: inset -2px 0 0 var(--accent); }
.arc-leaf--right { right: 0; transform-origin: right center; box-shadow: inset 2px 0 0 var(--accent); }
.arc-gate.is-open .arc-leaf--left { transform: rotateY(-105deg); }
.arc-gate.is-open .arc-leaf--right { transform: rotateY(105deg); }
.arc-outline { position: absolute; inset: 0; width: 100%; height: 100%; }
.arc-gate.is-open .arc-outline path:last-child { opacity: 0; transition: opacity .2s; }
.arc-knocker {
    position: absolute; left: 50%; top: 56%; width: 64px; height: 64px; margin: -32px 0 0 -32px;
    display: grid; place-items: center; background: var(--seal); color: var(--seal-ink); clip-path: var(--octagon);
    transition: opacity .3s, scale .3s; animation: arcGlow 2.6s ease-in-out infinite;
}
.arc-knocker span { font-family: var(--font-script); font-size: 1.4rem; }
.arc-gate.is-open .arc-knocker { opacity: 0; scale: 1.4; animation: none; }
@keyframes arcGlow { 50% { scale: 1.07; } }

/* ---------- Annonce : l'arc brisé ---------- */
.hero--arcade { padding: 56px 18px 96px; }
.arc-frame { position: relative; width: min(100%, 380px); padding: 150px 40px 64px; }
.hero--arcade .families { font-size: .86rem; letter-spacing: .1em; text-wrap: balance; }
.arc-shape { position: absolute; inset: 0; width: 100%; height: 100%; color: var(--accent); }
.arc-star { position: absolute; left: 50%; top: -6px; width: 40px; height: 40px; margin-left: -20px; color: var(--accent); }
.js .arc-star { scale: 0; rotate: -90deg; transition: scale .8s cubic-bezier(.3,1.6,.5,1) 1.4s, rotate 1.2s ease 1.4s; }
.js .hero.is-in .arc-star { scale: 1; rotate: 0deg; }
.arc-content { position: relative; }
.arc-blessing { font-family: var(--font-title); font-size: 1.6rem; line-height: 1.4; color: var(--accent-2); }
.hero--arcade .names { font-size: clamp(3.2rem, 15vw, 4.6rem); color: var(--title); }
.arc-tiles {
    position: absolute; left: 24px; right: 24px; bottom: 4px; height: 18px;
    background: var(--band); background-repeat: repeat-x; background-size: auto 100%;
}
.js .arc-tiles { scale: 0 1; transition: scale 1.2s cubic-bezier(.6,.1,.2,1) .6s; }
.js .hero.is-in .arc-tiles { scale: 1 1; }

/* ---------- Cartes coiffées d'un arc ---------- */
.s-arcade .paper { padding-top: 76px; border-radius: 50% 50% 6px 6px / 96px 96px 6px 6px; }
.s-arcade .paper::before { border-radius: 50% 50% 3px 3px / 88px 88px 3px 3px; }
.s-arcade .paper > .band { top: auto; bottom: 0; height: 10px; border-radius: 0 0 6px 6px; }
.s-arcade .paper::after { content: ''; position: absolute; left: 50%; top: 30px; width: 22px; height: 22px; margin-left: -11px; background: var(--accent); clip-path: polygon(50% 0, 63% 21%, 85% 15%, 79% 37%, 100% 50%, 79% 63%, 85% 85%, 63% 79%, 50% 100%, 37% 79%, 15% 85%, 21% 63%, 0 50%, 21% 37%, 15% 15%, 37% 21%); }

/* ---------- Compte à rebours : octogones ---------- */
.s-arcade .cd-tile { aspect-ratio: 1; border: 0; border-radius: 0; clip-path: var(--octagon); background: var(--accent); box-shadow: none; animation: none; }
.s-arcade .cd-tile::before { inset: 2px; border-radius: 0; clip-path: var(--octagon); background: linear-gradient(180deg, var(--paper), var(--paper-2)); }
.s-arcade .cd-tile::after { display: none; }
.s-arcade .cd-unit--seconds .cd-tile { animation: none; }
.s-arcade .cd-unit--seconds .cd-num { animation: shimmer 7s linear infinite, arcBeat 1s ease-in-out infinite; }
@keyframes arcBeat { 50% { scale: 1.08; } }

/* ---------- Programme ---------- */
.s-arcade .event-dot { border: 0; border-radius: 0; clip-path: var(--octagon); background: var(--accent); color: var(--paper); box-shadow: none; }
.s-arcade .event-card { border-top: 4px solid var(--accent); }
.s-arcade .timeline-line span { box-shadow: none; }

/* ---------- Divers ---------- */
.s-arcade .note { border-radius: 40% 40% 6px 6px / 40px 40px 6px 6px; padding-top: 30px; text-align: center; }
.s-arcade .ticket .ticket-qr { border-radius: 50% 50% 10px 10px / 30px 30px 10px 10px; padding-top: 26px; }
