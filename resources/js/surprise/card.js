/**
 * Point d'entrée de la page d'une carte surprise (lien cadeau ou aperçu).
 */
import '../../css/surprise-card.css';
import { startCard } from './card/engine';

const data = document.getElementById('card-data');

try {
    startCard(JSON.parse(data.textContent)).catch((error) => {
        console.error('[carte]', error);
    });
} catch (error) {
    console.error('[carte]', error);
}
