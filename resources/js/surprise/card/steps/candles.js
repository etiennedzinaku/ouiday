/**
 * Bougies d'anniversaire, en scène : de fines bougies d'ivoire posées en
 * cercle sur un sol miroir, l'âge gravé en or au centre. Les flammes sont
 * dessinées (cœur blanc, corps ambré, base bleutée, halo), vacillent, se
 * couchent quand on souffle dans le micro, puis s'éteignent dans un filet
 * de fumée. Chaque bougie éteinte assombrit la pièce.
 *
 * Plan B obligatoire : micro refusé, absent ou bloqué (WhatsApp) → on
 * touche les flammes. On peut d'ailleurs les toucher à tout moment.
 *
 * Tout est pré-dessiné une fois (flamme, halo, bougies), puis simplement
 * posé à chaque image : léger, même sur un petit Android.
 */
import { listenBlow, vibrate } from '../device';
import { button, h, icon, reveal, wait } from '../ui';

const MAX_CANDLES = 60;

let stopMic = null;
let frame = 0;
let cleanup = [];

/** Flamme vue de face, pointe en haut, base au point (64, 150). */
function flameSprite() {
    const canvas = document.createElement('canvas');
    canvas.width = 128;
    canvas.height = 160;
    const c = canvas.getContext('2d');
    c.globalCompositeOperation = 'lighter';

    const drop = (width, height, baseY) => {
        c.beginPath();
        c.moveTo(64, baseY - height);
        c.bezierCurveTo(64 + width * 0.25, baseY - height * 0.62, 64 + width, baseY - height * 0.38, 64 + width * 0.82, baseY - height * 0.14);
        c.bezierCurveTo(64 + width * 0.6, baseY + height * 0.04, 64 - width * 0.6, baseY + height * 0.04, 64 - width * 0.82, baseY - height * 0.14);
        c.bezierCurveTo(64 - width, baseY - height * 0.38, 64 - width * 0.25, baseY - height * 0.62, 64, baseY - height);
        c.closePath();
    };

    // Corps ambré, bords qui se fondent.
    let gradient = c.createRadialGradient(64, 118, 4, 64, 100, 62);
    gradient.addColorStop(0, 'rgba(255, 214, 140, 0.95)');
    gradient.addColorStop(0.45, 'rgba(255, 150, 50, 0.75)');
    gradient.addColorStop(1, 'rgba(200, 70, 10, 0)');
    c.fillStyle = gradient;
    drop(22, 120, 150);
    c.fill();

    // Cœur presque blanc.
    gradient = c.createRadialGradient(64, 128, 2, 64, 118, 30);
    gradient.addColorStop(0, 'rgba(255, 255, 250, 1)');
    gradient.addColorStop(0.6, 'rgba(255, 240, 200, 0.8)');
    gradient.addColorStop(1, 'rgba(255, 220, 150, 0)');
    c.fillStyle = gradient;
    drop(11, 62, 146);
    c.fill();

    // Base bleutée, autour de la mèche.
    gradient = c.createRadialGradient(64, 146, 1, 64, 146, 12);
    gradient.addColorStop(0, 'rgba(110, 150, 255, 0.55)');
    gradient.addColorStop(1, 'rgba(60, 90, 255, 0)');
    c.fillStyle = gradient;
    c.beginPath();
    c.ellipse(64, 145, 9, 7, 0, 0, Math.PI * 2);
    c.fill();

    return canvas;
}

/** Halo chaud autour d'une flamme. */
function haloSprite() {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = 256;
    const c = canvas.getContext('2d');
    const gradient = c.createRadialGradient(128, 128, 0, 128, 128, 128);
    gradient.addColorStop(0, 'rgba(255, 190, 110, 0.38)');
    gradient.addColorStop(0.25, 'rgba(255, 160, 80, 0.14)');
    gradient.addColorStop(1, 'rgba(255, 140, 60, 0)');
    c.fillStyle = gradient;
    c.fillRect(0, 0, 256, 256);
    return canvas;
}

