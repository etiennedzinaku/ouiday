/** Fin de la carte : revoir, ou créer la sienne. */
import { button, h, icon, reveal } from '../ui';

export default {
    mount({ layer, payload, theme, fx, colors }) {
        theme.setDim(0.3);
        fx.confetti(colors.fireworks, 60);
        const name = payload.sender;

        layer.append(
            h('section', { class: 'card-screen card-screen--center' }, [
                reveal(h('div', { class: 'card-lock' }, icon('sparkle', 'card-icon card-icon--lg')), 100),
                reveal(h('p', { class: 'card-eyebrow' }, name ? `Avec tout l'amour de ${name}` : 'Avec tout notre amour'), 300),
                reveal(h('h1', { class: 'card-title card-title--sm' }, 'Toi aussi, fais une surprise à quelqu\'un'), 600),
                reveal(h('div', { class: 'card-actions' }, [
                    h('a', { class: 'card-button card-button--primary', href: payload.urls?.create ?? '/surprise' }, 'Crée la tienne'),
                    button([icon('replay', 'card-icon card-icon--sm'), ' Revoir'], () => window.location.reload(), 'ghost'),
                ]), 1000),
            ]),
        );
    },
};
