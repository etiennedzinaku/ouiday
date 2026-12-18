/**
 * Création d'une carte en mode conversation : une question par écran.
 * Chaque « Suivant » enregistre la réponse sur le serveur (brouillon
 * toujours à jour) ; l'écran atteint est retenu sur le téléphone pour
 * reprendre au même endroit.
 */
import { rememberCard } from './my-cards';
import { send } from './http';
import { read, write } from './storage';

const emptyQuiz = () => ({
    questions: [0, 1, 2].map(() => ({ question: '', answers: ['', '', ''] })),
});

export default (config) => ({
    screens: config.screens,
    state: config.state,
    urls: config.urls,
    index: 0,
    form: {},
    saving: false,
    error: '',
    forward: true,

    init() {
        this.form = this.formsFrom(this.state);
        const saved = read(this.stepKey(), 0);
        this.index = Math.min(Math.max(0, Number(saved) || 0), this.screens.length - 1);
        // Envoyé depuis le paiement : on va droit à la question oubliée.
        if (config.startAt) {
            this.go(config.startAt);
            this.error = 'Il manque cette réponse avant de payer.';
        }
        this.remember();
    },

    stepKey() {
        return `ouiday.surprise.step.${config.token}`;
    },

    formsFrom(state) {
        const content = state.content || {};

        return {
            recipient: { ...state.recipient },
            sender: { ...state.sender },
            age: { ...state.age },
            timezone: { ...state.timezone },
            opening: { ...state.opening },
            message: content.message ? JSON.parse(JSON.stringify(content.message)) : { mode: 'typed', text: '', strokes: [], ratio: 1 },
            quiz: content.quiz ? JSON.parse(JSON.stringify(content.quiz)) : emptyQuiz(),
            gift: content.gift ? { ...content.gift } : { title: '' },
        };
    },

    get screen() {
        return this.screens[this.index];
    },

    get progress() {
        return Math.round((this.index / (this.screens.length - 1)) * 100);
    },

    get name() {
        return (this.form.recipient.name || '').trim() || 'ton ami(e)';
    },

    question(screen) {
        return screen.question.replaceAll(':name', this.name);
    },

    is(key) {
        return this.screen.key === key;
    },

    isSkipped(key) {
        return this.state.skipped.includes(key);
    },

    photos() {
        return this.state.media.filter((media) => media.kind === 'photo');
    },

    voice() {
        return this.state.media.find((media) => media.kind === 'voice') || null;
    },

    /** Données envoyées pour l'écran affiché. */
    payload(key) {
        if (key === 'message') {
            const message = this.form.message;
            return message.mode === 'drawn'
                ? { mode: 'drawn', strokes: message.strokes, ratio: message.ratio }
                : { mode: 'typed', text: message.text };
        }

        return this.form[key] ?? {};
    },

    async next() {
        if (this.saving) return;
        const key = this.screen.key;

        if (key !== 'recap') {
            const saved = await this.save({ step: key, data: this.payload(key) });
            if (!saved) return;
        }

        this.move(1);
    },

    async skip() {
        if (this.saving) return;
        const saved = await this.save({ step: this.screen.key, skip: true });
        if (saved) this.move(1);
    },

    back() {
        this.error = '';
        this.move(-1);
    },

    go(key) {
        const target = this.screens.findIndex((screen) => screen.key === key);
        if (target >= 0) {
            this.forward = target > this.index;
            this.index = target;
            write(this.stepKey(), this.index);
        }
    },

    move(step) {
        this.forward = step > 0;
        this.index = Math.min(Math.max(0, this.index + step), this.screens.length - 1);
        this.error = '';
        write(this.stepKey(), this.index);
        window.scrollTo({ top: 0 });
        this.focusField();
    },

    /** Place le curseur dans le champ de la question (prénom, âge...). */
    focusField() {
        this.$nextTick(() => {
            const field = [...this.$root.querySelectorAll('section input[type="text"], section input[type="number"]')]
                .find((input) => input.offsetParent !== null);
            field?.focus({ preventScroll: true });
        });
    },

    async save(body) {
        this.saving = true;
        this.error = '';

        try {
            const json = await send('PATCH', this.urls.update, body);
            this.state = json.state;
            this.remember();
            return true;
        } catch (error) {
            this.error = error.message;
            return false;
        } finally {
            this.saving = false;
        }
    },

    remember() {
        rememberCard({
            token: config.token,
            name: this.state.recipient.name || '',
            occasion: config.occasion,
            url: window.location.pathname,
        });
    },
});