/** Bougie d'ivoire effilée, éclairée par le haut. */
function candleSprite(width, height, ratio) {
    const canvas = document.createElement('canvas');
    canvas.width = Math.ceil(width * ratio) + 4;
    canvas.height = Math.ceil(height * ratio) + 4;
    const c = canvas.getContext('2d');
    c.scale(ratio, ratio);
    const top = width * 0.8;

    c.beginPath();
    c.moveTo((width - top) / 2, 2);
    c.lineTo((width + top) / 2, 2);
    c.lineTo(width, height);
    c.lineTo(0, height);
    c.closePath();

    // Modelé de la cire : ombre, lumière, ombre.
    const side = c.createLinearGradient(0, 0, width, 0);
    side.addColorStop(0, '#5E554B');
    side.addColorStop(0.22, '#D9CFBE');
    side.addColorStop(0.42, '#FBF5E9');
    side.addColorStop(0.62, '#E6DCCB');
    side.addColorStop(1, '#3E3730');
    c.fillStyle = side;
    c.fill();

    // La lumière de la flamme chauffe le haut de la cire.
    const warm = c.createLinearGradient(0, 0, 0, height);
    warm.addColorStop(0, 'rgba(255, 190, 110, 0.55)');
    warm.addColorStop(0.35, 'rgba(255, 170, 90, 0.08)');
    warm.addColorStop(1, 'rgba(0, 0, 0, 0.35)');
    c.fillStyle = warm;
    c.fill();

    // Cuvette de cire fondue et mèche.
    c.fillStyle = 'rgba(255, 236, 200, 0.9)';
    c.beginPath();
    c.ellipse(width / 2, 3, top / 2, Math.max(1, top * 0.18), 0, 0, Math.PI * 2);
    c.fill();
    return canvas;
}

