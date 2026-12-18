/** Compte à rebours jusqu'à une date (fin de l'offre de lancement...). */
export default (target) => ({
    days: 0,
    hours: 0,
    minutes: 0,
    seconds: 0,
    done: false,

    init() {
        const end = new Date(target).getTime();
        const tick = () => {
            const left = Math.max(0, Math.floor((end - Date.now()) / 1000));
            this.days = Math.floor(left / 86400);
            this.hours = Math.floor((left % 86400) / 3600);
            this.minutes = Math.floor((left % 3600) / 60);
            this.seconds = left % 60;
            this.done = left === 0;
        };
        tick();
        const timer = setInterval(() => (this.done ? clearInterval(timer) : tick()), 1000);
    },

    pad(value) {
        return String(value).padStart(2, '0');
    },
});
