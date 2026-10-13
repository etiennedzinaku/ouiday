{{--
    Gabarit « tissage » (Royal Kente, Bogolan, Adinkra) : la noblesse des
    étoffes. Cadres rectangulaires bordés de tissu, angles droits, capitales
    gravées, losanges, programme en bandes horizontales, carrés tissés en
    guise de pétales.
--}}
.s-tissage { --weave: 14px; }
.s-tissage .names .name, .s-tissage .names .amp { animation: none; }
/* Tissu : la bande du thème répétée dans les deux sens. */
.tis-panel, .tis-frame, .s-tissage .paper > .band {
    background: var(--band); background-repeat: repeat; background-size: auto var(--weave);
}

/* ---------- Ouverture : deux pans de tissu ---------- */
.js .open-tissage { overflow: hidden; background: var(--bg-2); }
.tis-panel { position: absolute; top: 0; bottom: 0; width: 50.5%; transition: transform 1.1s cubic-bezier(.75,0,.25,1) .25s; --weave: 22px; }
.tis-panel::after { content: ''; position: absolute; inset: 0; background: linear-gradient(90deg, rgba(0,0,0,.28), rgba(0,0,0,0) 40%, rgba(0,0,0,.12)); }
.tis-panel--left { left: 0; box-shadow: inset -3px 0 0 var(--accent); }
.tis-panel--right { right: 0; box-shadow: inset 3px 0 0 var(--accent); }
.tis-panel--right::after { transform: scaleX(-1); }
.open-tissage.is-opening .tis-panel--left { transform: translateX(-102%); }
.open-tissage.is-opening .tis-panel--right { transform: translateX(102%); }
.tis-label {
    position: relative; z-index: 2; width: min(100%, 320px); margin-bottom: 64px; padding: 22px 20px 20px;
    background: var(--paper); color: var(--ink); box-shadow: 0 0 0 4px var(--paper), 0 0 0 5px var(--accent-dark), 0 24px 50px -20px rgba(0,0,0,.7);
    transition: opacity .4s, transform .5s;
}
.open-tissage .woezo { color: var(--accent-dark); }
.open-tissage .for { margin-top: 4px; font-size: .9rem; color: var(--ink-soft); }
.tis-guest { margin-top: 6px; font-family: var(--font-title); font-size: 1.15rem; letter-spacing: .12em; text-transform: uppercase; color: var(--ink); }
.open-tissage.is-opening .tis-label { opacity: 0; transform: translateY(-20px); }
.tis-seal {
    position: relative; z-index: 3; width: 92px; height: 92px; padding: 0; border: 0; cursor: pointer;
    background: var(--seal); color: var(--seal-ink); rotate: 45deg;
    box-shadow: 0 0 0 4px var(--bg-2), 0 0 0 5px var(--accent), 0 14px 30px rgba(0,0,0,.5);
    animation: tisBreath 2.8s ease-in-out infinite; transition: scale .4s cubic-bezier(.5,-0.5,.7,0), opacity .4s;
}
.tis-seal span { display: block; rotate: -45deg; font-family: var(--font-title); font-weight: 700; font-size: 1.15rem; letter-spacing: .08em; }
.tis-seal:focus-visible { outline: 2px solid var(--accent); outline-offset: 10px; }
.tis-seal.is-open { scale: 0; opacity: 0; animation: none; }
.open-tissage .hint { position: relative; z-index: 2; margin-top: 46px; padding: 6px 14px; background: var(--bg-2); }
@keyframes tisBreath { 50% { scale: 1.06; } }

/* ---------- Annonce : le cadre tissé ---------- */
.hero--tissage { padding: 54px 16px 96px; }
.tis-frame { position: relative; width: min(100%, 25rem); padding: 14px; box-shadow: 0 30px 60px -30px rgba(0,0,0,.7); }
.tis-frame .corner { width: 64px; height: 64px; z-index: 2; color: var(--accent); }
.tis-frame .corner--tl { top: 22px; left: 22px; }
.tis-frame .corner--tr { top: 22px; right: 22px; }
.tis-frame .corner--bl { bottom: 22px; left: 22px; }
.tis-frame .corner--br { bottom: 22px; right: 22px; }
.tis-inner { position: relative; padding: 70px 22px 46px; background: var(--pattern), linear-gradient(var(--bg), var(--bg-2)); background-color: var(--bg); box-shadow: inset 0 0 0 1px var(--accent), inset 0 0 0 6px var(--bg), inset 0 0 0 7px rgba(var(--accent-rgb), .5); }
.tis-medal {
    position: absolute; z-index: 3; left: 50%; top: 0; width: 62px; height: 62px; margin: -24px 0 0 -31px;
    display: grid; place-items: center; background: var(--seal); color: var(--seal-ink); rotate: 45deg;
    box-shadow: 0 0 0 3px var(--bg), 0 0 0 4px var(--accent), 0 10px 20px rgba(0,0,0,.4);
}
.tis-medal span { rotate: -45deg; font-family: var(--font-title); font-weight: 700; font-size: .95rem; letter-spacing: .06em; }
.js .tis-medal { scale: 0; transition: scale .7s cubic-bezier(.3,1.6,.5,1) .2s; }
.js body.is-revealed .tis-medal { scale: 1; }
.js .tis-frame { clip-path: inset(50% 0 50% 0); transition: clip-path 1.2s cubic-bezier(.7,0,.2,1); }
.js body.is-revealed .tis-frame { clip-path: inset(-40px -40px -40px -40px); }
.hero--tissage .families { color: var(--on-bg); }
.tis-names { margin: 18px 0 0; line-height: 1; }
.tis-names .name { display: block; font-family: var(--font-title); font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: var(--title); --fit-min: 2rem; --fit-max: 3.6rem; --fit-k: .82; }
.tis-names .amp { display: flex; align-items: center; justify-content: center; gap: 14px; margin: 4px 0; font-size: 2.4rem; color: var(--accent); }
.tis-names .amp::before, .tis-names .amp::after { content: ''; width: 46px; height: 1px; background: currentColor; }
.hero--tissage .intro { margin-top: 16px; }
.tis-date { display: flex; align-items: center; justify-content: center; gap: 12px; margin-top: 22px; font-family: var(--font-title); font-size: 1.7rem; letter-spacing: .12em; color: var(--title); }
.tis-date i { width: 8px; height: 8px; background: var(--accent); rotate: 45deg; }
.hero--tissage .date { margin-top: 6px; font-size: .9rem; color: var(--muted-on-bg); }
.hero--tissage .place { margin-top: 4px; }

