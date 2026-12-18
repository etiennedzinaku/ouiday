/**
 * Message écrit au doigt. On enregistre chaque trait comme une suite de
 * points [x, y, t] (x et y de 0 à 1000, t en millisecondes) pour pouvoir
 * le rejouer trait par trait sur la carte.
 */
const MAX_POINTS = 8000;

export default () => ({
    drawing: false,
    current: null,
    startedAt: 0,
    full: false,

    init() {
        // La zone peut être cachée à sa création (autre écran affiché) : on la
        // mesure dès qu'elle prend sa taille, puis à chaque changement.
        this.onResize = () => {
            if (this.resize()) this.redraw();
        };
        if (window.ResizeObserver) {
            this.observer = new ResizeObserver(this.onResize);
            this.observer.observe(this.$refs.canvas);
        }
        window.addEventListener('resize', this.onResize);
        this.$nextTick(this.onResize);
    },

    destroy() {
        this.observer?.disconnect();
        window.removeEventListener('resize', this.onResize);
    },

    get strokes() {
        return this.form.message.strokes || (this.form.message.strokes = []);
    },

    /** Ajuste la zone à sa taille affichée ; false si elle est cachée ou inchangée. */
    resize() {
        const canvas = this.$refs.canvas;
        const ratio = window.devicePixelRatio || 1;
        const { width, height } = canvas.getBoundingClientRect();
        const pixelWidth = Math.round(width * ratio);
        const pixelHeight = Math.round(height * ratio);

        if (!width || !height || (canvas.width === pixelWidth && canvas.height === pixelHeight)) {
            return false;
        }

        canvas.width = pixelWidth;
        canvas.height = pixelHeight;
        this.form.message.ratio = Math.round((width / height) * 1000) / 1000;
        return true;
    },

    context() {
        const context = this.$refs.canvas.getContext('2d');
        const ratio = window.devicePixelRatio || 1;
        context.lineCap = 'round';
        context.lineJoin = 'round';
        context.strokeStyle = '#F6E7B8';
        context.lineWidth = 3.2 * ratio;
        return context;
    },

    point(event) {
        const box = this.$refs.canvas.getBoundingClientRect();
        const clamp = (value) => Math.min(1000, Math.max(0, Math.round(value)));
        return [
            clamp(((event.clientX - box.left) / box.width) * 1000),
            clamp(((event.clientY - box.top) / box.height) * 1000),
            Math.round(performance.now() - this.startedAt),
        ];
    },

    totalPoints() {
        return this.strokes.reduce((total, stroke) => total + stroke.length, 0);
    },

    start(event) {
        this.onResize();
        if (this.totalPoints() >= MAX_POINTS) {
            this.full = true;
            return;
        }
        event.preventDefault();
        this.$refs.canvas.setPointerCapture?.(event.pointerId);
        this.drawing = true;
        this.startedAt = performance.now();
        this.current = [this.point(event)];
        this.strokes.push(this.current);
        this.redraw();
    },

    move(event) {
        if (!this.drawing) return;
        event.preventDefault();
        if (this.totalPoints() >= MAX_POINTS) {
            this.full = true;
            this.end();
            return;
        }
        this.current.push(this.point(event));
        this.drawLast();
    },

    end() {
        this.drawing = false;
        this.current = null;
    },

    drawStroke(context, stroke) {
        const canvas = this.$refs.canvas;
        const x = (value) => (value / 1000) * canvas.width;
        const y = (value) => (value / 1000) * canvas.height;
        context.beginPath();
        context.moveTo(x(stroke[0][0]), y(stroke[0][1]));
        if (stroke.length === 1) {
            context.lineTo(x(stroke[0][0]) + 0.1, y(stroke[0][1]));
        }
        for (let i = 1; i < stroke.length; i++) {
            context.lineTo(x(stroke[i][0]), y(stroke[i][1]));
        }
        context.stroke();
    },

    drawLast() {
        const stroke = this.current;
        if (stroke && stroke.length > 1) {
            this.drawStroke(this.context(), stroke.slice(-2));
        }
    },

    redraw() {
        const canvas = this.$refs.canvas;
        const context = this.context();
        context.clearRect(0, 0, canvas.width, canvas.height);
        this.strokes.forEach((stroke) => stroke.length && this.drawStroke(context, stroke));
    },

    undo() {
        this.strokes.pop();
        this.full = false;
        this.redraw();
    },

    clear() {
        this.strokes.splice(0);
        this.full = false;
        this.redraw();
    },
});
