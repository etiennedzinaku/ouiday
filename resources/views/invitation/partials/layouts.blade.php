{{--
    Styles de déroulement « stories » et « livret ». Ils réutilisent les
    sections et les variables du thème ; seuls la mise en scène et la
    navigation changent. Le style « défilement » n'est pas concerné.
--}}

/* ==================================================================
 | Communs aux styles plein écran
 | ================================================================== */
body.layout-stories, body.layout-livret { height: 100vh; height: 100svh; overflow: hidden; overscroll-behavior: none; }
.layout-stories .scroll-progress, .layout-livret .scroll-progress { display: none; }
.layout-stories .paper, .layout-livret .paper { margin: 0; }
.layout-stories .hero, .layout-livret .hero { min-height: 0; padding: 30px 12px; overflow: visible; }
.layout-stories .scroll-cue, .layout-livret .scroll-cue { display: none; }
.js body.layout-stories .timeline-line span, .js body.layout-livret .timeline-line span { transform: scaleY(1); transition: transform 1.6s cubic-bezier(.3,.8,.3,1) .3s; }
.layout-stories .program, .layout-stories .story, .layout-stories .countdown, .layout-stories .guestbook, .layout-stories .gifts, .layout-stories .footer,
.layout-livret .program, .layout-livret .story, .layout-livret .countdown, .layout-livret .guestbook, .layout-livret .gifts, .layout-livret .footer { padding-top: 0; padding-bottom: 0; }
.layout-stories .gifts, .layout-livret .gifts { padding-left: 0; padding-right: 0; }
.layout-stories .cards, .layout-livret .cards { grid-template-columns: 1fr; }
.js .layout-stories .fab-reply, .js .layout-livret .fab-reply { transition: opacity .4s, transform .4s cubic-bezier(.3,1.4,.5,1); }

/* ==================================================================
 | Style « stories » : plein écran, page après page
 | ================================================================== */
.stories { position: fixed; inset: 0; z-index: 2; touch-action: pan-y; -webkit-tap-highlight-color: transparent; }
.stories-bar {
    position: absolute; z-index: 20; left: 12px; right: 12px; top: max(12px, env(safe-area-inset-top));
    display: flex; gap: 4px; pointer-events: none;
}
.stories-bar span { flex: 1; height: 3px; border-radius: 3px; overflow: hidden; background: rgba(var(--accent-rgb), .25); }
.stories-bar i { display: block; width: 100%; height: 100%; background: linear-gradient(90deg, var(--accent-dark), var(--accent-light)); transform: scaleX(0); transform-origin: left; transition: transform .5s cubic-bezier(.3,.8,.3,1); }
.stories-bar span.is-done i, .stories-bar span.is-current i { transform: scaleX(1); }
.stories-bar span.is-current i { box-shadow: 0 0 8px rgba(var(--accent-rgb), .8); }

.slide {
    position: absolute; inset: 0; z-index: 1;
    display: flex; flex-direction: column;
    padding: calc(max(12px, env(safe-area-inset-top)) + 34px) 0 96px;
    overflow-y: auto; overflow-x: hidden; -webkit-overflow-scrolling: touch; overscroll-behavior: contain;
    opacity: 0; visibility: hidden; pointer-events: none;
    transform: translateX(14%) scale(.96);
    transition: opacity .55s ease, transform .75s cubic-bezier(.2,.8,.2,1), visibility 0s .75s;
}
.slide.is-past { transform: translateX(-14%) scale(.96); }
.slide.is-active { z-index: 2; opacity: 1; visibility: visible; pointer-events: auto; transform: none; transition: opacity .55s ease, transform .75s cubic-bezier(.2,.8,.2,1), visibility 0s; }
.slide-inner { width: 100%; max-width: 34rem; margin: auto; padding: 0 20px; }
.slide--hero .slide-inner, .slide--guestbook .slide-inner { padding: 0; }

