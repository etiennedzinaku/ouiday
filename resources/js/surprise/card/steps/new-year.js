/**
 * Nouvel an : compte à rebours de 10 secondes, puis feux d'artifice.
 * Secouer le téléphone (ou toucher le ciel) relance les feux, avec une
 * vibration sur Android.
 */
import { vibrate, watchShake } from '../device';
import { button, h, reveal, wait } from '../ui';

let stopShake = null;
let show = null;
let onTap = null;

export default {
    async mount({ layer, payload, fx, colors, theme, done }) {
        theme.setDim(0.2);
        const year = payload.opening?.year ?? new Date().getFullYear();
        const number = h('p', { class: 'card-countdown' });
        const screen = h('section', { class: 'card-screen card-screen--center' }, [reveal(h('p', { class: 'card-eyebrow' }, `Au revoir ${year - 1}`)), reveal(number)]);
        layer.append(screen);

        for (let second = 10; second > 0; second--) {
            number.textContent = String(second);
            number.classList.remove('is-beat');
            void number.offsetWidth;
            number.classList.add('is-beat');
            vibrate(second <= 3 ? 60 : 20);
            await wait(1000);
        }

        vibrate([120, 80, 120, 80, 300]);
        const launch = (count = 3) => {
            for (let i = 0; i < count; i++) setTimeout(() => fx.rocket(colors.fireworks), i * 180);
        };
        launch(5);
        let shots = 0;
        show = setInterval(() => {
            launch(shots < 8 ? 2 : 1);
            if (++shots > 14) clearInterval(show);
        }, 900);

        stopShake = watchShake(() => {
            vibrate([60, 40, 60]);
            launch(4);
        });
        onTap = (event) => {
            if (event.target.closest('button')) return;
            fx.rocket(colors.fireworks, event.clientX, event.clientY);
        };
        window.addEventListener('pointerdown', onTap);

        screen.replaceChildren(
            reveal(h('p', { class: 'card-eyebrow' }, `Bonne année ${year}`), 100),
            reveal(h('h1', { class: 'card-title' }, payload.recipient || 'Bonne année !'), 400),
            reveal(h('p', { class: 'card-hint' }, 'Secoue ton téléphone ou touche le ciel pour relancer les feux.'), 2500),
            reveal(h('div', { class: 'card-actions' }, button('Continuer', done)), 5000),
        );
    },

    unmount() {
        stopShake?.();
        clearInterval(show);
        window.removeEventListener('pointerdown', onTap);
    },
};
