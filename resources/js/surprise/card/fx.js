/**
 * Effets de lumière sur un canvas plein écran : feuilles d'or, poussière
 * dorée et feux d'artifice à traînées. La boucle ne tourne que tant qu'il
 * reste des particules ; les traînées s'effacent doucement d'une image à
 * l'autre (pas d'effacement brutal).
 */
const GOLD_DARK = [138, 104, 44];
const GOLD_LIGHT = [255, 241, 196];

const mix = (a, b, t) => `rgb(${Math.round(a[0] + (b[0] - a[0]) * t)}, ${Math.round(a[1] + (b[1] - a[1]) * t)}, ${Math.round(a[2] + (b[2] - a[2]) * t)})`;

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

    // Sur un petit téléphone, moins de particules.
    const budget = (navigator.hardwareConcurrency ?? 4) <= 4 ? 0.6 : 1;

    const frame = () => {
        // Les traînées : on estompe l'image précédente au lieu de l'effacer.
        context.globalCompositeOperation = 'destination-out';
        context.fillStyle = 'rgba(0, 0, 0, 0.38)';
        context.fillRect(0, 0, canvas.width, canvas.height);

        for (let i = particles.length - 1; i >= 0; i--) {
            const p = particles[i];
            p.life -= p.decay;
            if (p.life <= 0) {
                p.onEnd?.(p);
                particles.splice(i, 1);
                continue;
            }
            p.vx *= p.drag;
            p.vy = p.vy * p.drag + p.gravity;
            p.x += p.vx + (p.sway ? Math.sin(p.life * 20 + p.phase) * p.sway : 0);
            p.y += p.vy;
            p.spin += p.spinSpeed;

            if (p.kind === 'leaf') {
                // Feuille d'or : sa couleur miroite selon l'angle.
                context.globalCompositeOperation = 'source-over';
                context.globalAlpha = Math.min(1, p.life * 2);
                const shine = Math.abs(Math.cos(p.spin * 1.7));
                context.fillStyle = mix(GOLD_DARK, GOLD_LIGHT, shine);
                context.save();
                context.translate(p.x * ratio, p.y * ratio);
                context.rotate(p.spin);
                context.scale(1, Math.max(0.15, Math.abs(Math.cos(p.spin * 1.3))));
                context.beginPath();
                context.moveTo(-p.size * ratio, 0);
                context.quadraticCurveTo(0, -p.size * 0.7 * ratio, p.size * ratio, 0);
                context.quadraticCurveTo(0, p.size * 0.5 * ratio, -p.size * ratio, 0);
                context.fill();
                context.restore();
                continue;
            }

            context.globalCompositeOperation = 'lighter';
            // Scintillement des étincelles.
            const twinkle = p.twinkle ? 0.55 + 0.45 * Math.sin(p.life * 90 + p.phase) : 1;
            context.globalAlpha = Math.min(1, p.life * 1.6) * twinkle;
            context.fillStyle = p.color;
            context.beginPath();
            context.arc(p.x * ratio, p.y * ratio, p.size * ratio * (0.5 + p.life * 0.5), 0, Math.PI * 2);
            context.fill();
        }

        context.globalAlpha = 1;
        context.globalCompositeOperation = 'source-over';
        if (particles.length) {
            requestAnimationFrame(frame);
        } else {
            running = false;
            context.clearRect(0, 0, canvas.width, canvas.height);
        }
    };

    const add = (particle) => {
        particles.push({ life: 1, drag: 0.98, gravity: 0, spin: 0, spinSpeed: 0, decay: 0.012, size: 2, phase: Math.random() * 10, ...particle });
        if (!running) {
            running = true;
            requestAnimationFrame(frame);
        }
    };

    const api = {
        /** Pluie de feuilles d'or. */
        goldLeaf(count = 70) {
            const width = window.innerWidth;
            for (let i = 0; i < count * budget; i++) {
                add({
                    kind: 'leaf',
                    x: Math.random() * width,
                    y: -20 - Math.random() * window.innerHeight * 0.6,
                    vx: (Math.random() - 0.5) * 0.6,
                    vy: 0.6 + Math.random() * 1.2,
                    gravity: 0.006,
                    drag: 0.995,
                    sway: 0.5 + Math.random() * 0.8,
                    spinSpeed: (Math.random() - 0.5) * 0.12,
                    size: 3 + Math.random() * 5,
                    decay: 0.0028 + Math.random() * 0.002,
                });
            }
        },

        /** Poussière dorée qui monte doucement depuis un point. */
        goldDust(x, y, count = 60, spread = 120) {
            for (let i = 0; i < count * budget; i++) {
                add({
                    x: x + (Math.random() - 0.5) * spread,
                    y: y + (Math.random() - 0.5) * spread * 0.3,
                    vx: (Math.random() - 0.5) * 0.3,
                    vy: -0.3 - Math.random() * 0.9,
                    drag: 0.99,
                    size: 0.6 + Math.random() * 1.4,
                    decay: 0.005 + Math.random() * 0.006,
                    twinkle: true,
                    color: Math.random() < 0.3 ? '#FFFFFF' : '#F3E2B3',
                });
            }
        },

        /** Explosion d'un feu d'artifice : pistil clair et pétales colorés qui retombent en saule. */
        burst(x, y, colors, count = 120) {
            const color = colors[Math.floor(Math.random() * colors.length)];
            const total = count * budget;
            for (let i = 0; i < total; i++) {
                const angle = (Math.PI * 2 * i) / total + Math.random() * 0.15;
                const speed = 1.4 + Math.random() * 3.6;
                add({
                    x,
                    y,
                    vx: Math.cos(angle) * speed,
                    vy: Math.sin(angle) * speed,
                    gravity: 0.022,
                    drag: 0.975,
                    size: 1 + Math.random() * 1.3,
                    decay: 0.006 + Math.random() * 0.006,
                    twinkle: Math.random() < 0.45,
                    color: i % 5 === 0 ? '#FFF6E0' : color,
                });
            }
            // Éclair blanc au centre.
            add({ x, y, vx: 0, vy: 0, size: 10, decay: 0.08, color: 'rgba(255, 250, 235, 0.9)' });
        },

        /** Fusée qui monte puis éclate. */
        rocket(colors, x = null, targetY = null) {
            const startX = x ?? window.innerWidth * (0.2 + Math.random() * 0.6);
            const endY = targetY ?? window.innerHeight * (0.14 + Math.random() * 0.28);
            const height = window.innerHeight;
            const vy = -Math.sqrt(2 * 0.1 * Math.max(40, height - endY));
            add({
                x: startX,
                y: height,
                vx: (Math.random() - 0.5) * 0.5,
                vy,
                gravity: 0.1,
                drag: 1,
                size: 1.6,
                decay: 1 / Math.max(20, Math.abs(vy / 0.1)),
                color: '#FFE9B8',
                onEnd: (p) => api.burst(p.x, p.y, colors),
            });
        },

        clear() {
            particles.splice(0);
        },
    };

    return api;
}