export default {
    mount({ layer, payload, theme, fx, api, done }) {
        theme.setDim(0.82);
        const name = payload.recipient || 'toi';
        const age = Math.max(1, Math.min(120, Number(payload.age) || 1));
        const count = Math.min(age, MAX_CANDLES);

        const canvas = h('canvas', { class: 'card-candles-scene', 'aria-label': `${count} bougies à éteindre` });
        const context = canvas.getContext('2d');
        const flame = flameSprite();
        const halo = haloSprite();
        let ratio = 1;
        let width = 0;
        let height = 0;
        let candles = [];
        let smoke = [];
        let blow = 0;
        let finished = false;
        let light = 1;
        let blown = 0;
        let centerY = 0;
        let tapped = 0;

        const layout = () => {
            ratio = Math.min(window.devicePixelRatio || 1, 2);
            width = window.innerWidth;
            height = window.innerHeight;
            canvas.width = Math.round(width * ratio);
            canvas.height = Math.round(height * ratio);

            const centerX = width / 2;
            // Sur un écran bas (ordinateur), la scène remonte pour laisser la place aux boutons.
            centerY = Math.min(height * 0.6, height - 230);
            const radiusX = Math.min(width * 0.4, 230);
            const radiusY = radiusX * 0.3;
            const baseHeight = Math.max(48, Math.min(height * 0.12, 104)) * (count > 30 ? 0.8 : 1);
            const previous = candles;

            candles = Array.from({ length: count }, (_, i) => {
                const angle = (Math.PI * 2 * i) / count - Math.PI / 2 + (count % 2 ? 0 : Math.PI / count);
                const depth = (Math.sin(angle) + 1) / 2; // 0 au fond, 1 devant
                const scale = 0.58 + depth * 0.42;
                const candleHeight = baseHeight * scale * (0.9 + ((i * 7) % 5) * 0.04);
                const candleWidth = Math.max(5, candleHeight * 0.1);
                const old = previous[i];

                return {
                    x: centerX + Math.cos(angle) * radiusX,
                    y: centerY + Math.sin(angle) * radiusY,
                    depth,
                    scale,
                    width: candleWidth,
                    height: candleHeight,
                    sprite: candleSprite(candleWidth, candleHeight, ratio),
                    phase: i * 1.7,
                    out: old?.out ?? false,
                    flame: old?.flame ?? 1,
                    ember: old?.ember ?? 0,
                };
            }).sort((a, b) => a.depth - b.depth);
        };
        layout();
        window.addEventListener('resize', layout);
        cleanup.push(() => window.removeEventListener('resize', layout));

        const lit = () => candles.filter((candle) => !candle.out);

        const drawAge = (alpha) => {
            const size = Math.min(width * 0.42, height * 0.3, 210);
            context.save();
            context.font = `italic 300 ${size * ratio}px "Cormorant Garamond", Georgia, serif`;
            context.textAlign = 'center';
            context.textBaseline = 'alphabetic';
            const y = centerY * ratio + size * 0.1 * ratio;
            const gradient = context.createLinearGradient(0, y - size * ratio, 0, y);
            gradient.addColorStop(0, `rgba(255, 244, 214, ${0.75 * alpha})`);
            gradient.addColorStop(0.55, `rgba(214, 178, 106, ${0.55 * alpha})`);
            gradient.addColorStop(1, `rgba(120, 90, 40, ${0.15 * alpha})`);
            context.fillStyle = gradient;
            context.fillText(String(age), (width / 2) * ratio, y);
            context.restore();
        };

        const drawFlame = (candle, time, mirror = false) => {
            if (candle.flame <= 0.01) return;
            const flicker = 1 + 0.07 * Math.sin(time * 0.013 + candle.phase) + 0.05 * Math.sin(time * 0.031 + candle.phase * 2);
            const lean = 0.08 * Math.sin(time * 0.0021 + candle.phase) + blow * 0.75 * (0.6 + 0.4 * Math.sin(time * 0.02 + candle.phase));
            const flameHeight = candle.height * 0.5 * candle.flame * flicker * (1 - blow * 0.35);
            const flameWidth = candle.height * 0.4 * candle.flame * (1 + blow * 0.25);
            const tipY = candle.y - candle.height;

            context.save();
            context.globalCompositeOperation = 'lighter';
            context.translate(candle.x * ratio, (mirror ? candle.y + candle.height : tipY) * ratio);
            if (mirror) context.scale(1, -1);

            const haloSize = flameHeight * 4.2 * ratio;
            context.globalAlpha = (mirror ? 0.25 : 0.9) * candle.flame;
            context.drawImage(halo, -haloSize / 2, -haloSize / 2 - flameHeight * 0.45 * ratio, haloSize, haloSize);

            context.transform(1, 0, -lean, 1, 0, 0);
            context.globalAlpha = (mirror ? 0.28 : 1) * Math.min(1, candle.flame * 1.4);
            context.drawImage(flame, (-flameWidth / 2) * ratio, -flameHeight * ratio, flameWidth * ratio, flameHeight * ratio);
            context.restore();
        };

        const draw = (time) => {
            context.clearRect(0, 0, canvas.width, canvas.height);
            const target = lit().length / count;
            light += (target - light) * 0.05;

            // Lumière chaude sur le sol miroir, proportionnelle aux bougies allumées.
            const floorY = centerY;
            const pool = context.createRadialGradient(width / 2 * ratio, floorY * ratio, 0, width / 2 * ratio, floorY * ratio, Math.min(width, 520) * 0.7 * ratio);
            pool.addColorStop(0, `rgba(255, 170, 90, ${0.22 * light})`);
            pool.addColorStop(1, 'rgba(255, 150, 70, 0)');
            context.fillStyle = pool;
            context.fillRect(0, 0, canvas.width, canvas.height);

            // Horizon du miroir.
            const horizon = context.createLinearGradient(0, 0, canvas.width, 0);
            horizon.addColorStop(0, 'rgba(233, 215, 168, 0)');
            horizon.addColorStop(0.5, `rgba(233, 215, 168, ${0.08 + 0.12 * light})`);
            horizon.addColorStop(1, 'rgba(233, 215, 168, 0)');
            context.fillStyle = horizon;
            context.fillRect(0, (floorY - height * 0.07) * ratio, canvas.width, Math.max(1, ratio));

            const front = candles.filter((candle) => candle.depth >= 0.5);
            const back = candles.filter((candle) => candle.depth < 0.5);

            // Reflets dans le miroir, très atténués.
            for (const candle of candles) {
                context.save();
                context.globalAlpha = 0.16 * (0.4 + light * 0.6);
                context.translate(candle.x * ratio, candle.y * ratio);
                context.scale(1, -1);
                context.drawImage(candle.sprite, (-candle.width / 2) * ratio, -candle.height * ratio, candle.sprite.width, candle.sprite.height);
                context.restore();
                drawFlame(candle, time, true);
            }

            const drawCandle = (candle) => {
                context.globalAlpha = 0.55 + 0.45 * candle.scale;
                context.drawImage(candle.sprite, (candle.x - candle.width / 2) * ratio, (candle.y - candle.height) * ratio, candle.sprite.width, candle.sprite.height);
                context.globalAlpha = 1;
                // Mèche, et braise qui s'éteint.
                context.fillStyle = candle.ember > 0 ? `rgba(255, ${80 + 100 * candle.ember}, 40, ${0.5 + candle.ember * 0.5})` : '#1A1410';
                context.fillRect((candle.x - 0.6) * ratio, (candle.y - candle.height - 4 * candle.scale) * ratio, 1.2 * ratio, 4 * candle.scale * ratio);
                drawFlame(candle, time);
            };

            back.forEach(drawCandle);
            drawAge(0.35 + light * 0.65);
            front.forEach(drawCandle);

            // Fumée.
            context.globalCompositeOperation = 'source-over';
            for (let i = smoke.length - 1; i >= 0; i--) {
                const puff = smoke[i];
                puff.life -= 0.008;
                if (puff.life <= 0) {
                    smoke.splice(i, 1);
                    continue;
                }
                puff.y -= puff.speed;
                puff.x += Math.sin((1 - puff.life) * 6 + puff.phase) * 0.35;
                puff.size += 0.12;
                context.globalAlpha = puff.life * 0.22;
                context.fillStyle = '#C9C6CF';
                context.beginPath();
                context.arc(puff.x * ratio, puff.y * ratio, puff.size * ratio, 0, Math.PI * 2);
                context.fill();
            }
            context.globalAlpha = 1;

            // Flammes qui meurent et braises qui refroidissent.
            for (const candle of candles) {
                if (candle.out) {
                    candle.flame = Math.max(0, candle.flame - 0.09);
                    candle.ember = Math.max(0, candle.ember - 0.006);
                }
            }

            frame = requestAnimationFrame(draw);
        };
        frame = requestAnimationFrame(draw);

        const eyebrow = h('p', { class: 'card-eyebrow' }, 'Fais un vœu');
        const title = h('h1', { class: 'card-title card-title--sm' }, 'puis souffle les bougies');
        const status = h('p', { class: 'card-hint card-hint--row' }, [icon('mic'), h('span', {}, 'Ton téléphone écoute ton souffle.')]);
        const meter = h('div', { class: 'card-meter', hidden: true }, h('span'));
        const actions = h('div', { class: 'card-actions' });

        const finish = async () => {
            if (finished) return;
            finished = true;
            stopMic?.();
            stopMic = null;
            blow = 0;
            meter.hidden = true;
            api.event('candles', { method: blown >= tapped ? 'blow' : 'tap' });
            actions.replaceChildren();
            status.replaceChildren();

            await wait(900);
            vibrate([60, 80, 140]);
            fx.goldDust(width / 2, height * 0.55, 90, width * 0.6);
            fx.goldLeaf(60);
            eyebrow.textContent = `${age} ans`;
            title.replaceChildren('Joyeux anniversaire,', h('br'), name);
            title.classList.remove('card-title--sm');
            status.replaceChildren(h('span', {}, 'Que ton vœu se réalise.'));
            actions.replaceChildren(reveal(button('Continuer', done), 1800));
        };

        const putOut = (candle, how) => {
            if (finished || candle.out) return;
            candle.out = true;
            candle.ember = 1;
            how === 'blow' ? blown++ : tapped++;
            for (let i = 0; i < 6; i++) {
                smoke.push({
                    x: candle.x,
                    y: candle.y - candle.height - 6,
                    size: 1.5 * candle.scale,
                    speed: 0.5 + Math.random() * 0.4,
                    life: 1 - i * 0.08,
                    phase: Math.random() * 6,
                });
            }
            if (!lit().length) finish();
        };

        // Toucher une flamme (ou sa bougie) l'éteint.
        canvas.addEventListener('pointerdown', (event) => {
            const box = canvas.getBoundingClientRect();
            const x = event.clientX - box.left;
            const y = event.clientY - box.top;
            let best = null;
            let bestDistance = 44;
            for (const candle of lit()) {
                const distance = Math.hypot(candle.x - x, candle.y - candle.height * 0.85 - y);
                if (distance < bestDistance) {
                    best = candle;
                    bestDistance = distance;
                }
            }
            if (best) {
                vibrate(12);
                putOut(best, 'tap');
            }
        });

        const tapMode = (message) => {
            stopMic?.();
            stopMic = null;
            blow = 0;
            meter.hidden = true;
            status.replaceChildren(icon('hand'), h('span', {}, message));
            actions.replaceChildren();
        };

        const startBlowing = async () => {
            actions.replaceChildren(h('p', { class: 'card-hint' }, 'Autorise le micro…'));
            try {
                let last = 0;
                stopMic = await listenBlow((level, blowing) => {
                    blow += (level - blow) * 0.3;
                    meter.firstChild.style.transform = `scaleX(${level})`;
                    const now = performance.now();
                    if (blowing && now - last > 160) {
                        last = now;
                        // Le souffle éteint d'abord les bougies de devant.
                        const remaining = lit().sort((a, b) => b.depth - a.depth);
                        const amount = Math.max(1, Math.ceil(level * Math.max(2, count / 8)));
                        remaining.slice(0, amount).forEach((candle) => putOut(candle, 'blow'));
                    }
                });
                meter.hidden = false;
                status.replaceChildren(icon('mic'), h('span', {}, 'Souffle fort, vers le bas du téléphone.'));
                actions.replaceChildren(button('Je préfère toucher les flammes', () => tapMode('Touche les flammes pour les éteindre.'), 'ghost'));
            } catch {
                tapMode('Micro indisponible : touche les flammes pour les éteindre.');
            }
        };

        actions.append(
            button([icon('mic', 'card-icon card-icon--sm'), ' Souffler'], startBlowing),
            button('Toucher les flammes', () => tapMode('Touche les flammes pour les éteindre.'), 'ghost'),
        );

        layer.append(
            canvas,
            h('section', { class: 'card-screen card-screen--stage' }, [
                h('div', { class: 'card-stage-top' }, [reveal(eyebrow, 300), reveal(title, 600)]),
                h('div', { class: 'card-stage-bottom' }, [reveal(h('div', { class: 'card-status' }, [status, meter]), 1200), reveal(actions, 1500)]),
            ]),
        );
    },

    unmount() {
        stopMic?.();
        stopMic = null;
        cancelAnimationFrame(frame);
        cleanup.forEach((fn) => fn());
        cleanup = [];
    },
};
