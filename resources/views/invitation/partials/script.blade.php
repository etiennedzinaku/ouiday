{{--
    JavaScript de la page invité : ~3 Ko, sans dépendance.
    Tout est facultatif : sans JavaScript, la page reste lisible et le
    formulaire fonctionne (envoi classique).
--}}
(function () {
    'use strict';

    var body = document.body;
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var storageKey = 'ouiday-opened-{{ $guest->id }}';

    function reveal() {
        body.classList.remove('is-locked');
        body.classList.add('is-revealed');
    }

    /* 1. Enveloppe : s'ouvre au toucher, une seule fois par session. */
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

            // Sceau → rabat → carte, puis l'écran s'efface et dévoile l'invitation.
            setTimeout(function () {
                screen.classList.add('is-gone');
                reveal();
                window.scrollTo(0, 0);
            }, reduceMotion ? 0 : 2100);
            setTimeout(function () { screen.remove(); }, reduceMotion ? 50 : 2900);
        });
    } else {
        reveal();
    }

    /* 3. Compte à rebours en temps réel. */
    var countdown = document.querySelector('[data-countdown]');
    if (countdown) {
        var target = new Date(countdown.getAttribute('data-countdown')).getTime();
        var units = {};
        ['days', 'hours', 'minutes', 'seconds'].forEach(function (u) {
            units[u] = countdown.querySelector('[data-unit="' + u + '"]');
        });

        var tick = function () {
            var diff = Math.max(0, Math.floor((target - Date.now()) / 1000));
            units.days.textContent = Math.floor(diff / 86400);
            units.hours.textContent = String(Math.floor(diff % 86400 / 3600)).padStart(2, '0');
            units.minutes.textContent = String(Math.floor(diff % 3600 / 60)).padStart(2, '0');
            units.seconds.textContent = String(diff % 60).padStart(2, '0');
            if (diff === 0) {
                countdown.querySelector('[data-countdown-grid]').hidden = true;
                countdown.querySelector('[data-countdown-done]').hidden = false;
                clearInterval(timer);
            }
        };
        var timer = setInterval(tick, 1000);
        tick();
    }

    /* 6. Formulaire de réponse. */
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
            var max = parseInt(input.max, 10);
            var syncButtons = function () {
                var v = parseInt(input.value, 10) || 0;
                buttons[0].disabled = v <= 0;
                buttons[1].disabled = v >= max;
            };
            buttons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var v = (parseInt(input.value, 10) || 0) + parseInt(btn.getAttribute('data-step'), 10);
                    input.value = Math.min(max, Math.max(0, v));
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

    /* 7. Confettis après une confirmation de présence. */
    var celebrate = document.querySelector('[data-celebrate]');
    var answer = document.getElementById('reponse');
    if (answer && location.hash === '#reponse') {
        // On attend les polices : leur chargement décale la mise en page.
        var goToAnswer = function () { answer.scrollIntoView({ block: 'start' }); };
        goToAnswer();
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(goToAnswer);
    }
    if (celebrate && !reduceMotion) confetti();

    function confetti() {
        var canvas = document.createElement('canvas');
        canvas.className = 'confetti';
        document.body.appendChild(canvas);
        var ctx = canvas.getContext('2d');
        var dpr = Math.min(window.devicePixelRatio || 1, 2);
        var w = canvas.width = innerWidth * dpr;
        var h = canvas.height = innerHeight * dpr;
        var styles = getComputedStyle(document.documentElement);
        var colors = ['--accent', '--accent-light', '--accent-2', '--accent-3', '--paper'].map(function (v) {
            return styles.getPropertyValue(v).trim();
        });
        // Peu de particules : fluide même sur un petit Android.
        var pieces = [];
        for (var i = 0; i < 90; i++) {
            pieces.push({
                x: Math.random() * w, y: -Math.random() * h * 0.6,
                r: (4 + Math.random() * 6) * dpr,
                vy: (1.6 + Math.random() * 2.4) * dpr, vx: (Math.random() - 0.5) * 1.6 * dpr,
                a: Math.random() * 6.28, va: (Math.random() - 0.5) * 0.2,
                c: colors[i % colors.length]
            });
        }
        var start = performance.now();
        (function frame(now) {
            ctx.clearRect(0, 0, w, h);
            var fade = Math.max(0, 1 - (now - start - 3500) / 1000);
            ctx.globalAlpha = Math.min(1, fade);
            pieces.forEach(function (p) {
                p.y += p.vy; p.x += p.vx + Math.sin(p.a) * 0.6; p.a += p.va;
                ctx.save();
                ctx.translate(p.x, p.y);
                ctx.rotate(p.a);
                ctx.fillStyle = p.c;
                // Pétale : ellipse allongée.
                ctx.beginPath();
                ctx.ellipse(0, 0, p.r, p.r * 0.45, 0, 0, 6.283);
                ctx.fill();
                ctx.restore();
            });
            if (fade > 0) requestAnimationFrame(frame); else canvas.remove();
        })(start);
    }

    /* 8. Musique : démarre uniquement sur action de l'invité. */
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
