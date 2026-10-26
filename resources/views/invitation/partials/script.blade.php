{{--
    JavaScript de la page invité : ~5 Ko, sans dépendance.
    Facultatif : sans JavaScript, tout reste lisible et le formulaire
    fonctionne (envoi classique).
--}}
(function () {
    'use strict';

    var body = document.body;
    // Style de déroulement : « defile », « stories » ou « livret ».
    var layout = body.getAttribute('data-layout') || 'defile';
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    // Gabarit du thème : durée de l'ouverture, effet de fête (pétales, confettis, étoiles...).
    var openingDelay = parseInt(body.getAttribute('data-opening'), 10) || 2100;
    var effect = body.getAttribute('data-effect') || 'petals';
    var effectAmount = parseFloat(body.getAttribute('data-effect-amount')) || 1;
    var storageKey = 'ouiday-opened-{{ $guest->id }}';
    var hero = document.querySelector('[data-reveal="hero"]');

    /* ---------------------------------------------------------------
     | Révélation : l'annonce s'écrit et l'arche se trace.
     | --------------------------------------------------------------- */
    function reveal() {
        body.classList.remove('is-locked');
        body.classList.add('is-revealed');
        if (hero) hero.classList.add('is-in');
        if (window.ouidayAfterReveal) window.ouidayAfterReveal();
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
            // Le toucher de l'enveloppe autorise le navigateur à lancer la musique.
            playMusic();

            // L'ouverture propre au gabarit se joue ; puis l'annonce apparaît sous l'effet de fête.
            setTimeout(function () {
                screen.classList.add('is-gone');
                window.scrollTo(0, 0);
                reveal();
                if (!reduceMotion) petals(80, 3200);
            }, reduceMotion ? 0 : openingDelay);
            setTimeout(function () { screen.remove(); }, reduceMotion ? 50 : openingDelay + 800);
        });
    } else if (!document.querySelector('[data-book-cover]')) {
        // Le livret attend l'ouverture de sa couverture (voir plus bas).
        reveal();
    }

    /* ---------------------------------------------------------------
     | Entrée en scène au défilement (fondu, zoom, glissé, flou).
     | --------------------------------------------------------------- */
    var revealables = document.querySelectorAll('[data-reveal]:not([data-reveal="hero"])');
    if (layout !== 'defile' && !reduceMotion) {
        // Stories et livret : chaque page entre en scène quand elle s'affiche (voir plus bas).
    } else if ('IntersectionObserver' in window && !reduceMotion) {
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
        if (layout !== 'defile') { ticking = false; return; }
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
     | Ambiance du fond (légère, en pause si l'onglet est caché) :
     | poussière d'or qui monte, ou ciel d'étoiles qui scintillent
     | traversé de temps en temps par une étoile filante.
     | --------------------------------------------------------------- */
    var dust = document.querySelector('[data-dust]');
    if (dust && !reduceMotion) {
        var starry = dust.getAttribute('data-dust') === 'stars';
        var dctx = dust.getContext('2d');
        var rgb = getComputedStyle(document.documentElement).getPropertyValue('--dust').trim() || '240, 210, 126';
        var lowEnd = (navigator.hardwareConcurrency || 4) <= 2;
        var count = starry ? (lowEnd ? 40 : 80) : (lowEnd ? 18 : 34);
        var specks = [];
        var shooting = null;
        var dw, dh;
        var resize = function () { dw = dust.width = innerWidth; dh = dust.height = innerHeight; };
        resize();
        window.addEventListener('resize', resize);
        for (var s = 0; s < count; s++) {
            specks.push(starry
                ? { x: Math.random(), y: Math.random(), r: .4 + Math.random() * 1.3, vy: 0, vx: 0, t: Math.random() * 6.28, vt: .01 + Math.random() * .04 }
                : { x: Math.random() * dw, y: Math.random() * dh, r: .6 + Math.random() * 1.8, vy: -.15 - Math.random() * .35, vx: (Math.random() - .5) * .2, t: Math.random() * 6.28, vt: .02 });
        }
        (function drift() {
            if (!document.hidden) {
                dctx.clearRect(0, 0, dw, dh);
                specks.forEach(function (p) {
                    p.t += p.vt;
                    var x = p.x, y = p.y, a;
                    if (starry) {
                        x = p.x * dw; y = p.y * dh;
                        a = .35 + Math.sin(p.t) * .35;
                    } else {
                        p.y += p.vy; p.x += p.vx;
                        if (p.y < -5) { p.y = dh + 5; p.x = Math.random() * dw; }
                        x = p.x; y = p.y;
                        a = .25 + Math.sin(p.t) * .2;
                    }
                    dctx.beginPath();
                    dctx.fillStyle = 'rgba(' + rgb + ',' + Math.max(0, a).toFixed(2) + ')';
                    dctx.arc(x, y, p.r, 0, 6.283);
                    dctx.fill();
                });
                if (starry) {
                    if (!shooting && Math.random() < .004) {
                        shooting = { x: Math.random() * dw * .7, y: Math.random() * dh * .4, life: 0 };
                    }
                    if (shooting) {
                        shooting.life += 1;
                        var len = 90, sx = shooting.x + shooting.life * 7, sy = shooting.y + shooting.life * 3;
                        var grad = dctx.createLinearGradient(sx - len, sy - len * .43, sx, sy);
                        grad.addColorStop(0, 'rgba(' + rgb + ',0)');
                        grad.addColorStop(1, 'rgba(' + rgb + ',' + (1 - shooting.life / 45).toFixed(2) + ')');
                        dctx.strokeStyle = grad;
                        dctx.lineWidth = 1.4;
                        dctx.beginPath();
                        dctx.moveTo(sx - len, sy - len * .43);
                        dctx.lineTo(sx, sy);
                        dctx.stroke();
                        if (shooting.life > 45) shooting = null;
                    }
                }
            }
            requestAnimationFrame(drift);
        })();
    }

    /* ---------------------------------------------------------------
     | Compte à rebours : chaque chiffre qui change défile en place.
     | --------------------------------------------------------------- */
    var countdown = document.querySelector('[data-countdown]');
    if (countdown && !countdown.hidden) {
        var target = new Date(countdown.getAttribute('data-countdown')).getTime();
        var units = {};
        ['days', 'hours', 'minutes', 'seconds'].forEach(function (u) {
            units[u] = countdown.querySelector('[data-unit="' + u + '"]');
        });
        var pad = function (n) { return String(n).padStart(2, '0'); };
        var set = function (u, value) {
            var el = units[u], text = u === 'days' ? String(value) : pad(value);
            if (!el || el.textContent === text) return;
            el.textContent = text;
            if (reduceMotion) return;
            el.classList.remove('is-rolling');
            void el.offsetWidth; // relance l'animation
            el.classList.add('is-rolling');
        };
        var tick = function () {
            var diff = Math.max(0, Math.floor((target - Date.now()) / 1000));
            set('days', Math.floor(diff / 86400));
            set('hours', Math.floor(diff % 86400 / 3600));
            set('minutes', Math.floor(diff % 3600 / 60));
            set('seconds', diff % 60);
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

        // Accompagnants et choix des événements : visibles seulement si l'invité vient.
        var onlyIfYes = form.querySelectorAll('[data-if-yes]');
        var syncCompanions = function () {
            var yes = form.querySelector('input[name="rsvp_status"][value="confirme"]').checked;
            onlyIfYes.forEach(function (el) { el.classList.toggle('is-hidden', !yes); });
        };
        form.querySelectorAll('input[name="rsvp_status"]').forEach(function (radio) {
            radio.addEventListener('change', syncCompanions);
        });
        syncCompanions();

        // Boutons − / + bornés entre 0 et le maximum autorisé ; un champ « prénom » par accompagnant.
        var companions = form.querySelector('[data-companions]');
        if (companions) {
            var input = companions.querySelector('input[type="number"]');
            var buttons = companions.querySelectorAll('[data-step]');
            var names = companions.querySelectorAll('[data-companion-name]');
            var maxCompanions = parseInt(input.max, 10);
            var syncButtons = function () {
                var v = parseInt(input.value, 10) || 0;
                buttons[0].disabled = v <= 0;
                buttons[1].disabled = v >= maxCompanions;
                names.forEach(function (field, i) { field.classList.toggle('is-hidden', i >= v); });
            };
            buttons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var v = (parseInt(input.value, 10) || 0) + parseInt(btn.getAttribute('data-step'), 10);
                    input.value = Math.min(maxCompanions, Math.max(0, v));
                    syncButtons();
                });
            });
            input.addEventListener('input', syncButtons);
            syncButtons();
        }

        // Évite les doubles envois sur les connexions lentes.
        form.addEventListener('submit', function () {
            var submit = form.querySelector('[type="submit"]');
            submit.disabled = true;
            submit.textContent = submit.getAttribute('data-sending') || '…';
        });
    }

    /* ---------------------------------------------------------------
     | Après l'envoi : retour sur la réponse, coche dessinée, pétales.
     | --------------------------------------------------------------- */
    var answer = document.getElementById('reponse');
    if (answer && location.hash === '#reponse' && layout === 'defile') {
        // On attend les polices : leur chargement décale la mise en page.
        var goToAnswer = function () { answer.scrollIntoView({ block: 'start' }); answer.classList.add('is-in'); };
        goToAnswer();
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(goToAnswer);
    }
    if (document.querySelector('[data-celebrate]') && !reduceMotion) setTimeout(function () { petals(120, 4200); }, 500);

    /* ---------------------------------------------------------------
     | Effet de fête : canvas léger, couleurs fournies par le thème
     | (--petals), forme choisie par le gabarit : pétales, confettis,
     | étoiles, carrés tissés ou étoiles à huit branches.
     | --------------------------------------------------------------- */
    function star(ctx, r, points, inset) {
        ctx.beginPath();
        for (var k = 0; k < points * 2; k++) {
            var rad = k % 2 ? r * inset : r, ang = k * Math.PI / points;
            ctx.lineTo(Math.cos(ang) * rad, Math.sin(ang) * rad);
        }
        ctx.closePath();
    }
    function petals(count, duration) {
        count = Math.round(count * effectAmount);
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

        // Confettis : plus vifs et plus rapides ; étoiles : plus lentes, elles flottent.
        var speed = effect === 'confetti' ? 1.5 : (effect === 'stars' || effect === 'star8' ? 0.7 : 1);
        var pieces = [];
        for (var i = 0; i < count; i++) {
            pieces.push({
                x: Math.random() * w, y: -Math.random() * h * 0.7,
                r: (4 + Math.random() * 6) * dpr,
                vy: (1.4 + Math.random() * 2.2) * dpr * speed, vx: (Math.random() - 0.5) * 1.4 * dpr,
                a: Math.random() * 6.28, va: (Math.random() - 0.5) * (effect === 'confetti' ? 0.4 : 0.18),
                c: colors[i % colors.length],
                round: Math.random() < 0.3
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
                if (effect === 'confetti') {
                    // Bandelettes qui tournoient (leur largeur oscille) et pastilles rondes.
                    if (p.round) { ctx.beginPath(); ctx.arc(0, 0, p.r * 0.5, 0, 6.283); ctx.fill(); }
                    else ctx.fillRect(-p.r * 0.35, -p.r * 0.8 * Math.abs(Math.cos(p.a * 2)), p.r * 0.7, p.r * 1.6 * Math.abs(Math.cos(p.a * 2)) + 1);
                } else if (effect === 'squares') {
                    ctx.fillRect(-p.r * 0.5, -p.r * 0.5, p.r, p.r);
                    ctx.strokeStyle = 'rgba(0,0,0,.25)';
                    ctx.lineWidth = dpr;
                    ctx.strokeRect(-p.r * 0.5, -p.r * 0.5, p.r, p.r);
                } else if (effect === 'stars') {
                    star(ctx, p.r * 0.8, 5, 0.45);
                    ctx.fill();
                } else if (effect === 'star8') {
                    star(ctx, p.r * 0.75, 8, 0.6);
                    ctx.fill();
                } else {
                    ctx.beginPath();
                    ctx.ellipse(0, 0, p.r, p.r * 0.45, 0, 0, 6.283);
                    ctx.fill();
                }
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
            var label = btn.textContent;
            var done = function () {
                btn.textContent = btn.getAttribute('data-copied') || '✓';
                btn.classList.add('is-done');
                setTimeout(function () { btn.textContent = label; btn.classList.remove('is-done'); }, 2000);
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
     | Musique : démarre quand l'invité ouvre l'enveloppe (un geste de
     | sa part, condition des navigateurs), puis bouton lecture / pause.
     | --------------------------------------------------------------- */
    var audio = document.querySelector('[data-music]');
    var musicBtn = document.querySelector('[data-music-toggle]');

    function playMusic() {
        if (!audio || !musicBtn || !audio.paused) return;
        audio.volume = 0;
        audio.play().then(function () {
            musicBtn.classList.add('is-playing');
            musicBtn.setAttribute('aria-pressed', 'true');
            // Montée douce du volume plutôt qu'un démarrage brutal.
            var v = 0, fade = setInterval(function () {
                v = Math.min(1, v + 0.05);
                audio.volume = v;
                if (v >= 1) clearInterval(fade);
            }, 80);
        }).catch(function () { audio.volume = 1; });
    }

    if (audio && musicBtn) {
        musicBtn.addEventListener('click', function () {
            if (audio.paused) {
                playMusic();
            } else {
                audio.pause();
                musicBtn.classList.remove('is-playing');
                musicBtn.setAttribute('aria-pressed', 'false');
            }
        });
    }

    /* ---------------------------------------------------------------
     | Styles « stories » et « livret » : outils communs.
     | --------------------------------------------------------------- */
    // La page qui vient de s'afficher entre en scène.
    function enter(page) {
        page.querySelectorAll('[data-reveal]').forEach(function (el) {
            if (el.getAttribute('data-reveal') !== 'hero') el.classList.add('is-in');
        });
    }
    // « Répondre » s'affiche partout sauf sur la page de réponse.
    function syncFab(name) {
        if (fabReply) fabReply.classList.toggle('is-visible', name !== 'rsvp' && !body.classList.contains('is-locked'));
    }
    // Un geste sur un élément interactif ne doit pas changer de page.
    function isInteractive(target) {
        return target.closest('a, button, input, textarea, select, label, form, .marquee, .ticket-qr');
    }
    // Navigation au toucher (gauche = retour), au glissé et au clavier.
    function bindNavigation(zone, go) {
        zone.addEventListener('click', function (e) {
            if (body.classList.contains('is-locked') || isInteractive(e.target)) return;
            if (window.getSelection && String(window.getSelection())) return;
            go(e.clientX < window.innerWidth * 0.3 ? -1 : 1);
        });
        var x0 = null, y0 = null;
        zone.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; y0 = e.touches[0].clientY; }, { passive: true });
        zone.addEventListener('touchend', function (e) {
            if (x0 === null || body.classList.contains('is-locked')) return;
            var dx = e.changedTouches[0].clientX - x0, dy = e.changedTouches[0].clientY - y0;
            x0 = null;
            if (Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy) * 1.4) go(dx < 0 ? 1 : -1);
        }, { passive: true });
        document.addEventListener('keydown', function (e) {
            if (body.classList.contains('is-locked') || /INPUT|TEXTAREA/.test(document.activeElement.tagName)) return;
            if (e.key === 'ArrowRight' || e.key === 'PageDown') go(1);
            if (e.key === 'ArrowLeft' || e.key === 'PageUp') go(-1);
        });
        if (fabReply) {
            fabReply.addEventListener('click', function (e) { e.preventDefault(); window.ouidayGoTo('rsvp'); });
        }
    }
    function startPage(container, names) {
        var start = container.getAttribute('data-start') || (location.hash === '#reponse' ? 'rsvp' : null);
        var i = start ? names.indexOf(start) : 0;
        return i < 0 ? 0 : i;
    }

    /* ---------------------------------------------------------------
     | Style « stories » : plein écran, page après page.
     | --------------------------------------------------------------- */
    var stories = document.querySelector('[data-stories]');
    if (stories) {
        var slides = Array.prototype.slice.call(stories.querySelectorAll('[data-slide]'));
        var bars = Array.prototype.slice.call(stories.querySelectorAll('.stories-bar span'));
        var hint = stories.querySelector('[data-stories-hint]');
        var names = slides.map(function (s) { return s.getAttribute('data-slide'); });
        var current = -1;

        var show = function (i) {
            i = Math.max(0, Math.min(slides.length - 1, i));
            if (i === current) return;
            slides.forEach(function (s, k) {
                s.classList.toggle('is-active', k === i);
                s.classList.toggle('is-past', k < i);
            });
            bars.forEach(function (b, k) {
                b.classList.toggle('is-done', k < i);
                b.classList.toggle('is-current', k === i);
            });
            slides[i].scrollTop = 0;
            enter(slides[i]);
            if (hint && current >= 0) hint.classList.add('is-hidden');
            current = i;
            syncFab(names[i]);
        };

        window.ouidayGoTo = function (name) { show(names.indexOf(name)); };
        window.ouidayAfterReveal = function () { syncFab(names[current]); };
        bindNavigation(stories, function (step) { show(current + step); });
        show(startPage(stories, names));
        if (stories.getAttribute('data-start')) enter(slides[current]);
    }

    /* ---------------------------------------------------------------
     | Style « livret » : couverture à volets, pages qui se tournent.
     | --------------------------------------------------------------- */
    var book = document.querySelector('[data-book]');
    if (book) {
        var leaves = Array.prototype.slice.call(book.querySelectorAll('[data-leaf]'));
        var leafNames = leaves.map(function (l) { return l.getAttribute('data-leaf'); });
        var cover = book.querySelector('[data-book-cover]');
        var counter = book.querySelector('[data-book-count]');
        var prevBtn = book.querySelector('[data-book-prev]');
        var nextBtn = book.querySelector('[data-book-next]');
        var page = 0;
        var TURN = reduceMotion ? 0 : 1400;

        var settle = function (i) {
            var inner = leaves[i].querySelector('.page-inner');
            if (inner) inner.scrollTop = 0;
            enter(leaves[i]);
            counter.textContent = (i + 1) + ' / ' + leaves.length;
            prevBtn.disabled = i === 0;
            nextBtn.disabled = i === leaves.length - 1;
            syncFab(leafNames[i]);
        };

        // Les feuilles tournées s'empilent à gauche, les autres restent à droite.
        var turnTo = function (i, instant) {
            i = Math.max(0, Math.min(leaves.length - 1, i));
            if (i === page) { settle(i); return; }
            var forward = i > page, from = page;
            page = i;
            var steps = Math.abs(i - from);
            for (var n = 0; n < steps; n++) {
                (function (k, delay) {
                    var leaf = leaves[k];
                    if (instant) {
                        leaf.style.transition = 'none';
                        leaf.classList.toggle('is-turned', forward);
                        leaf.style.zIndex = forward ? 10 + k : 60 - k;
                        leaf.offsetWidth;
                        leaf.style.transition = '';
                        return;
                    }
                    setTimeout(function () {
                        leaf.classList.add('is-turning');
                        if (forward) {
                            leaf.classList.add('is-turned');
                            setTimeout(function () { leaf.style.zIndex = 10 + k; }, TURN / 2);
                        } else {
                            leaf.style.zIndex = 100 + k;
                            leaf.classList.remove('is-turned');
                            setTimeout(function () { leaf.style.zIndex = 60 - k; }, TURN);
                        }
                        setTimeout(function () { leaf.classList.remove('is-turning'); }, TURN);
                    }, delay);
                })(forward ? from + n : from - 1 - n, n * 140);
            }
            settle(i);
        };

        window.ouidayGoTo = function (name) { var k = leafNames.indexOf(name); if (k >= 0) turnTo(k); };
        window.ouidayAfterReveal = function () { syncFab(leafNames[page]); };
        prevBtn.addEventListener('click', function () { turnTo(page - 1); });
        nextBtn.addEventListener('click', function () { turnTo(page + 1); });
        bindNavigation(book.querySelector('[data-book-stage]'), function (step) { turnTo(page + step); });

        var openCover = function (instant) {
            if (!cover) { reveal(); return; }
            try { sessionStorage.setItem(storageKey, '1'); } catch (e) {}
            if (instant) { cover.remove(); reveal(); return; }
            cover.classList.add('is-open');
            playMusic();
            setTimeout(function () { reveal(); enter(leaves[page]); if (!reduceMotion) petals(70, 3000); }, reduceMotion ? 0 : 250);
            setTimeout(function () { cover.classList.add('is-gone'); }, reduceMotion ? 50 : 1600);
        };

        var first = startPage(book, leafNames);
        if (first > 0) turnTo(first, true); else settle(0);
        if (cover && alreadyOpened()) openCover(true);
        else if (cover) cover.querySelector('[data-book-open]').addEventListener('click', function () { openCover(false); });
        else reveal();
    }

    /* ---------------------------------------------------------------
     | Bénédiction vocale : enregistrée sur place avec le micro du
     | téléphone (une minute au plus), réécoutée, puis envoyée. Pas
     | d'import de fichier : sans enregistreur, un message l'explique.
     | --------------------------------------------------------------- */
    var voiceForm = document.querySelector('[data-voice]');
    var voiceAgain = document.querySelector('[data-voice-again]');

    if (voiceAgain && voiceForm) {
        voiceAgain.addEventListener('click', function () {
            voiceAgain.parentNode.classList.add('is-hidden');
            voiceForm.classList.remove('is-hidden');
        });
    }

    if (voiceForm && window.MediaRecorder && navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
        var maxSeconds = parseInt(voiceForm.getAttribute('data-max'), 10) || 60;
        var recorderBox = voiceForm.querySelector('[data-voice-recorder]');
        var mic = voiceForm.querySelector('[data-voice-mic]');
        var micLabel = voiceForm.querySelector('[data-voice-label]');
        var timeEl = voiceForm.querySelector('[data-voice-time]');
        var previewBox = voiceForm.querySelector('[data-voice-preview]');
        var previewAudio = voiceForm.querySelector('[data-voice-audio]');
        var voiceError = voiceForm.querySelector('[data-voice-error]');
        var recorder = null, chunks = [], recording = null, startedAt = 0, ticker = null, seconds = 0;

        recorderBox.classList.remove('is-hidden');
        voiceForm.querySelector('[data-voice-unsupported]').classList.add('is-hidden');

        var showError = function (message) { voiceError.textContent = message; voiceError.classList.toggle('is-hidden', !message); };
        var clock = function (s) { return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0'); };
        // Format accepté par le téléphone : WebM/Opus (Android), MP4/AAC (iPhone).
        var mimeType = ['audio/webm;codecs=opus', 'audio/mp4', 'audio/ogg;codecs=opus', 'audio/webm'].filter(function (t) {
            return MediaRecorder.isTypeSupported && MediaRecorder.isTypeSupported(t);
        })[0];

        var stop = function () {
            if (recorder && recorder.state === 'recording') recorder.stop();
        };

        mic.addEventListener('click', function () {
            if (recorder && recorder.state === 'recording') { stop(); return; }
            showError('');
            navigator.mediaDevices.getUserMedia({ audio: true }).then(function (stream) {
                // La musique de l'invitation se tait pendant l'enregistrement.
                if (audio && !audio.paused) musicBtn.click();
                chunks = [];
                recorder = mimeType ? new MediaRecorder(stream, { mimeType: mimeType }) : new MediaRecorder(stream);
                recorder.ondataavailable = function (e) { if (e.data.size) chunks.push(e.data); };
                recorder.onstop = function () {
                    clearInterval(ticker);
                    stream.getTracks().forEach(function (t) { t.stop(); });
                    recording = new Blob(chunks, { type: recorder.mimeType || mimeType || 'audio/webm' });
                    seconds = Math.max(1, Math.round((Date.now() - startedAt) / 1000));
                    previewAudio.src = URL.createObjectURL(recording);
                    previewBox.classList.remove('is-hidden');
                    mic.classList.remove('is-recording');
                    mic.setAttribute('aria-pressed', 'false');
                    micLabel.textContent = mic.getAttribute('data-start');
                };
                recorder.start();
                startedAt = Date.now();
                previewBox.classList.add('is-hidden');
                mic.classList.add('is-recording');
                mic.setAttribute('aria-pressed', 'true');
                micLabel.textContent = mic.getAttribute('data-stop');
                timeEl.textContent = '0:00';
                ticker = setInterval(function () {
                    var s = Math.floor((Date.now() - startedAt) / 1000);
                    timeEl.textContent = clock(Math.min(s, maxSeconds));
                    if (s >= maxSeconds) stop();
                }, 250);
            }).catch(function () {
                // Micro refusé : on explique comment l'autoriser, le bouton reste là pour réessayer.
                showError(voiceForm.getAttribute('data-denied'));
            });
        });

        voiceForm.querySelector('[data-voice-restart]').addEventListener('click', function () {
            recording = null;
            previewBox.classList.add('is-hidden');
            timeEl.textContent = '0:00';
            mic.click();
        });

        voiceForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!recording) return;
            var submit = previewBox.querySelector('[type=submit]');
            var label = submit.textContent;
            submit.disabled = true;
            submit.textContent = submit.getAttribute('data-sending');

            var data = new FormData(voiceForm);
            var extension = /mp4|aac/.test(recording.type) ? 'm4a' : (/ogg/.test(recording.type) ? 'ogg' : 'webm');
            data.set('audio', recording, 'benediction.' + extension);
            data.set('duration', String(seconds));

            fetch(voiceForm.action, { method: 'POST', body: data, headers: { Accept: 'application/json' } })
                .then(function (response) {
                    return response.json().then(function (json) { return { ok: response.ok, json: json }; });
                })
                .then(function (result) {
                    if (result.ok && result.json.redirect) { window.location.href = result.json.redirect; return; }
                    var errors = result.json.errors || {};
                    showError((errors.audio || errors.duration || [voiceForm.getAttribute('data-failed')])[0]);
                    submit.disabled = false;
                    submit.textContent = label;
                })
                .catch(function () {
                    showError(voiceForm.getAttribute('data-failed'));
                    submit.disabled = false;
                    submit.textContent = label;
                });
        });
    }

    /* ---------------------------------------------------------------
     | Jeu des mariés : le téléphone suit l'écran de la salle (toutes
     | les 2 secondes) et envoie la réponse touchée.
     | --------------------------------------------------------------- */
    var quiz = document.querySelector('[data-quiz]');

    if (quiz && window.fetch) {
        var lang = document.documentElement.lang;
        var csrf = quiz.getAttribute('data-csrf');
        var quizStates = quiz.querySelectorAll('[data-quiz-state]');
        var choicesBox = quiz.querySelector('[data-quiz-choices]');
        var timerBar = quiz.querySelector('[data-quiz-timer]');
        var sentNote = quiz.querySelector('[data-quiz-sent]');
        var verdict = quiz.querySelector('[data-quiz-verdict]');
        var shownQuestion = null, deadline = 0, sending = false, last = null;

        var points = function (n) { return quiz.getAttribute('data-points').replace(':count', n.toLocaleString(lang)); };
        var place = function (n) {
            if (lang === 'en') {
                var s = ['th', 'st', 'nd', 'rd'], v = n % 100;
                return n + (s[(v - 20) % 10] || s[v] || s[0]) + ' place';
            }
            return n === 1 ? '1re place' : n + 'e place';
        };

        var drawChoices = function (state) {
            choicesBox.innerHTML = '';
            state.question.choices.forEach(function (text, i) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'quiz-choice quiz-choice--' + i;
                btn.innerHTML = '<span class="quiz-letter">' + 'ABCD'[i] + '</span><span></span>';
                btn.lastChild.textContent = text;
                btn.addEventListener('click', function () { answer(state.question.id, i); });
                choicesBox.appendChild(btn);
            });
        };

        var render = function (state) {
            last = state;
            quizStates.forEach(function (el) { el.classList.toggle('is-hidden', el.getAttribute('data-quiz-state') !== state.phase); });
            quiz.querySelectorAll('[data-quiz-score]').forEach(function (el) { el.textContent = points(state.my_points); });
            quiz.querySelectorAll('[data-quiz-rank]').forEach(function (el) { el.textContent = state.my_rank ? place(state.my_rank) : ''; });

            if (state.phase === 'question' && state.question) {
                if (shownQuestion !== state.question.id) {
                    shownQuestion = state.question.id;
                    drawChoices(state);
                }
                quiz.querySelector('[data-quiz-progress]').textContent = quiz.getAttribute('data-progress').replace(':n', state.question.number).replace(':total', state.question.total);
                quiz.querySelector('[data-quiz-question]').textContent = state.question.text;
                deadline = Date.now() + state.question.remaining * 1000;
                var answered = state.my_choice !== null && state.my_choice !== undefined;
                choicesBox.querySelectorAll('button').forEach(function (btn, i) {
                    btn.disabled = answered || state.question.remaining <= 0;
                    btn.classList.toggle('is-picked', answered && state.my_choice === i);
                });
                sentNote.classList.toggle('is-hidden', !answered);
            }

            if (state.phase === 'reponse' && state.question) {
                var key = state.my_correct === true ? 'data-right' : (state.my_correct === false ? 'data-wrong' : 'data-none');
                verdict.textContent = verdict.getAttribute(key);
                verdict.className = 'quiz-verdict ' + (state.my_correct ? 'is-right' : 'is-wrong');
                quiz.querySelector('[data-quiz-correct]').textContent = state.question.choices[state.question.correct];
                if (state.my_correct && !reduceMotion) petals(40, 1800);
            }
        };

        var answer = function (questionId, choice) {
            if (sending) return;
            sending = true;
            choicesBox.querySelectorAll('button').forEach(function (btn, i) {
                btn.disabled = true;
                btn.classList.toggle('is-picked', i === choice);
            });
            fetch(quiz.getAttribute('data-answer-url'), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ question_id: questionId, choice: choice }),
            }).then(function (r) { return r.ok ? r.json() : null; })
              .then(function (state) { if (state) render(state); })
              .catch(function () {})
              .then(function () { sending = false; });
        };

        var lastPhase = null, lastQuestion = null;
        var poll = function () {
            if (document.hidden) return;
            fetch(quiz.getAttribute('data-state-url'), { headers: { Accept: 'application/json' } })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (state) {
                    if (!state) return;
                    var changed = state.phase !== lastPhase || (state.question && state.question.id) !== lastQuestion;
                    lastPhase = state.phase;
                    lastQuestion = state.question && state.question.id;
                    // Bonne réponse révélée : on la montre une seule fois (pas de pétales à chaque tour).
                    if (changed || state.phase === 'question') render(state);
                })
                .catch(function () { /* réseau coupé : on réessaie au prochain tour */ });
        };

        // Chrono : la barre se vide jusqu'à la fin de la question.
        (function countdown() {
            if (last && last.phase === 'question' && last.question) {
                var left = Math.max(0, deadline - Date.now());
                timerBar.style.width = (left / (last.question.seconds * 1000) * 100) + '%';
                if (left <= 0) choicesBox.querySelectorAll('button').forEach(function (btn) { btn.disabled = true; });
            }
            requestAnimationFrame(countdown);
        })();

        poll();
        setInterval(poll, 2000);
    }
})();