.stories-hint {
    position: absolute; z-index: 20; left: 50%; bottom: calc(max(16px, env(safe-area-inset-bottom)) + 66px); transform: translateX(-50%);
    padding: 8px 18px; border-radius: 999px; white-space: nowrap;
    background: var(--glass-strong); border: 1px solid rgba(var(--accent-rgb), .45); backdrop-filter: blur(6px);
    font-family: var(--font-title); font-size: .66rem; letter-spacing: .22em; text-transform: uppercase; color: var(--title);
    pointer-events: none; animation: pulse 2.2s ease-in-out infinite; transition: opacity .5s;
}
.stories-hint span { display: inline-block; animation: nudge 1.4s ease-in-out infinite; }
.stories-hint.is-hidden { opacity: 0; animation: none; }
@keyframes nudge { 50% { transform: translateX(4px); } }

/* ==================================================================
 | Style « livret » : volets, puis pages qui se tournent
 | ================================================================== */
.book {
    position: fixed; inset: 0; z-index: 2;
    display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 14px;
    padding: calc(max(12px, env(safe-area-inset-top)) + 8px) 14px calc(max(16px, env(safe-area-inset-bottom)) + 128px);
    perspective: 2400px;
}
.book-stage {
    position: relative; width: min(100%, 30rem); flex: 1; max-height: 52rem;
    transform-style: preserve-3d;
}
/* Épaisseur du livret : quelques feuilles décalées sous la page. */
.book-stage::before, .book-stage::after {
    content: ''; position: absolute; inset: 0; border-radius: 4px 16px 16px 4px;
    background: var(--paper); opacity: .55; transform: translate(5px, 5px);
    box-shadow: 0 30px 60px -20px rgba(0,0,0,.7);
}
.book-stage::after { opacity: .35; transform: translate(10px, 10px); }

.leaf {
    position: absolute; inset: 0; z-index: calc(60 - var(--i));
    transform-origin: left center; transform-style: preserve-3d;
    transition: transform 1.4s cubic-bezier(.4,.1,.3,1);
}
.leaf.is-turned { transform: rotateY(-178deg); }
.leaf-front, .leaf-back {
    position: absolute; inset: 0; overflow: hidden;
    border-radius: 4px 16px 16px 4px;
    -webkit-backface-visibility: hidden; backface-visibility: hidden;
    background: var(--pattern), radial-gradient(ellipse at top, var(--bg) 0%, var(--bg-2) 85%);
    background-color: var(--bg-2);
    box-shadow: inset 0 0 0 1px rgba(var(--accent-rgb), .25);
}
/* Ombre de la reliure, et lumière qui glisse pendant que la page tourne. */
.leaf-front::after {
    content: ''; position: absolute; inset: 0; pointer-events: none; border-radius: inherit;
    background: linear-gradient(90deg, rgba(0,0,0,.38) 0%, rgba(0,0,0,.12) 4%, transparent 10%);
}
.leaf-front::before {
    content: ''; position: absolute; inset: 0; z-index: 3; pointer-events: none; border-radius: inherit;
    background: linear-gradient(100deg, transparent 30%, rgba(255,255,255,.18) 50%, transparent 70%);
    opacity: 0; transition: opacity .4s;
}
.leaf.is-turning .leaf-front::before { opacity: 1; }
.leaf-back {
    transform: rotateY(180deg);
    display: flex; align-items: center; justify-content: center;
    background: var(--pattern), radial-gradient(ellipse at center, var(--bg-2) 0%, var(--bg) 100%);
    background-color: var(--bg);
}
.leaf-back .script { font-size: 4rem; color: rgba(var(--accent-rgb), .35); }
.page-inner {
    position: absolute; inset: 0; z-index: 1;
    display: flex; flex-direction: column;
    padding: 30px 18px 36px 24px;
    overflow-y: auto; overflow-x: hidden; -webkit-overflow-scrolling: touch; overscroll-behavior: contain;
}
.page-inner > * { margin-top: auto !important; margin-bottom: auto !important; }
.leaf--hero .page-inner, .leaf--guestbook .page-inner { padding-left: 10px; padding-right: 6px; }
.page-number {
    position: absolute; z-index: 2; bottom: 10px; right: 16px;
    font-family: var(--font-title); font-size: .62rem; letter-spacing: .2em; color: var(--accent);
}

