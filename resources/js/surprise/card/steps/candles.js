/**
 * Bougies à souffler pour de vrai : le micro écoute le souffle et les
 * flammes vacillent puis s'éteignent. Plan B obligatoire : micro refusé,
 * absent ou bloqué par le navigateur (WhatsApp) → on touche les bougies.
 * Les bougies se touchent de toute façon à tout moment.
 *
 * Âge jusqu'à 30 ans : une bougie par année. Au-delà : des bougies en
 * forme de chiffres (« 45 »).
 */
import { listenBlow, vibrate } from '../device';
import { button, h, icon, reveal } from '../ui';

const MAX_SINGLE_CANDLES = 30;

let stopMic = null;
let blowTimer = null;

function flame() {
    return h('span', { class: 'card-flame' }, [h('span', { class: 'card-flame-core' })]);
}

function buildCandles(age) {
    const years = Math.max(1, Math.min(120, Number(age) || 1));

    if (years > MAX_SINGLE_CANDLES) {
        return String(years).split('').map((digit) => h('button', { type: 'button', class: 'card-candle card-candle--digit', 'aria-label': `Bougie ${digit}` }, [
            flame(),
            h('span', { class: 'card-candle-digit' }, digit),
        ]));
    }

    return Array.from({ length: years }, (_, i) => h('button', { type: 'button', class: 'card-candle', 'aria-label': `Bougie ${i + 1}` }, [
        flame(),
        h('span', { class: 'card-candle-stick' }),
    ]));
}

export default {
    mount({ layer, payload, theme, fx, colors, api, done }) {
        theme.setDim(0.45);
        const name = payload.recipient || 'toi';
        const candles = buildCandles(payload.age);
        let lit = candles.length;
        let blown = 0;
        let tapped = 0;
        let finished = false;

        const eyebrow = h('p', { class: 'card-eyebrow' }, 'Fais un vœu');
        const title = h('h1', { class: 'card-title card-title--sm' }, 'puis souffle sur les bougies');
        const status = h('p', { class: 'card-hint card-hint--row' }, [icon('mic'), h('span', {}, 'Le micro va écouter ton souffle.')]);
        const meter = h('div', { class: 'card-meter', hidden: true }, h('span'));
        const rows = Math.ceil(candles.length / 10);
        const cake = h('div', { class: 'card-cake', style: { '--cake-a': colors.cake[0], '--cake-b': colors.cake[1] } }, [
            h('div', { class: `card-candles card-candles--rows-${Math.min(3, rows)}` }, candles),
            h('div', { class: 'card-cake-top' }),
            h('div', { class: 'card-cake-body' }, [h('span', { class: 'card-cake-age' }, payload.age ? `${payload.age} ans` : '')]),
        ]);

        const actions = h('div', { class: 'card-actions' });

        const finish = () => {
            if (finished) return;
            finished = true;
            stopMic?.();
            stopMic = null;
            vibrate([80, 60, 120]);
            fx.confetti([...colors.fireworks, colors.cake[0]]);
            api.event('candles', { method: blown >= tapped ? 'blow' : 'tap' });
            eyebrow.textContent = 'Bravo !';
            title.textContent = `Joyeux anniversaire, ${name} !`;
            status.replaceChildren(h('span', {}, 'Que ton vœu se réalise.'));
            meter.hidden = true;
            actions.replaceChildren(reveal(button('Continuer', done), 1600));
        };

        const putOut = (candle, how) => {
            if (finished || candle.classList.contains('is-out')) return;
            candle.classList.add('is-out');
            candle.append(h('span', { class: 'card-smoke' }));
            how === 'blow' ? blown++ : tapped++;
            lit--;
            if (lit <= 0) finish();
        };

        candles.forEach((candle) => candle.addEventListener('click', () => {
            vibrate(15);
            putOut(candle, 'tap');
        }));

        const tapMode = (message) => {
            stopMic?.();
            stopMic = null;
            meter.hidden = true;
            status.replaceChildren(icon('hand'), h('span', {}, message));
            actions.replaceChildren();
        };

        const startBlowing = async () => {
            actions.replaceChildren(h('p', { class: 'card-hint' }, 'Autorise le micro…'));
            try {
                let last = 0;
                stopMic = await listenBlow((level, blowing) => {
                    meter.firstChild.style.transform = `scaleX(${level})`;
                    cake.style.setProperty('--blow', String(level));
                    const now = performance.now();
                    if (blowing && now - last > 140) {
                        last = now;
                        const remaining = candles.filter((candle) => !candle.classList.contains('is-out'));
                        const count = Math.max(1, Math.ceil(level * 3));
                        remaining.sort(() => Math.random() - 0.5).slice(0, count).forEach((candle) => putOut(candle, 'blow'));
                    }
                });
                meter.hidden = false;
                status.replaceChildren(icon('mic'), h('span', {}, 'Souffle fort vers le bas du téléphone !'));
                actions.replaceChildren(button('Je préfère toucher les bougies', () => tapMode('Touche les bougies pour les éteindre.'), 'ghost'));
            } catch {
                tapMode('Micro indisponible : touche les bougies pour les éteindre.');
            }
        };

        actions.append(
            button('Souffler', startBlowing),
            button('Toucher les bougies', () => tapMode('Touche les bougies pour les éteindre.'), 'ghost'),
        );

        layer.append(
            h('section', { class: 'card-screen card-screen--center' }, [
                reveal(eyebrow, 100),
                reveal(title, 300),
                reveal(cake, 500),
                reveal(h('div', { class: 'card-status' }, [status, meter]), 800),
                reveal(actions, 1000),
            ]),
        );
    },

    unmount() {
        stopMic?.();
        stopMic = null;
        clearInterval(blowTimer);
    },
};
