{{--
    Gabarit « affiche » (Wax Ankara, Lomé Tropical) : la fête. Grands
    caractères, blocs de couleur francs, cartes façon autocollant aux angles
    nets et ombre décalée, mouvements qui rebondissent, confettis.
--}}
.s-affiche { --hard: 6px 6px 0 var(--accent-2); --border: 2.5px solid var(--ink); }
.s-affiche .names .name, .s-affiche .names .amp { animation: none; }

/* ---------- Ouverture : le pagne qui se déroule ---------- */
.js .open-affiche { padding: 20px; background: var(--bg); overflow: hidden; }
.aff-cloth { position: absolute; inset: 0; display: flex; flex-direction: column; }
.aff-cloth span {
    flex: 1; background: var(--band); background-repeat: repeat-x; background-size: auto 100%;
    transition: transform .9s cubic-bezier(.7,0,.3,1); transition-delay: calc(var(--i) * 45ms);
}
.aff-cloth span:nth-child(even) { background-position: 18px 0; }
.open-affiche.is-opening .aff-cloth span { transform: translateX(-105%); }
.open-affiche.is-opening .aff-cloth span:nth-child(even) { transform: translateX(105%); }
.aff-card {
    position: relative; z-index: 2; width: min(100%, 340px); padding: 30px 24px 28px;
    border: var(--border); background: var(--paper); color: var(--ink); text-align: center;
    box-shadow: 10px 10px 0 var(--accent-2); transform: rotate(-2deg);
    animation: affDrop .8s cubic-bezier(.3,1.5,.5,1) backwards .1s;
    transition: transform .5s cubic-bezier(.5,-0.4,.7,0), opacity .5s;
}
.open-affiche.is-opening .aff-card { transform: rotate(8deg) scale(.6) translateY(40vh); opacity: 0; }
.aff-greeting { font-family: var(--font-script); font-size: 2.2rem; line-height: 1; color: var(--accent); }
.open-affiche .for { margin-top: 10px; font-size: .9rem; color: var(--ink-soft); }
.aff-guest { margin: 6px 0 22px; font-family: var(--font-title); font-weight: 700; font-synthesis: none; line-height: 1; text-transform: uppercase; color: var(--title); --fit-max: 3rem; --fit-min: 1.6rem; --fit-k: 0.8; }
.aff-open {
    display: inline-flex; align-items: center; gap: 12px; min-height: 56px; padding: 6px 22px 6px 6px;
    border: var(--border); border-radius: 999px; background: var(--accent); color: var(--seal-ink);
    font-family: var(--font-title); font-weight: 700; font-synthesis: none; font-size: .95rem; letter-spacing: .12em; text-transform: uppercase;
    box-shadow: 4px 4px 0 var(--ink); cursor: pointer; animation: affWiggle 2.6s ease-in-out infinite 1s;
}
.aff-open:active { transform: translate(3px, 3px); box-shadow: 1px 1px 0 var(--ink); }
.aff-open-initials { display: grid; place-items: center; width: 44px; height: 44px; border-radius: 50%; background: var(--paper); color: var(--accent-2); font-size: .72rem; letter-spacing: 0; }
.open-affiche .hint { position: relative; z-index: 2; margin-top: 30px; padding: 6px 14px; background: var(--ink); color: var(--paper); }
@keyframes affDrop { from { opacity: 0; transform: rotate(-12deg) translateY(-60px) scale(.8); } }
@keyframes affWiggle { 0%, 80%, 100% { transform: rotate(0); } 85% { transform: rotate(-4deg); } 90% { transform: rotate(4deg); } 95% { transform: rotate(-2deg); } }

