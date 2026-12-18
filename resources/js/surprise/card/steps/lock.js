/**
 * Porte d'entrée de la carte.
 * - Avant l'heure : « Reviens le JJ/MM à minuit » et compte à rebours ;
 *   à zéro, la page se recharge et reçoit le contenu.
 * - Après : « Une surprise t'attend » et le bouton qui ouvre la carte
 *   (ce toucher autorise aussi gyroscope, son et micro).
 * - Aperçu : on montre l'écran fermé, puis on ouvre.
 */
import { requestMotionPermission } from '../device';
import { button, h, icon, reveal } from '../ui';

let timer = null;

export default {
    mount({ layer, payload, theme, api, done }) {
        theme.setDim(0.25);
        const name = payload.recipient || 'toi';

        if (payload.locked || payload.preview) {
            const target = new Date(payload.opensAt).getTime();
            const units = ['jours', 'heures', 'min', 's'].map((label) => {
                const value = h('strong', {}, '00');
                return { value, element: h('div', { class: 'card-count' }, [value, h('span', {}, label)]) };
            });

            const tick = () => {
                const left = Math.max(0, Math.floor((target - Date.now()) / 1000));
                const parts = [Math.floor(left / 86400), Math.floor((left % 86400) / 3600), Math.floor((left % 3600) / 60), left % 60];
                parts.forEach((part, i) => (units[i].value.textContent = String(part).padStart(2, '0')));
                if (left === 0 && payload.locked) {
                    clearInterval(timer);
                    window.location.reload();
                }
            };
            tick();
            timer = setInterval(tick, 1000);

            const opening = payload.opening ?? {};
            layer.append(
                h('section', { class: 'card-screen card-screen--center' }, [
                    reveal(h('div', { class: 'card-lock' }, icon('lock', 'card-icon card-icon--lg')), 100),
                    reveal(h('p', { class: 'card-eyebrow' }, `Une surprise pour ${name}`), 300),
                    reveal(h('h1', { class: 'card-title' }, [`Reviens le ${opening.day ?? ''}`, h('br'), `à ${opening.time ?? 'minuit'}`]), 500),
                    reveal(h('div', { class: 'card-counts' }, units.map((unit) => unit.element)), 800),
                    payload.preview
                        ? reveal(h('div', { class: 'card-actions' }, [
                              h('p', { class: 'card-hint' }, `Voici ce que ${name} verra avant l'heure.`),
                              button('Ouvrir la carte (aperçu)', async () => {
                                  clearInterval(timer);
                                  await requestMotionPermission();
                                  done();
                              }),
                          ]), 1100)
                        : null,
                ]),
            );
            return;
        }

        layer.append(
            h('section', { class: 'card-screen card-screen--center' }, [
                reveal(h('p', { class: 'card-eyebrow' }, payload.sender ? `De la part de ${payload.sender}` : 'Pour toi'), 200),
                reveal(h('h1', { class: 'card-title' }, [`${name},`, h('br'), 'une surprise t\'attend']), 500),
                reveal(h('p', { class: 'card-hint' }, 'Monte le son. Et garde ton téléphone en main.'), 900),
                reveal(h('div', { class: 'card-actions' }, button('Ouvrir', async () => {
                    await requestMotionPermission();
                    api.event('opened');
                    done();
                })), 1200),
            ]),
        );
    },

    unmount() {
        clearInterval(timer);
    },
};
