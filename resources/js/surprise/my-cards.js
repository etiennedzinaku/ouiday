/**
 * « Mes cartes » : les cartes créées sur ce téléphone, mémorisées dans le
 * navigateur (aucun compte). Chaque carte garde son lien privé.
 */
import { read, write } from './storage';

const KEY = 'ouiday.surprise.cards';

export function rememberCard(card) {
    const cards = read(KEY, []).filter((item) => item && item.token !== card.token);
    cards.unshift({ ...card, updatedAt: Date.now() });
    write(KEY, cards.slice(0, 30));
}

export default () => ({
    cards: [],

    init() {
        this.cards = read(KEY, []).filter((card) => card && card.token && card.url);
    },

    label(card) {
        return card.name ? `Ta carte pour ${card.name}` : 'Ta carte en cours';
    },
});
