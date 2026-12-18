/**
 * Moteur des cartes surprises : charge le thème, puis enchaîne les
 * modules (verrou, prénom, bougies...). Chaque module est un fichier
 * indépendant, chargé seulement si la carte en a besoin.
 *
 * Un module ne doit jamais bloquer la carte : s'il plante, on passe au
 * suivant ; s'il attend trop longtemps, un discret bouton « suivant »
 * apparaît.
 */
import { createFx } from './fx';
import { createRng } from './rng';
import { h, icon } from './ui';

const THEMES = {
    'ciel-de-lome': () => import('./themes/ciel-de-lome'),
};

const STEPS = {
    lock: () => import('./steps/lock'),
    'sky-name': () => import('./steps/sky-name'),
    candles: () => import('./steps/candles'),
    'new-year': () => import('./steps/new-year'),
    outro: () => import('./steps/outro'),
};

/** Délai avant le bouton de secours « suivant » sur un module. */
const RESCUE_AFTER = 30000;

export async function startCard(payload) {
    const rng = createRng(payload.seed || payload.recipient || 'ouiday');
    const sky = h('canvas', { class: 'card-sky', 'aria-hidden': 'true' });
    const fxCanvas = h('canvas', { class: 'card-fx', 'aria-hidden': 'true' });
    const layer = h('main', { class: 'card-layer' });
    document.body.append(sky, fxCanvas, filmGrain(), h('div', { class: 'card-vignette', 'aria-hidden': 'true' }), layer);

    if (payload.preview) {
        document.body.append(watermark(payload));
    }

    const themeModule = await (THEMES[payload.theme] ?? THEMES['ciel-de-lome'])();
    const colors = themeModule.palette(rng);
    const theme = themeModule.createTheme({ canvas: sky, rng, colors });
    theme.start();

    const fx = createFx(fxCanvas);
    const api = createApi(payload);

    for (const step of payload.steps) {
        const loader = STEPS[step.key];
        if (!loader) continue;

        await runStep(loader, {
            layer,
            theme,
            fx,
            rng,
            colors,
            payload,
            data: step.data ?? {},
            api,
        });
    }
}

async function runStep(loader, context) {
    let module = null;
    let rescue = null;

    try {
        module = (await loader()).default;
        await new Promise((resolve, reject) => {
            const done = () => resolve();
            rescue = setTimeout(() => {
                context.layer.append(h('button', { type: 'button', class: 'card-rescue', 'aria-label': 'Continuer', onclick: done }, icon('next')));
            }, RESCUE_AFTER);

            try {
                const result = module.mount({ ...context, done });
                result?.catch?.(reject);
            } catch (error) {
                reject(error);
            }
        });
    } catch (error) {
        console.error('[carte] module ignoré', error);
    } finally {
        clearTimeout(rescue);
        try {
            module?.unmount?.(context);
        } catch {
            // On nettoie quand même l'écran.
        }
        context.layer.replaceChildren();
        context.theme.setDim(0);
    }
}

/** Gestes notés pour l'expéditeur. Rien n'est envoyé pendant l'aperçu. */
function createApi(payload) {
    return {
        event(event, data = {}) {
            if (payload.preview || !payload.urls?.event) return;
            try {
                fetch(payload.urls.event, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                    body: JSON.stringify({ event, ...data }),
                    keepalive: true,
                }).catch(() => {});
            } catch {
                // Hors ligne : la carte continue.
            }
        },
    };
}

/** Grain de pellicule : une petite texture de bruit, tirée une fois et animée en CSS. */
function filmGrain() {
    const grain = h('div', { class: 'card-grain', 'aria-hidden': 'true' });
    try {
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = 160;
        const context = canvas.getContext('2d');
        const image = context.createImageData(160, 160);
        for (let i = 0; i < image.data.length; i += 4) {
            const value = Math.random() * 255;
            image.data[i] = image.data[i + 1] = image.data[i + 2] = value;
            image.data[i + 3] = 255;
        }
        context.putImageData(image, 0, 0);
        grain.style.backgroundImage = `url(${canvas.toDataURL('image/png')})`;
    } catch {
        // Sans grain, la carte reste belle.
    }
    return grain;
}

/** Filigrane de l'aperçu, et retour à la création. */
function watermark(payload) {
    const marks = Array.from({ length: 14 }, () => h('span', {}, 'OuiDay · aperçu'));
    return h('div', { class: 'card-watermark-wrap' }, [
        h('div', { class: 'card-watermark', 'aria-hidden': 'true' }, marks),
        payload.urls?.back ? h('a', { class: 'card-preview-back', href: payload.urls.back }, 'Revenir à ma carte') : null,
    ]);
}

