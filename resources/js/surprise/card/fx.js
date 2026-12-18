/**
 * Effets de particules sur un canvas plein écran : confettis et feux
 * d'artifice. La boucle ne tourne que tant qu'il reste des particules.
 */
export function createFx(canvas) {
    const context = canvas.getContext('2d');
    const particles = [];
    let running = false;
    let ratio = 1;

    const resize = () => {
        ratio = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = Math.round(window.innerWidth * ratio);
        canvas.height = Math.round(window.innerHeight * ratio);
    };
    resize();
    window.addEventListener('resize', resize);

    const frame = () => {
        context.clearRect(0, 0, canvas.width, canvas.height);
        context.globalCompositeOperation = 'lighter';

        for (let i = particles.length - 1; i >= 0; i--) {
            const p = particles[i];
            p.life -= p.decay;
            if (p.life <= 0) {
                if (p.onEnd) p.onEnd(p);
                particles.splice(i, 1);
                continue;
            }
            p.vx *= p.drag;
            p.vy = p.vy * p.drag + p.gravity;
            p.x += p.vx;
            p.y += p.vy;
            p.spin += p.spinSpeed;

            context.globalAlpha = Math.min(1, p.life * 1.5);
            context.fillStyle = p.color;
            if (p.kind === 'confetti') {
                context.globalCompositeOperation = 'source-over';
                context.save();
                context.translate(p.x * ratio, p.y * ratio);
                context.rotate(p.spin);
                context.fillRect((-p.size / 2) * ratio, (-p.size / 4) * ratio, p.size * ratio, (p.size / 2) * ratio * Math.abs(Math.cos(p.spin * 2)));
                context.restore();
                context.globalCompositeOperation = 'lighter';
            } else {
                context.beginPath();
                context.arc(p.x * ratio, p.y * ratio, p.size * ratio * (0.4 + p.life * 0.6), 0, Math.PI * 2);
                context.fill();
            }
        }

        context.globalAlpha = 1;
        if (particles.length) {
            requestAnimationFrame(frame);
        } else {
            running = false;
            context.clearRect(0, 0, canvas.width, canvas.height);
        }
    };

    const add = (particle) => {
        particles.push({ life: 1, drag: 0.98, gravity: 0, spin: 0, spinSpeed: 0, decay: 0.012, size: 2, ...particle });
        if (!running) {
            running = true;
            requestAnimationFrame(frame);
        }
    };

    // Sur un petit téléphone, moins de particules.
    const budget = (navigator.hardwareConcurrency ?? 4) <= 4 ? 0.6 : 1;

    return {
        confetti(colors, count = 120) {
            const width = window.innerWidth;
            for (let i = 0; i < count * budget; i++) {
                add({
                    kind: 'confetti',
                    x: Math.random() * width,
                    y: -20 - Math.random() * window.innerHeight * 0.5,
                    vx: (Math.random() - 0.5) * 2,
                    vy: 1.5 + Math.random() * 2.5,
                    gravity: 0.04,
                    drag: 0.995,
                    spinSpeed: (Math.random() - 0.5) * 0.3,
                    size: 6 + Math.random() * 6,
                    decay: 0.004 + Math.random() * 0.003,
                    color: colors[i % colors.length],
                });
            }
        },

        /** Explosion d'un feu d'artifice en (x, y). */
        burst(x, y, colors, count = 110) {
            const color = colors[Math.floor(Math.random() * colors.length)];
            const second = colors[Math.floor(Math.random() * colors.length)];
            for (let i = 0; i < count * budget; i++) {
                const angle = (Math.PI * 2 * i) / (count * budget) + Math.random() * 0.2;
                const speed = 2 + Math.random() * 4.5;
                add({
                    x,
                    y,
                    vx: Math.cos(angle) * speed,
                    vy: Math.sin(angle) * speed,
                    gravity: 0.03,
                    drag: 0.97,
                    size: 2.2 + Math.random() * 2,
                    decay: 0.007 + Math.random() * 0.007,
                    color: i % 3 === 0 ? second : color,
                });
            }
        },

        /** Fusée qui monte puis explose. */
        rocket(colors, x = null, targetY = null) {
            const startX = x ?? window.innerWidth * (0.2 + Math.random() * 0.6);
            const endY = targetY ?? window.innerHeight * (0.15 + Math.random() * 0.3);
            const height = window.innerHeight;
            const vy = -Math.sqrt(2 * 0.12 * (height - endY));
            add({
                x: startX,
                y: height,
                vx: (Math.random() - 0.5) * 0.8,
                vy,
                gravity: 0.12,
                drag: 1,
                size: 2.2,
                decay: 1 / Math.max(20, Math.abs(vy / 0.12)),
                color: '#FFF4D6',
                onEnd: (p) => this.burst(p.x, p.y, colors),
            });
        },

        clear() {
            particles.splice(0);
        },
    };
}
