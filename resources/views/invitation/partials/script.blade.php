{{--
    JavaScript de la page invité : ~5 Ko, sans dépendance.
    Facultatif : sans JavaScript, tout reste lisible et le formulaire
    fonctionne (envoi classique).
--}}
(function () {
    'use strict';

    var body = document.body;
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var storageKey = 'ouiday-opened-{{ $guest->id }}';
    var hero = document.querySelector('[data-reveal="hero"]');

    /* ---------------------------------------------------------------
     | Révélation : l'annonce s'écrit et l'arche se trace.
     | --------------------------------------------------------------- */
    function reveal() {
        body.classList.remove('is-locked');
        body.classList.add('is-revealed');
        if (hero) hero.classList.add('is-in');
    }

    /* ---------------------------------------------------------------
     | Enveloppe : s'ouvre au toucher, une seule fois par session.
     | --------------------------------------------------------------- */
    var screen = document.querySelector('[data-envelope-screen]');
    var envelope = document.querySelector('[data-envelope]');

    function alreadyOpened() {
        try { return sessionStorage.getItem(storageKey) === '1'; } catch (e) { return false; }
    }

    if (screen && alreadyOpened()) {
        screen.remove();
        reveal();
    } else if (screen && envelope) {
        envelope.addEventListener('click', function () {
            if (envelope.classList.contains('is-open')) return;
            envelope.classList.add('is-open');
            screen.classList.add('is-opening');
            try { sessionStorage.setItem(storageKey, '1'); } catch (e) {}

            // Sceau → rabat → carte ; puis l'annonce apparaît sous les pétales.
            setTimeout(function () {
                screen.classList.add('is-gone');
                window.scrollTo(0, 0);
                reveal();
                if (!reduceMotion) petals(80, 3200);
            }, reduceMotion ? 0 : 2100);
            setTimeout(function () { screen.remove(); }, reduceMotion ? 50 : 2900);
        });
    } else {
        reveal();
    }

    /* ---------------------------------------------------------------
     | Entrée en scène au défilement (fondu, zoom, glissé, flou).
     | --------------------------------------------------------------- */
    var revealables = document.querySelectorAll('[data-reveal]:not([data-reveal="hero"])');
    if ('IntersectionObserver' in window && !reduceMotion) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-in');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.18, rootMargin: '0px 0px -40px 0px' });
        revealables.forEach(function (el) { observer.observe(el); });
    } else {
        revealables.forEach(function (el) { el.classList.add('is-in'); });
    }

    /* ---------------------------------------------------------------
     | Au défilement : barre de progression, frise du programme,
     | bouton « Répondre » flottant.
     | --------------------------------------------------------------- */
    var progressBar = document.querySelector('[data-scroll-progress]');
    var timeline = document.querySelector('[data-timeline]');
    var timelineFill = document.querySelector('[data-timeline-fill]');
    var fabReply = document.querySelector('[data-fab-reply]');
    var rsvpSection = document.querySelector('[data-rsvp-section]');
    var ticking = false;

    function onScroll() {
        var vh = window.innerHeight;
        var max = document.documentElement.scrollHeight - vh;
        if (progressBar) progressBar.style.transform = 'scaleX(' + (max > 0 ? window.scrollY / max : 0) + ')';

        // La ligne dorée se trace au rythme de la lecture.
        if (timeline && timelineFill) {
            var r = timeline.getBoundingClientRect();
            var fill = Math.min(1, Math.max(0, (vh * 0.7 - r.top) / r.height));
            timelineFill.style.setProperty('--fill', reduceMotion ? 1 : fill);
        }

        // « Répondre » apparaît après l'annonce et s'efface devant le formulaire.
        if (fabReply && rsvpSection) {
            var rr = rsvpSection.getBoundingClientRect();
            var show = window.scrollY > vh * 0.6 && (rr.top > vh || rr.bottom < 0);
            fabReply.classList.toggle('is-visible', show);
        }
        ticking = false;
    }
    window.addEventListener('scroll', function () {
        if (!ticking) { ticking = true; requestAnimationFrame(onScroll); }
    }, { passive: true });
    onScroll();

    /* ---------------------------------------------------------------
     | Poussière d'or flottante (légère, en pause si l'onglet est caché).
     | --------------------------------------------------------------- */
    var dust = document.querySelector('[data-dust]');
    if (dust && !reduceMotion) {
        var dctx = dust.getContext('2d');
        var rgb = getComputedStyle(document.documentElement).getPropertyValue('--dust').trim() || '240, 210, 126';
        var count = (navigator.hardwareConcurrency || 4) <= 2 ? 18 : 34;
        var specks = [];
        var dw, dh;
        var resize = function () { dw = dust.width = innerWidth; dh = dust.height = innerHeight; };
        resize();
        window.addEventListener('resize', resize);
        for (var s = 0; s < count; s++) {
            specks.push({ x: Math.random() * dw, y: Math.random() * dh, r: .6 + Math.random() * 1.8, vy: -.15 - Math.random() * .35, vx: (Math.random() - .5) * .2, t: Math.random() * 6.28 });
        }
        (function drift() {
            if (!document.hidden) {
                dctx.clearRect(0, 0, dw, dh);
                specks.forEach(function (p) {
                    p.y += p.vy; p.x += p.vx; p.t += .02;
                    if (p.y < -5) { p.y = dh + 5; p.x = Math.random() * dw; }
                    var a = .25 + Math.sin(p.t) * .2;
                    dctx.beginPath();
                    dctx.fillStyle = 'rgba(' + rgb + ',' + a.toFixed(2) + ')';
                    dctx.arc(p.x, p.y, p.r, 0, 6.283);
                    dctx.fill();
                });
            }
            requestAnimationFrame(drift);
        })();
    }

    /* ---------------------------------------------------------------
     | Compte à rebours : chiffres et anneaux dorés.
     | --------------------------------------------------------------- */
    var countdown = document.querySelector('[data-countdown]');
    if (countdown && !countdown.hidden) {
        var target = new Date(countdown.getAttribute('data-countdown')).getTime();
        var get = function (u) {
            return { num: countdown.querySelector('[data-unit="' + u + '"]'), ring: countdown.querySelector('[data-ring="' + u + '"]') };
        };
        var units = { days: get('days'), hours: get('hours'), minutes: get('minutes'), seconds: get('seconds') };
        var pad = function (n) { return String(n).padStart(2, '0'); };
        var set = function (u, value, max) {
            units[u].num.textContent = u === 'days' ? value : pad(value);
            units[u].ring.parentNode.parentNode.style.setProperty('--p', Math.min(1, value / max));
        };
        var tick = function () {
            var diff = Math.max(0, Math.floor((target - Date.now()) / 1000));
            set('days', Math.floor(diff / 86400), 365);
            set('hours', Math.floor(diff % 86400 / 3600), 24);
            set('minutes', Math.floor(diff % 3600 / 60), 60);
            set('seconds', diff % 60, 60);
            if (diff === 0) {
                countdown.hidden = true;
                document.querySelector('[data-countdown-done]').hidden = false;
                clearInterval(timer);
            }
        };
        var timer = setInterval(tick, 1000);
        tick();
    }

    /* ---------------------------------------------------------------
     | Formulaire de réponse.
     | --------------------------------------------------------------- */
    var form = document.querySelector('[data-rsvp-form]');
    if (form) {
        var toggle = document.querySelector('[data-toggle-form]');
        if (toggle) {
            toggle.addEventListener('click', function () {
                form.classList.remove('is-collapsed');
                toggle.remove();
            });
        }

        // Accompagnants : visibles seulement si l'invité vient.
        var companions = form.querySelector('[data-companions]');
        var syncCompanions = function () {
            if (!companions) return;
            var yes = form.querySelector('input[name="rsvp_status"][value="confirme"]').checked;
            companions.classList.toggle('is-hidden', !yes);
        };
        form.querySelectorAll('input[name="rsvp_status"]').forEach(function (radio) {
            radio.addEventListener('change', syncCompanions);
        });
        syncCompanions();

        // Boutons − / + bornés entre 0 et le maximum autorisé.
        if (companions) {
            var input = companions.querySelector('input');
            var buttons = companions.querySelectorAll('[data-step]');
            var maxCompanions = parseInt(input.max, 10);
            var syncButtons = function () {
                var v = parseInt(input.value, 10) || 0;
                buttons[0].disabled = v <= 0;
                buttons[1].disabled = v >= maxCompanions;
            };
            buttons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var v = (parseInt(input.value, 10) || 0) + parseInt(btn.getAttribute('data-step'), 10);
                    input.value = Math.min(maxCompanions, Math.max(0, v));
                    syncButtons();
                });
            });
            syncButtons();
        }

        // Évite les doubles envois sur les connexions lentes.
        form.addEventListener('submit', function () {
            var submit = form.querySelector('[type="submit"]');
            submit.disabled = true;
            submit.textContent = 'Envoi en cours…';
        });
    }

    /* ---------------------------------------------------------------
     | Après l'envoi : retour sur la réponse, coche dessinée, pétales.
     | --------------------------------------------------------------- */
    var answer = document.getElementById('reponse');
    if (answer && location.hash === '#reponse') {
        // On attend les polices : leur chargement décale la mise en page.
        var goToAnswer = function () { answer.scrollIntoView({ block: 'start' }); answer.classList.add('is-in'); };
        goToAnswer();
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(goToAnswer);
    }
    if (document.querySelector('[data-celebrate]') && !reduceMotion) setTimeout(function () { petals(120, 4200); }, 500);

    /* ---------------------------------------------------------------
     | Pétales : canvas léger, couleurs fournies par le thème (--petals).
     | --------------------------------------------------------------- */
    function petals(count, duration) {
        var canvas = document.createElement('canvas');
        canvas.className = 'confetti';
        document.body.appendChild(canvas);
        var ctx = canvas.getContext('2d');
        var dpr = Math.min(window.devicePixelRatio || 1, 2);
        var w = canvas.width = innerWidth * dpr;
        var h = canvas.height = innerHeight * dpr;
        var colors = getComputedStyle(document.documentElement).getPropertyValue('--petals').split(',')
            .map(function (c) { return c.trim(); }).filter(Boolean);
        if (!colors.length) colors = ['#D9AE45'];

        var pieces = [];
        for (var i = 0; i < count; i++) {
            pieces.push({
                x: Math.random() * w, y: -Math.random() * h * 0.7,
                r: (4 + Math.random() * 6) * dpr,
                vy: (1.4 + Math.random() * 2.2) * dpr, vx: (Math.random() - 0.5) * 1.4 * dpr,
                a: Math.random() * 6.28, va: (Math.random() - 0.5) * 0.18,
                c: colors[i % colors.length]
            });
        }
        var start = performance.now();
        (function frame(now) {
            ctx.clearRect(0, 0, w, h);
            var fade = Math.max(0, 1 - (now - start - (duration - 1000)) / 1000);
            ctx.globalAlpha = Math.min(1, fade);
            pieces.forEach(function (p) {
                p.y += p.vy; p.x += p.vx + Math.sin(p.a) * 0.6; p.a += p.va;
                ctx.save();
                ctx.translate(p.x, p.y);
                ctx.rotate(p.a);
                ctx.fillStyle = p.c;
                ctx.beginPath();
                ctx.ellipse(0, 0, p.r, p.r * 0.45, 0, 0, 6.283);
                ctx.fill();
                ctx.restore();
            });
            if (fade > 0) requestAnimationFrame(frame); else canvas.remove();
        })(start);
    }

    /* ---------------------------------------------------------------
     | Agenda : sur iPhone/iPad, le fichier .ics s'ouvre dans Calendrier.
     | --------------------------------------------------------------- */
    if (/iPad|iPhone|iPod/.test(navigator.userAgent)) {
        document.querySelectorAll('[data-ics]').forEach(function (link) {
            link.href = link.getAttribute('data-ics');
            link.removeAttribute('target');
        });
    }

    /* ---------------------------------------------------------------
     | Mobile Money : copier le numéro en un geste.
     | --------------------------------------------------------------- */
    document.querySelectorAll('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var text = btn.getAttribute('data-copy');
            var done = function () {
                btn.textContent = 'Copié ✓';
                btn.classList.add('is-done');
                setTimeout(function () { btn.textContent = 'Copier'; btn.classList.remove('is-done'); }, 2000);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done, function () {});
            } else {
                // Repli pour les anciens navigateurs Android ou en HTTP.
                var area = document.createElement('textarea');
                area.value = text;
                area.style.position = 'fixed';
                area.style.opacity = '0';
                document.body.appendChild(area);
                area.select();
                try { document.execCommand('copy'); done(); } catch (e) {}
                area.remove();
            }
        });
    });

    /* ---------------------------------------------------------------
     | Musique : démarre uniquement sur action de l'invité.
     | --------------------------------------------------------------- */
    var audio = document.querySelector('[data-music]');
    var musicBtn = document.querySelector('[data-music-toggle]');
    if (audio && musicBtn) {
        musicBtn.addEventListener('click', function () {
            if (audio.paused) {
                audio.play().then(function () {
                    musicBtn.classList.add('is-playing');
                    musicBtn.setAttribute('aria-pressed', 'true');
                }).catch(function () {});
            } else {
                audio.pause();
                musicBtn.classList.remove('is-playing');
                musicBtn.setAttribute('aria-pressed', 'false');
            }
        });
    }
})();
