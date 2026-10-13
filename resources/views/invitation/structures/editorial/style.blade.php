{{--
    Gabarit « éditorial » (Portrait, Épure) : le magazine. Texte aligné à
    gauche, grands chiffres, filets fins, beaucoup d'air, aucun ornement
    ni reflet ; sections numérotées ; animations réduites à des fondus.
--}}
.s-editorial { --rule: 1px solid currentColor; counter-reset: section; }
.s-editorial .names .name, .s-editorial .names .amp { animation: none; }
.s-editorial .corner, .s-editorial .divider { display: none; }
.s-editorial .scroll-progress { height: 2px; background: var(--title); }
.s-editorial .lang-switch a[aria-current] { background: var(--title); color: var(--bg); }

/* ---------- Ouverture : la couverture ---------- */
.js .open-editorial { align-items: stretch; justify-content: stretch; padding: 0; background: var(--bg); text-align: left; transition: opacity .7s ease, visibility .7s, transform .9s cubic-bezier(.2,.7,.2,1); }
.has-hero-photo .open-editorial { background: linear-gradient(180deg, rgba(0,0,0,.35) 0%, rgba(0,0,0,.15) 40%, rgba(0,0,0,.8) 100%), var(--hero-photo) center 30% / cover no-repeat; --on-bg: #fff; --muted-on-bg: rgba(255,255,255,.8); }
.js .open-editorial.is-opening { opacity: 0; transform: scale(1.04); }
.ed-cover { flex: 1; display: flex; flex-direction: column; width: 100%; max-width: 40rem; margin: 0 auto; padding: max(22px, env(safe-area-inset-top)) 24px 40px; color: var(--on-bg); }
.ed-masthead { display: flex; justify-content: space-between; gap: 16px; padding-bottom: 10px; border-bottom: var(--rule); font-family: var(--font-body); font-size: .7rem; letter-spacing: .32em; text-transform: uppercase; }
.ed-cover .ed-masthead { margin-right: 74px; }
.ed-cover-body { margin-top: auto; }
.ed-kicker { font-size: .95rem; font-style: italic; color: var(--muted-on-bg); }
.ed-cover-title { margin-top: 10px; font-family: var(--font-title); font-size: clamp(2.4rem, 11vw, 3.6rem); line-height: 1.02; letter-spacing: -.01em; }
.ed-cover-guest { margin-top: 18px; padding-top: 14px; border-top: var(--rule); font-size: 1.05rem; }
.ed-open {
    display: inline-flex; align-items: center; gap: 14px; margin-top: 30px; min-height: 54px; padding: 0 26px;
    border: var(--rule); border-radius: 0; background: transparent; color: inherit; cursor: pointer;
    font-family: var(--font-body); font-size: .78rem; letter-spacing: .28em; text-transform: uppercase;
    transition: background .3s, color .3s;
}
.ed-open svg { width: 22px; height: 22px; transition: transform .3s; }
.ed-open:hover svg, .ed-open:focus-visible svg { transform: translateX(5px); }
.js .ed-cover > * { animation: riseIn 1s cubic-bezier(.2,.75,.2,1) both; }
.js .ed-cover > :nth-child(2) { animation-delay: .25s; }

/* ---------- Annonce : la couverture du magazine ---------- */
.hero--editorial { align-items: stretch; padding: max(22px, env(safe-area-inset-top)) 24px 84px; text-align: left; }
.ed-hero { display: flex; flex-direction: column; flex: 1; width: 100%; max-width: 40rem; margin: 0 auto; }
.hero--editorial .ed-masthead { margin-bottom: auto; margin-right: 74px; color: var(--on-bg); }
.ed-big-date { margin-top: 40px; font-family: var(--font-title); font-size: clamp(6rem, 34vw, 11rem); line-height: .8; letter-spacing: -.04em; color: transparent; -webkit-text-stroke: 1px var(--title); }
.ed-sep { color: var(--accent); -webkit-text-stroke: 0; }
.hero--editorial .families { margin-top: 20px; font-size: .8rem; letter-spacing: .2em; text-transform: uppercase; color: var(--muted-on-bg); }
.ed-names { margin: 18px 0 0; font-family: var(--font-title); font-weight: 400; line-height: .98; color: var(--title); }
.ed-names .name { display: block; font-size: clamp(2.8rem, 13vw, 4.6rem); letter-spacing: -.01em; }
.ed-names .amp { display: block; margin: 4px 0; font-family: var(--font-script); font-style: italic; font-size: clamp(1.8rem, 8vw, 2.6rem); line-height: 1; color: var(--accent); }
.hero--editorial .intro { margin: 18px 0 0; max-width: 20rem; text-align: left; }
.ed-footline { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 6px 18px; margin-top: 26px; padding-top: 12px; border-top: 1px solid var(--title); font-size: .78rem; letter-spacing: .18em; text-transform: uppercase; color: var(--on-bg); }
.hero--editorial .scroll-cue { left: 24px; transform: none; align-items: flex-start; color: var(--on-bg); }
.hero--editorial .scroll-cue svg { animation: bob 2.4s ease-in-out infinite; }
/* Arrivée en fondu lent, sans rebond. */
.js body.is-revealed .ed-hero > * { animation: edFade 1.4s ease both; }
@keyframes edFade { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: none; } }