/* ---------- Cartes : étoffes à angles droits ---------- */
.s-tissage .paper { border-radius: 0; padding-bottom: 50px; }
.s-tissage .paper::before { inset: 22px 10px 22px; border-radius: 0; border-width: 1px; box-shadow: inset 0 0 0 4px var(--paper), inset 0 0 0 5px var(--line); }
.s-tissage .paper > .band { height: 12px; border-radius: 0; --weave: 12px; }
.s-tissage .paper::after { content: ''; position: absolute; left: 0; right: 0; bottom: 0; height: 12px; background: var(--band); background-repeat: repeat-x; background-size: auto 100%; }
.s-tissage .paper h2, .s-tissage .section-title { font-family: var(--font-title); font-weight: 700; text-transform: uppercase; letter-spacing: .14em; }
.s-tissage .section-title { font-size: clamp(1.5rem, 7vw, 2rem); }
.s-tissage .section-head .section-title::before, .s-tissage .section-head .section-title::after { content: ''; display: inline-block; width: 9px; height: 9px; margin: 0 14px .3em; background: var(--accent); rotate: 45deg; vertical-align: middle; }
.s-tissage .welcome .guest { font-family: var(--font-title); font-weight: 700; text-transform: uppercase; letter-spacing: .1em; font-size: clamp(1.6rem, 8vw, 2.3rem); }

/* ---------- Compte à rebours : carreaux ---------- */
.s-tissage .cd-tile { border-radius: 0; border: 0; background: var(--paper); box-shadow: inset 0 0 0 1px var(--accent-dark), inset 0 0 0 5px var(--paper), inset 0 0 0 6px var(--line), 0 18px 30px -18px rgba(0,0,0,.6); animation: none; }
.s-tissage .cd-tile::before { inset: auto 0 0 0; height: 6px; border-radius: 0; background: var(--band); background-size: auto 100%; }
.s-tissage .cd-num { background: none; color: var(--ink); -webkit-text-fill-color: var(--ink); animation: none; }
.s-tissage .cd-num.is-rolling { animation: tisFlip .5s cubic-bezier(.2,.8,.2,1); }
.s-tissage .cd-unit--seconds .cd-tile { animation: none; }
.s-tissage .cd-date i { width: 7px; height: 7px; background: var(--accent); rotate: 45deg; }
@keyframes tisFlip { from { transform: rotateX(80deg); } }

/* ---------- Programme : bandes horizontales ---------- */
.s-tissage .timeline { padding-left: 0; }
.s-tissage .timeline-line { display: none; }
.s-tissage .event { margin-bottom: 18px; }
.s-tissage .event-dot { left: auto; right: 14px; top: 16px; width: 42px; height: 42px; padding: 9px; border-radius: 0; rotate: 45deg; background: var(--paper-2); border: 1px solid var(--accent-dark); box-shadow: none; color: var(--accent-dark); z-index: 1; }
.s-tissage .event-dot .icon { rotate: -45deg; }
.s-tissage .event-card { border-radius: 0; padding: 20px 20px 18px 30px; text-align: left; }
.s-tissage .event-card::before { left: 0; top: 0; bottom: 0; width: 12px; border: 0; background: var(--band); background-repeat: repeat-y; background-size: 100% auto; }
.s-tissage .event-card h3 { padding-right: 52px; }
.s-tissage .event-actions a { border-radius: 0; }
.s-tissage .event-card .dress { border-radius: 0; }

/* ---------- Boutons et champs ---------- */
.s-tissage .btn-primary, .s-tissage .fab-reply { border-radius: 2px; }
.s-tissage .choice > span, .s-tissage textarea, .s-tissage .event-check, .s-tissage .companion-names input, .s-tissage .gift-amount input { border-radius: 0; }
.s-tissage .choice > span::before { border-radius: 0; rotate: 45deg; width: 18px; height: 18px; }
.s-tissage .note { border-radius: 0; border-left: 6px solid var(--accent); }
.s-tissage .gold-card { border-radius: 4px; }
.s-tissage .ticket .ticket-qr { border-radius: 0; }
.s-tissage .footer-names { font-family: var(--font-title); font-weight: 700; text-transform: uppercase; letter-spacing: .12em; font-size: clamp(1.8rem, 8vw, 2.6rem); }
