/**
 * Envoi des invitations sur WhatsApp depuis l'espace couple.
 *
 * Beaucoup de téléphones ont deux applications : WhatsApp et WhatsApp
 * Business. Sur Android, on ouvre directement celle que le couple choisit
 * (lien « intent » avec le nom du paquet). Le choix peut être retenu sur
 * ce téléphone. Ailleurs (iPhone, ordinateur), on passe par wa.me.
 *
 * Chaque envoi est signalé au serveur (date d'envoi), sans quitter la page.
 */
const STORAGE_KEY = 'ouiday.whatsapp_app';

const PACKAGES = {
    whatsapp: 'com.whatsapp',
    business: 'com.whatsapp.w4b',
};

const read = () => {
    try {
        return localStorage.getItem(STORAGE_KEY) || 'ask';
    } catch {
        return 'ask';
    }
};

const write = (value) => {
    try {
        value === 'ask' ? localStorage.removeItem(STORAGE_KEY) : localStorage.setItem(STORAGE_KEY, value);
    } catch {
        // Stockage indisponible (navigation privée) : on redemandera.
    }
};

export default {
    isAndroid: /android/i.test(navigator.userAgent),

    // Application retenue sur ce téléphone : « ask », « whatsapp » ou « business ».
    app: read(),

    // Fenêtre de choix.
    open: false,
    remember: true,
    pending: null,

    get appLabel() {
        return { ask: 'Demander à chaque fois', whatsapp: 'WhatsApp', business: 'WhatsApp Business' }[this.app];
    },

    setApp(value) {
        this.app = value;
        write(value);
    },

    /**
     * Envoie un message. message = { phone, text, markUrl, onSent? }.
     * Sur Android, sans application retenue, on demande d'abord laquelle utiliser.
     */
    send(message) {
        if (this.isAndroid && this.app === 'ask') {
            this.pending = message;
            this.open = true;

            return;
        }

        this.launch(message, this.app);
    },

    choose(app) {
        if (this.remember) {
            this.setApp(app);
        }
        this.open = false;
        const message = this.pending;
        this.pending = null;
        if (message) {
            this.launch(message, app);
        }
    },

    cancel() {
        this.open = false;
        this.pending = null;
    },

    launch(message, app) {
        const waUrl = `https://wa.me/${message.phone || ''}?text=${encodeURIComponent(message.text)}`;

        if (this.isAndroid && PACKAGES[app]) {
            const query = (message.phone ? `phone=${message.phone}&` : '') + `text=${encodeURIComponent(message.text)}`;
            // Si l'application choisie n'est pas installée, Android ouvre wa.me à la place.
            window.location.href = `intent://send?${query}#Intent;scheme=whatsapp;package=${PACKAGES[app]};S.browser_fallback_url=${encodeURIComponent(waUrl)};end`;
        } else {
            window.open(waUrl, '_blank', 'noopener');
        }

        this.markSent(message);
    },

    markSent(message) {
        if (message.markUrl) {
            fetch(message.markUrl, {
                method: 'POST',
                keepalive: true,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    Accept: 'application/json',
                },
            }).catch(() => {});
        }
        message.onSent?.();
    },
};
