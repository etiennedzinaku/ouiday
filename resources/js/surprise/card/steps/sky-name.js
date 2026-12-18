/**
 * Le prénom se forme en étoiles dans le ciel. On invite à explorer le
 * ciel (téléphone tourné, ou doigt glissé), puis on continue.
 */
import { button, h, icon, reveal, wait } from '../ui';

export default {
    async mount({ layer, theme, payload, done }) {
        const isNewYear = payload.occasion === 'new_year';
        const subtitle = isNewYear ? `Bonne année ${payload.opening?.year ?? ''}`.trim() : 'Joyeux anniversaire';

        const duration = await theme.writeName(payload.recipient || 'Toi', { y: 0.4 });
        const hint = h('p', { class: 'card-hint card-hint--row' }, [icon('phone'), h('span', {}, 'Tourne ton téléphone pour explorer le ciel')]);

        layer.append(
            h('section', { class: 'card-screen card-screen--sky' }, [
                reveal(h('p', { class: 'card-eyebrow card-eyebrow--top' }, subtitle), 600),
                h('div', { class: 'card-spacer' }),
                reveal(hint, duration),
                reveal(h('div', { class: 'card-actions' }, button('Continuer', () => {
                    theme.fadeName();
                    done();
                })), duration + 1200),
            ]),
        );

        await wait(duration + 800);
        if (!theme.hasGyroscope()) {
            hint.lastChild.textContent = 'Glisse ton doigt pour explorer le ciel';
        }
    },
};
