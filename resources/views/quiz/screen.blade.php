{{--
    Écran du jeu des mariés : /jeu/{clé}, projeté dans la salle.

    Aux couleurs et polices de l'invitation. L'animateur avance avec le
    bouton « Suivant » (ou la barre d'espace) ; à la fin du chrono, la bonne
    réponse se révèle toute seule. CSS et JS en ligne, sans dépendance.
--}}
@php
    $locale = app()->getLocale();
    $strings = [
        'next' => [
            'accueil' => __('Commencer la partie'),
            'question' => __('Révéler la réponse'),
            'reponse' => __('Voir le classement'),
            'classement' => __('Question suivante'),
            'last' => __('Terminer la partie'),
        ],
        'progress' => __('Question :n sur :total'),
        'answers' => __(':count réponse(s)'),
        'points' => __(':count pts'),
        'players' => __(':count joueur(s)'),
        'total' => __(':count question(s)'),
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" translate="no">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="only light">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.favicons')
    <title>{{ __('Le jeu des mariés') }} · {{ $wedding->couple_names }}</title>
    @include('partials.theme-fonts')
    <style>
        @include($theme->view('style'))
        {!! $palette['css'] !!}

        * { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; }
        body {
            overflow: hidden;
            background: var(--pattern), radial-gradient(ellipse at top, var(--bg) 0%, var(--bg-2) 75%);
            background-color: var(--bg-2);
            color: var(--on-bg); font-family: var(--font-body);
            font-size: clamp(13px, min(1.6vw, 2.7vh), 26px);
        }
        .screen { display: flex; flex-direction: column; height: 100%; padding: 2.2em 3em 1.6em; }
        .top { display: flex; align-items: baseline; justify-content: space-between; gap: 1em; }
        .couple { font-family: var(--font-script); font-size: 2.2em; color: var(--title); }
        .eyebrow { font-family: var(--font-title); font-size: .8em; letter-spacing: .3em; text-transform: uppercase; color: var(--accent); }
        .stage { position: relative; flex: 1; display: flex; flex-direction: column; min-height: 0; overflow: hidden; }
        [data-state] { display: none; }
        [data-state].is-on { display: flex; flex-direction: column; margin: auto 0; animation: riseIn .6s cubic-bezier(.2,.75,.2,1); }
        @keyframes riseIn { from { opacity: 0; transform: translateY(24px); } to { opacity: 1; transform: none; } }

        /* Accueil et fin */
        .welcome { align-items: center; text-align: center; }
        .welcome h1 { margin: .1em 0 0; font-family: var(--font-script); font-weight: 400; font-size: 5.2em; line-height: 1.05; color: var(--title); }
        .welcome p { max-width: 34em; margin: 1.2em auto 0; font-size: 1.15em; line-height: 1.6; color: var(--muted-on-bg); }
        .welcome strong { color: var(--on-bg); }
        .rule { width: 9em; height: 1px; margin: 1.4em auto 0; background: linear-gradient(90deg, transparent, var(--accent), transparent); }

        /* Question */
        .question h2 { margin: .4em 0 0; font-family: var(--font-title); font-weight: 500; font-size: 2.6em; line-height: 1.2; color: var(--on-bg); }
        .meta { display: flex; align-items: center; justify-content: space-between; gap: 1em; }
        .timer { display: flex; align-items: center; justify-content: center; width: 3.4em; height: 3.4em; border: 2px solid var(--accent); border-radius: 50%; font-family: var(--font-title); font-size: 1.5em; color: var(--title); }
        .timer.is-urgent { border-color: #E6806A; color: #E6806A; }
        .bar { height: .35em; margin-top: 1.2em; overflow: hidden; border-radius: 999px; background: rgba(255,255,255,.1); }
        .bar i { display: block; height: 100%; background: linear-gradient(90deg, var(--accent-dark), var(--accent-light)); }
        .choices { display: grid; grid-template-columns: 1fr 1fr; gap: .8em; margin-top: 1.6em; }
        .choice { position: relative; display: flex; align-items: center; gap: .9em; min-height: 3.6em; padding: .7em 1em; overflow: hidden; border-radius: .6em; color: #fff; font-size: 1.35em; font-weight: 600; box-shadow: 0 1em 2em -1.2em rgba(0,0,0,.8); transition: opacity .4s ease, transform .4s ease; }
        .choice .letter { display: inline-flex; flex: none; align-items: center; justify-content: center; width: 1.8em; height: 1.8em; border-radius: 50%; background: rgba(255,255,255,.22); font-family: var(--font-title); font-size: .8em; }
        .choice .count { margin-left: auto; font-family: var(--font-title); font-size: .85em; }
        .choice .fill { position: absolute; inset: 0 auto 0 0; background: rgba(255,255,255,.14); transition: width .8s ease; }
        .choice > span { position: relative; }
        .choice--0 { background: #A8803A; } .choice--1 { background: #4F6F5E; } .choice--2 { background: #9A4E37; } .choice--3 { background: #34405A; }
        .choice.is-wrong { opacity: .28; transform: scale(.97); }
        .choice.is-right { outline: .18em solid var(--accent-light); outline-offset: .18em; }

        /* Classement */
        .boards { display: grid; grid-template-columns: 1fr 1fr; gap: 2.4em; margin-top: .6em; }
        .boards h3 { margin: 0 0 .6em; font-family: var(--font-title); font-weight: 500; font-size: 1.2em; letter-spacing: .12em; text-transform: uppercase; color: var(--title); }
        .rank { display: flex; align-items: center; gap: .9em; padding: .45em .9em; margin-bottom: .4em; border-radius: .5em; background: var(--glass); animation: riseIn .5s both; }
        .rank:nth-child(2) { animation-delay: .08s; } .rank:nth-child(3) { animation-delay: .16s; } .rank:nth-child(4) { animation-delay: .24s; } .rank:nth-child(5) { animation-delay: .32s; }
        .rank .pos { width: 1.6em; font-family: var(--font-title); color: var(--accent); }
        .rank .name { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 1.05em; }
        .rank .name small { display: block; font-size: .7em; color: var(--muted-on-bg); }
        .rank .pts { font-family: var(--font-title); color: var(--title); }
        .rank:first-child { background: rgba(var(--accent-rgb), .2); }
        .empty { color: var(--muted-on-bg); }

        /* Podium de fin */
        .podium { display: flex; align-items: flex-end; justify-content: center; gap: 1.4em; margin-top: 1.8em; }
        .step { display: flex; flex-direction: column; align-items: center; width: 10em; }
        .step .who { margin-bottom: .5em; text-align: center; font-size: 1.15em; }
        .step .who small { display: block; font-family: var(--font-title); color: var(--title); }
        .step .block { display: flex; align-items: flex-start; justify-content: center; width: 100%; padding-top: .4em; border-radius: .4em .4em 0 0; background: var(--gold-foil); color: var(--seal-ink); font-family: var(--font-title); font-size: 2em; }
        .step--1 .block { height: 4.6em; } .step--2 .block { height: 3.3em; } .step--3 .block { height: 2.4em; }

        /* Commandes de l'animateur, discrètes en bas de l'écran. */
        .controls { display: flex; align-items: center; justify-content: space-between; gap: 1em; margin-top: 1em; font-size: .75em; color: var(--muted-on-bg); }
        .controls button { border: 1px solid rgba(var(--accent-rgb), .5); border-radius: 999px; background: transparent; color: var(--on-bg); font: inherit; cursor: pointer; }
        .controls .next { padding: .8em 1.8em; border: 0; background: linear-gradient(180deg, var(--accent-light), var(--accent) 60%, var(--accent-dark)); color: var(--seal-ink); font-family: var(--font-title); font-weight: 700; letter-spacing: .14em; text-transform: uppercase; }
        .controls .ghost { padding: .7em 1.2em; }
        .controls .is-hidden { visibility: hidden; }
        .brand { letter-spacing: .2em; text-transform: uppercase; }
        canvas { position: fixed; inset: 0; pointer-events: none; }

        @media (max-width: 760px) {
            body { font-size: 14px; }
            .screen { padding: 1.4em 1.2em 1em; }
            .choices, .boards { grid-template-columns: 1fr; }
            .question h2 { font-size: 1.8em; }
            .welcome h1 { font-size: 3.4em; }
        }
        @media (prefers-reduced-motion: reduce) { [data-state].is-on, .rank { animation: none; } }
    </style>
</head>
<body>
    <canvas data-confetti aria-hidden="true"></canvas>
    <div class="screen" data-screen
         data-state-url="{{ route('quiz.screen.state', $wedding->quiz_key) }}"
         data-advance-url="{{ route('quiz.screen.advance', $wedding->quiz_key) }}">
        <header class="top">
            <span class="couple">{{ $wedding->couple_names }}</span>
            <span class="eyebrow" data-progress></span>
        </header>

        <main class="stage" aria-live="polite">
            {{-- Accueil : comment jouer. --}}
            <section class="welcome" data-state="accueil">
                <p class="eyebrow">{{ __('Pendant l\'attente') }}</p>
                <h1>{{ __('Le jeu des mariés') }}</h1>
                <div class="rule"></div>
                <p>{!! __('Ouvrez <strong>votre invitation OuiDay</strong> sur votre téléphone, rubrique <strong>« Le jeu des mariés »</strong>.') !!}<br>{{ __('Répondez vite : plus vous êtes rapide, plus vous gagnez de points !') }}</p>
                <p class="eyebrow" data-total-label></p>
            </section>

            {{-- Question en cours, puis bonne réponse. --}}
            <section class="question" data-state="question reponse">
                <div class="meta">
                    <span class="eyebrow" data-answers></span>
                    <span class="timer" data-timer></span>
                </div>
                <h2 data-question-text></h2>
                <div class="bar" data-bar-wrap><i data-bar></i></div>
                <div class="choices" data-choices></div>
            </section>

            {{-- Classement entre deux questions. --}}
            <section data-state="classement">
                <p class="eyebrow">{{ __('Le classement') }}</p>
                <div class="boards">
                    <div>
                        <h3>{{ __('Les meilleurs joueurs') }}</h3>
                        <div data-board="players"></div>
                    </div>
                    <div data-tables-col>
                        <h3>{{ __('Les tables') }}</h3>
                        <div data-board="tables"></div>
                    </div>
                </div>
            </section>

            {{-- Fin : le podium. --}}
            <section class="welcome" data-state="fin">
                <p class="eyebrow">{{ __('Partie terminée') }}</p>
                <h1>{{ __('Bravo à tous !') }}</h1>
                <div class="podium" data-podium></div>
                <p data-best-table></p>
            </section>
        </main>

        <footer class="controls">
            <span class="brand">OuiDay · <span data-players></span></span>
            <span>
                <button type="button" class="ghost" data-fullscreen>{{ __('Plein écran') }}</button>
                <button type="button" class="next" data-next title="{{ __('Barre d\'espace') }}"></button>
            </span>
        </footer>
    </div>

    <script>
        (function () {
            'use strict';

            var S = @js($strings);
            var screen = document.querySelector('[data-screen]');
            var csrf = document.querySelector('meta[name="csrf-token"]').content;
            var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var state = null;
            var deadline = 0, busy = false, autoRevealed = null, celebrated = false;

            var $ = function (sel) { return screen.querySelector(sel); };
            var fill = function (text, values) {
                return Object.keys(values).reduce(function (t, k) { return t.replace(':' + k, values[k]); }, text);
            };
            var esc = function (text) { var d = document.createElement('div'); d.textContent = text == null ? '' : text; return d.innerHTML; };

            function render(next) {
                var changed = !state || next.phase !== state.phase || next.question_id !== state.question_id;
                state = next;

                screen.querySelectorAll('[data-state]').forEach(function (el) {
                    var on = el.getAttribute('data-state').split(' ').indexOf(state.phase) >= 0;
                    if (on && changed) { el.classList.remove('is-on'); void el.offsetWidth; }
                    el.classList.toggle('is-on', on);
                });

                $('[data-players]').textContent = fill(S.players, { count: state.players });
                $('[data-total-label]').textContent = fill(S.total, { count: state.total });
                $('[data-progress]').textContent = state.question ? fill(S.progress, { n: state.question.number, total: state.question.total }) : '';

                var nextBtn = $('[data-next]');
                nextBtn.classList.toggle('is-hidden', state.phase === 'fin' || (state.phase === 'accueil' && !state.total));
                nextBtn.textContent = state.phase === 'classement' && !state.has_next ? S.next.last : (S.next[state.phase] || '');

                if (state.question) renderQuestion(changed);
                if (state.leaderboard) renderBoards();
                if (state.phase === 'fin' && changed && !celebrated) { celebrated = true; confetti(); }
            }

            function renderQuestion(changed) {
                var q = state.question;
                var revealed = state.phase === 'reponse';
                $('[data-question-text]').textContent = q.text;
                $('[data-answers]').textContent = fill(S.answers, { count: state.answers_count });
                $('[data-bar-wrap]').style.visibility = revealed ? 'hidden' : 'visible';
                $('[data-timer]').style.visibility = revealed ? 'hidden' : 'visible';
                if (!revealed) deadline = Date.now() + q.remaining * 1000;

                if (changed || revealed) {
                    var total = (state.distribution || []).reduce(function (a, b) { return a + b; }, 0) || 1;
                    $('[data-choices]').innerHTML = q.choices.map(function (text, i) {
                        var count = state.distribution ? state.distribution[i] : null;
                        var cls = revealed ? (i === q.correct ? ' is-right' : ' is-wrong') : '';
                        return '<div class="choice choice--' + i + cls + '">'
                            + (count !== null ? '<span class="fill" style="width:' + Math.round(count / total * 100) + '%"></span>' : '')
                            + '<span class="letter">' + 'ABCD'[i] + '</span><span>' + esc(text) + '</span>'
                            + (count !== null ? '<span class="count">' + count + '</span>' : '')
                            + '</div>';
                    }).join('');
                }
            }

            function rows(items, withTable) {
                if (!items.length) return '<p class="empty">—</p>';
                return items.map(function (p, i) {
                    return '<div class="rank"><span class="pos">' + (i + 1) + '</span><span class="name">' + esc(p.name)
                        + (withTable && p.table ? '<small>' + esc(p.table) + '</small>' : '')
                        + '</span><span class="pts">' + fill(S.points, { count: p.points.toLocaleString(document.documentElement.lang) }) + '</span></div>';
                }).join('');
            }

            function renderBoards() {
                var lb = state.leaderboard;
                $('[data-board="players"]').innerHTML = rows(lb.players, true);
                $('[data-board="tables"]').innerHTML = rows(lb.tables, false);
                $('[data-tables-col]').style.display = lb.tables.length ? '' : 'none';

                var order = [1, 0, 2];
                $('[data-podium]').innerHTML = order.filter(function (i) { return lb.players[i]; }).map(function (i) {
                    var p = lb.players[i];
                    return '<div class="step step--' + (i + 1) + '"><div class="who">' + esc(p.name) + '<small>'
                        + fill(S.points, { count: p.points.toLocaleString(document.documentElement.lang) }) + '</small></div><div class="block">' + (i + 1) + '</div></div>';
                }).join('');
                $('[data-best-table]').textContent = lb.tables[0] ? '★ ' + lb.tables[0].name + ' ★' : '';
            }

            function advance() {
                if (busy || !state || state.phase === 'fin') return;
                busy = true;
                fetch(screen.getAttribute('data-advance-url'), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({ phase: state.phase, question_id: state.question_id }),
                }).then(function (r) { return r.ok ? r.json() : null; })
                  .then(function (next) { if (next) render(next); })
                  .catch(function () {})
                  .then(function () { busy = false; });
            }

            function poll() {
                if (busy) return;
                fetch(screen.getAttribute('data-state-url'), { headers: { Accept: 'application/json' } })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (next) { if (next && !busy) render(next); })
                    .catch(function () { /* réseau coupé : on réessaie au prochain tour */ });
            }

            // Chrono : à zéro, la bonne réponse se révèle toute seule.
            (function tick() {
                if (state && state.phase === 'question' && state.question) {
                    var left = Math.max(0, deadline - Date.now());
                    var timer = $('[data-timer]');
                    timer.textContent = Math.ceil(left / 1000);
                    timer.classList.toggle('is-urgent', left < 5000);
                    $('[data-bar]').style.width = (left / (state.question.seconds * 1000) * 100) + '%';
                    if (left <= 0 && autoRevealed !== state.question_id) {
                        autoRevealed = state.question_id;
                        setTimeout(advance, 1200);
                    }
                }
                requestAnimationFrame(tick);
            })();

            // Confettis aux couleurs du thème, pour le podium.
            function confetti() {
                if (reduceMotion) return;
                var canvas = document.querySelector('[data-confetti]');
                var ctx = canvas.getContext('2d');
                canvas.width = innerWidth; canvas.height = innerHeight;
                var colors = getComputedStyle(document.documentElement).getPropertyValue('--petals').split(',').map(function (c) { return c.trim(); }).filter(Boolean);
                var pieces = Array.from({ length: 160 }, function () {
                    return { x: Math.random() * canvas.width, y: -Math.random() * canvas.height, r: 4 + Math.random() * 6, s: 1.5 + Math.random() * 3, a: Math.random() * 6, c: colors[Math.floor(Math.random() * colors.length)] || '#D9AE45' };
                });
                var start = performance.now();
                (function frame(now) {
                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                    pieces.forEach(function (p) {
                        p.y += p.s; p.a += .05; p.x += Math.sin(p.a);
                        ctx.fillStyle = p.c;
                        ctx.fillRect(p.x, p.y, p.r, p.r * .6);
                    });
                    if (now - start < 6000) requestAnimationFrame(frame); else ctx.clearRect(0, 0, canvas.width, canvas.height);
                })(start);
            }

            $('[data-next]').addEventListener('click', advance);
            document.addEventListener('keydown', function (e) {
                if (e.code === 'Space' || e.code === 'ArrowRight' || e.code === 'PageDown') { e.preventDefault(); advance(); }
            });
            $('[data-fullscreen]').addEventListener('click', function () {
                if (document.fullscreenElement) document.exitFullscreen(); else document.documentElement.requestFullscreen().catch(function () {});
            });

            render(@js($initial));
            setInterval(poll, 1500);
        })();
    </script>
</body>
</html>