/* ---------- Annonce : l'affiche ---------- */
.hero--affiche { padding: 64px 18px 96px; }
.aff-sun, .aff-moon { position: absolute; border-radius: 50%; pointer-events: none; }
.aff-sun { top: -70px; right: -80px; width: 280px; height: 280px; background: radial-gradient(circle, var(--accent-light) 0 54%, transparent 55%), repeating-conic-gradient(var(--accent-light) 0 6deg, transparent 6deg 18deg); opacity: .9; animation: spin 60s linear infinite; }
.aff-moon { bottom: -50px; left: -70px; width: 150px; height: 150px; background: var(--accent-3, var(--accent-2)); opacity: .9; }
.aff-strip { position: absolute; left: -10%; right: -10%; top: 62%; height: 40px; background: var(--band); background-repeat: repeat-x; background-size: auto 100%; transform: rotate(-7deg); box-shadow: 0 6px 0 rgba(0,0,0,.08); }
.js .aff-sun, .js .aff-moon, .js .aff-strip { opacity: 0; transform: scale(.4); transition: opacity .6s, transform 1s cubic-bezier(.3,1.5,.5,1); }
.js .aff-strip { transform: rotate(-7deg) scaleX(0); }
.js body.is-revealed .aff-sun, .js body.is-revealed .aff-moon { opacity: .9; transform: none; }
.js body.is-revealed .aff-strip { opacity: 1; transform: rotate(-7deg); transition-delay: .5s; }
.aff-poster { position: relative; z-index: 1; width: min(100%, 30rem); text-align: center; }
.aff-tag { display: inline-block; padding: 6px 14px; background: var(--ink); color: var(--paper); font-family: var(--font-title); font-weight: 700; font-synthesis: none; font-size: .78rem; letter-spacing: .16em; text-transform: uppercase; rotate: -3deg; }
.aff-names { margin: 18px 0 0; line-height: .86; }
.aff-names .name { display: block; font-family: var(--font-title); font-weight: 700; font-synthesis: none; text-transform: uppercase; letter-spacing: -.01em; --fit-min: 2.4rem; --fit-max: 5.6rem; --fit-k: 1.25; }
.aff-names .name:first-child { color: var(--title); text-shadow: 4px 4px 0 var(--accent-light); }
.aff-names .name:last-child { color: var(--accent); text-shadow: 4px 4px 0 var(--accent-2); }
.aff-names .amp { display: inline-block; margin: 2px 0; font-size: clamp(2.6rem, 13vw, 4rem); line-height: 1; color: var(--accent-2); rotate: -10deg; }
.aff-sticker {
    display: inline-flex; flex-direction: column; align-items: center; justify-content: center;
    width: 128px; height: 128px; margin-top: 22px; border: var(--border); border-radius: 50%;
    background: var(--accent-light); color: var(--ink); rotate: 8deg; box-shadow: 5px 5px 0 var(--ink);
    font-family: var(--font-title); font-synthesis: none; line-height: 1.05; text-transform: uppercase;
}
.aff-sticker strong { font-size: 2.6rem; font-weight: 700; line-height: .9; }
.aff-sticker span { font-size: .72rem; font-weight: 700; letter-spacing: .12em; }
.js body.is-revealed .hero-lines > .aff-sticker { animation: affStamp .7s cubic-bezier(.3,1.6,.5,1) both 1s; }
@keyframes affStamp { from { opacity: 0; rotate: -30deg; scale: 2.2; } to { opacity: 1; rotate: 8deg; scale: 1; } }
.aff-when { max-width: 19rem; margin: 22px auto 0; font-size: 1rem; font-weight: 500; color: var(--on-bg); text-wrap: balance; }
.hero--affiche .place { display: inline-block; margin-top: 10px; padding: 4px 12px; border: 2px solid var(--on-bg); font-weight: 700; letter-spacing: .2em; color: var(--on-bg); }
.hero--affiche .scroll-cue { color: var(--on-bg); font-weight: 700; }

/* ---------- Cartes : autocollants ---------- */
.s-affiche .paper { border: var(--border); border-radius: 0; box-shadow: var(--hard); }
.s-affiche .paper::before { display: none; }
.s-affiche .paper > .band { height: 16px; border-radius: 0; border-bottom: var(--border); }
.s-affiche .paper h2, .s-affiche .section-title { font-family: var(--font-title); font-weight: 700; font-synthesis: none; text-transform: uppercase; letter-spacing: 0; }
.s-affiche .section-title { display: inline; padding: 0 10px; font-size: clamp(2rem, 10vw, 2.8rem); line-height: 1.35; background: linear-gradient(transparent 58%, rgba(var(--accent-rgb), .35) 58%); -webkit-box-decoration-break: clone; box-decoration-break: clone; }
.s-affiche .paper h2 { font-size: 1.6rem; }
.s-affiche .eyebrow { font-weight: 700; font-synthesis: none; letter-spacing: .2em; }
.s-affiche .divider { display: none; }
.s-affiche .section-head::after, .s-affiche .paper > h2::after { content: ''; display: block; width: 72px; height: 10px; margin: 14px auto 18px; background: var(--band); background-repeat: repeat-x; background-size: auto 100%; }
.s-affiche .welcome .guest, .s-affiche .welcome .sign { color: var(--accent); }
.s-affiche .welcome .guest { font-family: var(--font-title); font-weight: 700; font-synthesis: none; text-transform: uppercase; font-size: clamp(1.9rem, 9vw, 2.6rem); }
.s-affiche .welcome .guest + .divider + .message, .s-affiche .welcome .guest + .divider { margin-top: 14px; }