/* ---------- Sections : pages de magazine ---------- */
.s-editorial .paper { padding: 34px 24px 32px; border-radius: 0; box-shadow: none; text-align: left; border-top: 1px solid var(--ink); }
.s-editorial .paper::before, .s-editorial .paper > .band { display: none; }
.s-editorial .section-head { text-align: left; }
.s-editorial .section-head .eyebrow::before, .s-editorial .paper > .eyebrow::before { counter-increment: section; content: counter(section, decimal-leading-zero) '\2002—\2002'; }
.s-editorial .eyebrow { font-family: var(--font-body); font-size: .68rem; letter-spacing: .28em; }
.s-editorial .section-title, .s-editorial .paper h2 { font-family: var(--font-title); font-style: normal; font-weight: 400; letter-spacing: -.01em; }
.s-editorial .section-title { margin-top: 8px; font-size: clamp(2.2rem, 10vw, 3.2rem); line-height: 1.05; }
.s-editorial .paper h2 { font-size: 1.9rem; }
.s-editorial .welcome .guest, .s-editorial .thanks .big { font-family: var(--font-title); font-style: normal; font-size: clamp(2rem, 9vw, 2.8rem); color: var(--ink); }
.s-editorial .welcome .message { margin-top: 18px; }
.s-editorial .welcome .sign { font-family: var(--font-title); font-style: italic; font-size: 1.3rem; color: var(--ink-soft); }
.s-editorial .welcome .sign::before { content: '— '; }
.s-editorial .story-text p:first-child::first-letter { font-size: 4.4rem; color: var(--title); }
.s-editorial .info-list li::before { content: '—'; top: 11px; font-size: .9rem; }

/* ---------- Compte à rebours : chiffres fins entre des filets ---------- */
.s-editorial .countdown { text-align: left; }
.s-editorial .cd { gap: 0; justify-content: flex-start; border-top: 1px solid var(--title); border-bottom: 1px solid var(--title); }
.s-editorial .cd-unit { max-width: none; align-items: flex-start; padding: 14px 0 12px 12px; border-left: 1px solid rgba(var(--accent-rgb), .45); }
.s-editorial .cd-unit:first-child { border-left: 0; padding-left: 0; }
.s-editorial .cd-tile { aspect-ratio: auto; justify-content: flex-start; border: 0; background: none; box-shadow: none; animation: none; overflow: visible; }
.s-editorial .cd-tile::before, .s-editorial .cd-tile::after { display: none; }
.s-editorial .cd-num { font-size: clamp(2.2rem, 11vw, 3.4rem); font-weight: 400; background: none; color: var(--title); -webkit-text-fill-color: currentColor; animation: none; }
.s-editorial .cd-num.is-rolling { animation: edFade .5s ease; }
.s-editorial .cd-unit--seconds .cd-tile { animation: none; }
.s-editorial .cd-lbl { margin-top: 2px; }
.s-editorial .cd-date { justify-content: flex-start; font-size: .9rem; letter-spacing: .3em; }
.s-editorial .cd-date i { width: 14px; background: var(--title); }