/* Couverture à deux volets. */
.book-cover { position: absolute; inset: 0; z-index: 100; transform-style: preserve-3d; }
.volet {
    position: absolute; top: 0; bottom: 0; width: 50%;
    background: var(--pattern), linear-gradient(160deg, var(--bg) 0%, var(--bg-2) 100%);
    background-color: var(--bg-2);
    box-shadow: inset 0 0 0 1px rgba(var(--accent-rgb), .55), inset 0 0 0 9px var(--bg-2), inset 0 0 0 10px rgba(var(--accent-rgb), .35), 0 30px 60px -20px rgba(0,0,0,.75);
    -webkit-backface-visibility: hidden; backface-visibility: hidden;
    transition: transform 1.5s cubic-bezier(.6,.05,.2,1);
}
.volet--left { left: 0; border-radius: 4px 0 0 4px; transform-origin: left center; }
.volet--right { right: 0; border-radius: 0 16px 16px 0; transform-origin: right center; }
.volet .corner { width: 70px; height: 70px; opacity: .8; }
.book-cover.is-open .volet--left { transform: rotateY(-112deg); }
.book-cover.is-open .volet--right { transform: rotateY(112deg); }
.book-cover.is-gone { visibility: hidden; }

.cover-content {
    position: absolute; inset: 0; z-index: 2;
    display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px;
    padding: 24px; border: 0; background: none; color: var(--on-bg); text-align: center; cursor: pointer;
    -webkit-tap-highlight-color: transparent; transition: opacity .45s ease, transform .6s ease;
}
.cover-names { margin-top: 8px; font-size: clamp(2.6rem, 12vw, 3.6rem); color: var(--title); }
.cover-seal {
    position: relative; display: flex; align-items: center; justify-content: center;
    width: 86px; height: 86px; margin: 22px 0 18px; border-radius: 50%;
    background: var(--seal); color: var(--seal-ink); font-family: var(--font-script); font-size: 2rem;
    box-shadow: 0 8px 18px rgba(0,0,0,.4), inset 0 -3px 6px rgba(0,0,0,.25), inset 0 2px 4px rgba(255,255,255,.4);
    animation: float 3.2s ease-in-out infinite;
}
.cover-seal::before { content: ''; position: absolute; inset: 7px; border-radius: 50%; border: 1px dashed rgba(58,42,8,.35); }
.cover-for { font-size: clamp(1.7rem, 8vw, 2.2rem); color: var(--title); }
.cover-hint { margin-top: 18px; font-family: var(--font-title); font-size: .66rem; letter-spacing: .25em; text-transform: uppercase; color: var(--accent); animation: pulse 2s ease-in-out infinite; }
.book-cover.is-open .cover-content { opacity: 0; transform: scale(1.06); pointer-events: none; }

.book-nav {
    position: fixed; z-index: 30; left: 50%; transform: translateX(-50%);
    bottom: calc(max(16px, env(safe-area-inset-bottom)) + 62px);
    display: flex; align-items: center; gap: 10px;
    padding: 4px; border-radius: 999px;
    background: var(--glass-strong); border: 1px solid rgba(var(--accent-rgb), .45); backdrop-filter: blur(6px);
    transition: opacity .5s;
}
.book-nav button { width: 40px; height: 40px; border: 0; border-radius: 50%; background: transparent; color: var(--title); font-size: 1.5rem; line-height: 1; cursor: pointer; }
.book-nav button:disabled { opacity: .3; cursor: default; }
.book-nav span { min-width: 54px; text-align: center; font-family: var(--font-title); font-size: .7rem; letter-spacing: .14em; color: var(--title); }
.layout-livret.is-locked .book-nav { opacity: 0; pointer-events: none; }

@media (prefers-reduced-motion: reduce) {
    .slide, .leaf, .volet { transition: none !important; }
}