/* ---------- Compte à rebours : blocs de couleur ---------- */
.s-affiche .cd-tile { border: var(--border); border-radius: 0; background: var(--accent); box-shadow: 4px 4px 0 var(--ink); animation: none; }
.s-affiche .cd-unit:nth-child(2) .cd-tile { background: var(--accent-2); }
.s-affiche .cd-unit:nth-child(3) .cd-tile { background: var(--accent-3, var(--accent)); }
.s-affiche .cd-unit:nth-child(4) .cd-tile { background: var(--accent-light); }
.s-affiche .cd-tile::before, .s-affiche .cd-tile::after { display: none; }
.s-affiche .cd-num { background: none; color: #fff; -webkit-text-fill-color: #fff; font-weight: 700; font-synthesis: none; animation: none; }
.s-affiche .cd-unit:nth-child(4) .cd-num { color: var(--ink); -webkit-text-fill-color: var(--ink); }
.s-affiche .cd-num.is-rolling { animation: affPop .45s cubic-bezier(.3,1.8,.5,1); }
.s-affiche .cd-unit--seconds .cd-tile { animation: none; }
.s-affiche .cd-lbl { font-weight: 700; color: var(--on-bg); }
.s-affiche .cd-date { font-weight: 700; font-synthesis: none; }
.js .s-affiche .countdown .cd-unit { transform: translateY(40px) rotate(-8deg); }
.js .s-affiche .countdown.is-in .cd-unit { transform: none; }
.js .s-affiche .countdown.is-in .cd-unit:nth-child(odd) { transform: rotate(-3deg); }
.js .s-affiche .countdown.is-in .cd-unit:nth-child(even) { transform: rotate(3deg); }
@keyframes affPop { from { transform: scale(1.5); } }

/* ---------- Programme : billets de fête ---------- */
.s-affiche .timeline { padding-left: 0; }
.s-affiche .timeline-line { display: none; }
.s-affiche .event { margin-bottom: 26px; }
.s-affiche .event-dot { left: auto; right: -8px; top: -14px; z-index: 2; width: 52px; height: 52px; border: var(--border); background: var(--accent-light); color: var(--ink); box-shadow: none; transform: rotate(12deg); }
.s-affiche .event-card { padding: 0; border: var(--border); border-radius: 0; box-shadow: var(--hard); text-align: left; overflow: hidden; }
.s-affiche .event-card::before { display: none; }
.s-affiche .event-card > :not(.event-when):not(.event-time) { margin-left: 18px; margin-right: 18px; }
.s-affiche .event-when, .s-affiche .event-time { margin: 0; padding: 0 18px; background: var(--accent); color: var(--seal-ink); }
.s-affiche .event-when { padding-top: 14px; font-weight: 700; }
.s-affiche .event-time { padding-bottom: 12px; margin-bottom: 12px; font-weight: 700; font-synthesis: none; border-bottom: var(--border); }
.s-affiche .event:nth-child(odd) .event-when, .s-affiche .event:nth-child(odd) .event-time { background: var(--accent-2); }
.s-affiche .event-actions { margin-bottom: 18px; }
.s-affiche .event-actions a { border: 2px solid var(--ink); border-radius: 0; color: var(--ink); font-weight: 700; }
.s-affiche .event-card .dress { border-radius: 0; border-left: 4px solid var(--accent); }

/* ---------- Boutons, choix, livre d'or ---------- */
.s-affiche .btn-primary, .s-affiche .fab-reply { border: var(--border); border-radius: 0; background: var(--accent); box-shadow: 4px 4px 0 var(--ink); }
.s-affiche .btn-primary::after { display: none; }
.s-affiche .btn-primary:active, .s-affiche .fab-reply:active { transform: translate(3px, 3px); box-shadow: 1px 1px 0 var(--ink); }
.s-affiche .choice > span, .s-affiche textarea, .s-affiche .event-check, .s-affiche .companion-names input, .s-affiche .gift-amount input { border: 2px solid var(--ink); border-radius: 0; }
.s-affiche .choice input:checked + span { background: var(--accent-light); border-color: var(--ink); box-shadow: 4px 4px 0 var(--ink); }
.s-affiche .note { border: var(--border); border-radius: 0; background: var(--paper); box-shadow: 4px 4px 0 var(--accent); }
.s-affiche .note blockquote { color: var(--ink); }
.s-affiche .note:nth-child(odd) { transform: rotate(-2deg); }
.s-affiche .note:nth-child(even) { transform: rotate(2deg); }
.s-affiche .gold-card { border: var(--border); border-radius: 0; box-shadow: var(--hard); }
.s-affiche .ticket .ticket-qr { border: var(--border); border-radius: 0; box-shadow: 5px 5px 0 var(--accent); }
.s-affiche .footer-names { font-family: var(--font-title); font-weight: 700; font-synthesis: none; text-transform: uppercase; font-size: clamp(2rem, 10vw, 3rem); }
.s-affiche .footer .corner { display: none; }
.s-affiche .scroll-progress { height: 6px; background: var(--band); background-size: auto 100%; }