/* ---------- Programme : sommaire ---------- */
.s-editorial .timeline { padding-left: 0; counter-reset: none; }
.s-editorial .timeline-line, .s-editorial .event-dot { display: none; }
.s-editorial .event { margin: 0; border-top: 1px solid rgba(var(--accent-rgb), .55); }
.s-editorial .event:last-child { border-bottom: 1px solid rgba(var(--accent-rgb), .55); }
.s-editorial .event-card { display: grid; grid-template-columns: 5.4rem 1fr; column-gap: 16px; padding: 20px 0; border-radius: 0; background: none; box-shadow: none; color: var(--on-bg); }
.s-editorial .event-card::before { display: none; }
.s-editorial .event-card > * { grid-column: 2; }
.s-editorial .event-card > .event-time { grid-column: 1; grid-row: 1 / span 8; align-self: start; font-size: 2rem; line-height: 1; color: var(--title); }
.s-editorial .event-when { color: var(--muted-on-bg); }
.s-editorial .event-card h3 { margin-top: 2px; font-family: var(--font-title); font-weight: 400; font-size: 1.5rem; color: var(--title); }
.s-editorial .event-card .address { color: var(--muted-on-bg); }
.s-editorial .event-card .dress { padding: 0 0 0 12px; border-radius: 0; border-left: 1px solid var(--accent); background: none; color: var(--muted-on-bg); }
.s-editorial .event-card .dress span { color: var(--accent); }
.s-editorial .event-actions { display: flex; flex-wrap: wrap; gap: 18px; }
.s-editorial .event-actions a { min-height: 40px; padding: 0; border: 0; border-bottom: 1px solid var(--accent); border-radius: 0; color: var(--on-bg); }
.s-editorial .program .section-head, .s-editorial .story .section-head, .s-editorial .guestbook .section-head { margin-bottom: 8px; }
.s-editorial .story-text { color: var(--on-bg); }

/* ---------- Boutons, champs, livre d'or ---------- */
.s-editorial .btn-primary { border-radius: 0; background: var(--ink); color: var(--paper); box-shadow: none; font-family: var(--font-body); font-weight: 500; letter-spacing: .24em; }
.s-editorial .btn-primary::after { display: none; }
.s-editorial .fab-reply { border-radius: 0; background: var(--title); color: var(--bg); box-shadow: 0 10px 30px -12px rgba(0,0,0,.5); font-family: var(--font-body); font-weight: 500; letter-spacing: .2em; }
.s-editorial .choice > span, .s-editorial textarea, .s-editorial .event-check, .s-editorial .companion-names input, .s-editorial .gift-amount input { border-radius: 0; border-width: 1px; }
.s-editorial .choice input:checked + span { background: var(--paper); border-color: var(--ink); box-shadow: inset 4px 0 0 var(--ink); }
.s-editorial .choice input:checked + span::before { border-color: var(--ink); box-shadow: inset 0 0 0 5px var(--ink); }
.s-editorial .note { width: 280px; padding: 4px 0 4px 18px; border: 0; border-left: 1px solid var(--accent); border-radius: 0; background: none; }
.s-editorial .note blockquote { font-family: var(--font-title); font-size: 1.15rem; line-height: 1.4; }
.s-editorial .gifts .section-head, .s-editorial .gifts .gift-message { text-align: left; margin-left: 0; }
.s-editorial .gold-card { border-radius: 2px; }
.s-editorial .gold-card::after { display: none; }
.s-editorial .ticket .ticket-qr { margin-left: 0; border-radius: 0; box-shadow: 0 0 0 1px var(--ink); }
.s-editorial .table-badge, .s-editorial .ticket .ticket-personal { border-radius: 0; }
.s-editorial .footer { text-align: left; max-width: 40rem; margin: 0 auto; padding-left: 24px; padding-right: 24px; }
.s-editorial .footer-names { font-family: var(--font-title); font-size: clamp(2.2rem, 10vw, 3.2rem); padding-top: 16px; border-top: 1px solid var(--title); }
.s-editorial .footer .eyebrow::before { content: none; }
