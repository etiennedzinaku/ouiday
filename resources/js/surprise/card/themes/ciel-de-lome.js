/**
 * Thème « Ciel de Lomé » : une nuit étoilée tout autour du destinataire.
 * On l'explore à 360° en tournant le téléphone (gyroscope), ou en
 * glissant le doigt. Le prénom se forme en étoiles.
 *
 * Les étoiles sont posées sur une sphère (longitude, latitude), projetées
 * selon la direction du regard. Tout est en Canvas 2D, léger.
 */
import { watchTilt } from '../device';

const TAU = Math.PI * 2;

/** Couleurs de la nuit, tirées de la graine : chaque carte a son ciel. */
export function palette(rng) {
    const hue = rng.range(215, 285);
    const gold = rng.range(36, 50);

    return {
        skyTop: `hsl(${hue}, 60%, 6%)`,
        skyBottom: `hsl(${(hue + rng.range(20, 50)) % 360}, 55%, 15%)`,
        glow: `hsla(${(hue + 20) % 360}, 70%, 55%, 0.22)`,
        star: `hsl(${gold}, 90%, 88%)`,
        name: `hsl(${gold}, 95%, 78%)`,
        accent: `hsl(${gold}, 80%, 65%)`,
        cake: [`hsl(${rng.range(330, 360)}, 70%, 82%)`, `hsl(${gold}, 70%, 75%)`],
        fireworks: [
            `hsl(${gold}, 100%, 70%)`,
            `hsl(${(hue + 150) % 360}, 90%, 70%)`,
            `hsl(${(hue + 60) % 360}, 90%, 72%)`,
            '#FFFFFF',
            `hsl(${rng.range(330, 360)}, 90%, 72%)`,
        ],
    };
}

export function createTheme({ canvas, rng, colors }) {
    const context = canvas.getContext('2d');
    const lowEnd = (navigator.hardwareConcurrency ?? 4) <= 4 || (navigator.deviceMemory ?? 4) <= 2;
    const ratio = Math.min(window.devicePixelRatio || 1, lowEnd ? 1.5 : 2);
    let width = 0;
    let height = 0;

    // Étoiles de fond + une voie lactée plus dense le long d'une bande.
    const stars = [];
    const count = lowEnd ? 260 : 420;
    for (let i = 0; i < count; i++) {
        stars.push({
            lon: rng.next() * TAU,
            lat: Math.asin(rng.range(-0.95, 0.98)),
            size: rng.next() < 0.08 ? rng.range(1.4, 2.2) : rng.range(0.4, 1.2),
            phase: rng.next() * TAU,
            speed: rng.range(0.6, 2),
            warm: rng.next() < 0.3,
        });
    }
    const tiltBand = rng.range(-0.5, 0.5);
    for (let i = 0; i < (lowEnd ? 160 : 300); i++) {
        const lon = rng.next() * TAU;
        stars.push({
            lon,
            lat: Math.sin(lon * 2) * 0.15 + tiltBand * Math.sin(lon) + rng.range(-0.12, 0.12),
            size: rng.range(0.3, 0.8),
            phase: rng.next() * TAU,
            speed: rng.range(0.5, 1.5),
            warm: false,
        });
    }

    // Regard : cible (capteurs, doigt) et position lissée.
    const view = { yaw: 0, pitch: 0.12, targetYaw: 0, targetPitch: 0.12, drift: 0.00025 };
    let nameStars = [];
    let nameAlpha = 1;
    let dim = 0;
    let shooting = null;
    let frame = 0;
    let gyro = false;

    const resize = () => {
        width = window.innerWidth;
        height = window.innerHeight;
        canvas.width = Math.round(width * ratio);
        canvas.height = Math.round(height * ratio);
    };
    resize();
    window.addEventListener('resize', resize);

    // Gyroscope : dès qu'il répond, il pilote le regard.
    const stopTilt = watchTilt(({ yaw, pitch }) => {
        gyro = true;
        // Prend le chemin le plus court (la boussole passe de 359° à 0°).
        let target = -yaw;
        while (target - view.targetYaw > Math.PI) target -= TAU;
        while (target - view.targetYaw < -Math.PI) target += TAU;
        view.targetYaw = target;
        view.targetPitch = Math.max(-0.9, Math.min(1.2, pitch + 0.12));
    });

    // Plan B : glisser le doigt.
    let drag = null;
    const onDown = (event) => {
        drag = { x: event.clientX, y: event.clientY, yaw: view.targetYaw, pitch: view.targetPitch };
    };
    const onMove = (event) => {
        if (!drag) return;
        view.targetYaw = drag.yaw + ((event.clientX - drag.x) / width) * 2.2;
        view.targetPitch = Math.max(-0.9, Math.min(1.2, drag.pitch + ((event.clientY - drag.y) / height) * 1.6));
    };
    const onUp = () => (drag = null);
    canvas.addEventListener('pointerdown', onDown);
    window.addEventListener('pointermove', onMove);
    window.addEventListener('pointerup', onUp);

    const project = (lon, lat) => {
        const x0 = Math.cos(lat) * Math.sin(lon - view.yaw);
        const y0 = Math.sin(lat);
        const z0 = Math.cos(lat) * Math.cos(lon - view.yaw);
        const cos = Math.cos(view.pitch);
        const sin = Math.sin(view.pitch);
        const y = y0 * cos - z0 * sin;
        const z = y0 * sin + z0 * cos;
        if (z < 0.08) return null;
        const focal = Math.max(width, height) * 0.75;
        return { x: width / 2 + (x0 / z) * focal, y: height / 2 - (y / z) * focal };
    };

    const drawSky = () => {
        const gradient = context.createLinearGradient(0, 0, 0, canvas.height);
        gradient.addColorStop(0, colors.skyTop);
        gradient.addColorStop(1, colors.skyBottom);
        context.fillStyle = gradient;
        context.fillRect(0, 0, canvas.width, canvas.height);

        // Halo qui suit doucement le regard.
        const glowX = canvas.width * (0.5 + Math.sin(view.yaw) * 0.3);
        const glow = context.createRadialGradient(glowX, canvas.height * 0.25, 0, glowX, canvas.height * 0.25, canvas.width * 0.9);
        glow.addColorStop(0, colors.glow);
        glow.addColorStop(1, 'transparent');
        context.fillStyle = glow;
        context.fillRect(0, 0, canvas.width, canvas.height);
    };

    const drawStars = (time) => {
        for (const star of stars) {
            const point = project(star.lon, star.lat);
            if (!point || point.x < -10 || point.x > width + 10 || point.y < -10 || point.y > height + 10) continue;
            const twinkle = 0.55 + 0.45 * Math.sin(time * 0.001 * star.speed + star.phase);
            context.globalAlpha = twinkle * (1 - dim * 0.7);
            context.fillStyle = star.warm ? colors.star : '#FFFFFF';
            context.beginPath();
            context.arc(point.x * ratio, point.y * ratio, star.size * ratio, 0, TAU);
            context.fill();
        }
        context.globalAlpha = 1;
    };

    const drawShooting = () => {
        if (!shooting && Math.random() < 0.003) {
            shooting = { x: Math.random() * width * 0.8, y: Math.random() * height * 0.4, life: 1 };
        }
        if (!shooting) return;
        shooting.x += 9;
        shooting.y += 3.5;
        shooting.life -= 0.025;
        const gradient = context.createLinearGradient(shooting.x * ratio, shooting.y * ratio, (shooting.x - 90) * ratio, (shooting.y - 35) * ratio);
        gradient.addColorStop(0, `rgba(255, 244, 214, ${shooting.life})`);
        gradient.addColorStop(1, 'transparent');
        context.strokeStyle = gradient;
        context.lineWidth = 1.5 * ratio;
        context.beginPath();
        context.moveTo(shooting.x * ratio, shooting.y * ratio);
        context.lineTo((shooting.x - 90) * ratio, (shooting.y - 35) * ratio);
        context.stroke();
        if (shooting.life <= 0) shooting = null;
    };

    const drawName = (time) => {
        if (!nameStars.length || nameAlpha <= 0) return;
        context.globalCompositeOperation = 'lighter';
        for (const star of nameStars) {
            const progress = Math.min(1, Math.max(0, (time - star.start) / star.duration));
            const ease = 1 - Math.pow(1 - progress, 3);
            const x = star.fromX + (star.toX - star.fromX) * ease;
            const y = star.fromY + (star.toY - star.fromY) * ease;
            const twinkle = 0.7 + 0.3 * Math.sin(time * 0.004 + star.phase);
            context.globalAlpha = nameAlpha * Math.min(1, progress * 2) * twinkle;
            context.fillStyle = colors.name;
            context.beginPath();
            context.arc(x * ratio, y * ratio, star.size * ratio, 0, TAU);
            context.fill();
            // Halo des étoiles arrivées.
            if (progress >= 1 && star.size > 1.4) {
                context.globalAlpha = nameAlpha * 0.18 * twinkle;
                context.beginPath();
                context.arc(x * ratio, y * ratio, star.size * 3.5 * ratio, 0, TAU);
                context.fill();
            }
        }
        context.globalAlpha = 1;
        context.globalCompositeOperation = 'source-over';
    };

    const loop = (time) => {
        view.targetYaw += gyro || drag ? 0 : view.drift * 16;
        view.yaw += (view.targetYaw - view.yaw) * 0.08;
        view.pitch += (view.targetPitch - view.pitch) * 0.08;
        drawSky();
        drawStars(time);
        drawShooting();
        drawName(time);
        frame = requestAnimationFrame(loop);
    };

    return {
        colors,

        start() {
            frame = requestAnimationFrame(loop);
        },

        /** Le gyroscope a-t-il répondu ? (sinon, on invite à glisser le doigt) */
        hasGyroscope: () => gyro,

        /** Assombrit le ciel derrière un module (0 à 1). */
        setDim(value) {
            dim = value;
        },

        /**
         * Le prénom se forme en étoiles, centré à la hauteur donnée
         * (proportion de l'écran). Les étoiles partent de tout le ciel.
         */
        async writeName(text, { y = 0.36, maxWidth = 0.86 } = {}) {
            try {
                await Promise.race([document.fonts?.load('italic 600 120px "Cormorant Garamond"'), new Promise((resolve) => setTimeout(resolve, 1200))]);
            } catch {
                // Police indisponible : la police de secours fera l'affaire.
            }

            const offscreen = document.createElement('canvas');
            const fontSize = 160;
            const draw = offscreen.getContext('2d', { willReadFrequently: true });
            draw.font = `italic 600 ${fontSize}px "Cormorant Garamond", Georgia, serif`;
            const textWidth = Math.ceil(draw.measureText(text).width) + 20;
            offscreen.width = textWidth;
            offscreen.height = fontSize * 1.3;
            draw.font = `italic 600 ${fontSize}px "Cormorant Garamond", Georgia, serif`;
            draw.fillStyle = '#fff';
            draw.textBaseline = 'middle';
            draw.fillText(text, 10, offscreen.height / 2);

            const pixels = draw.getImageData(0, 0, offscreen.width, offscreen.height).data;
            const scale = Math.min((width * maxWidth) / offscreen.width, (height * 0.3) / offscreen.height);
            // Pas d'échantillonnage : environ 4 px d'écran entre deux étoiles.
            const step = Math.max(3, Math.round(4.2 / scale));
            const originX = (width - offscreen.width * scale) / 2;
            const originY = height * y - (offscreen.height * scale) / 2;
            const now = performance.now();
            const targets = [];

            for (let py = 0; py < offscreen.height; py += step) {
                for (let px = 0; px < offscreen.width; px += step) {
                    if (pixels[(py * offscreen.width + px) * 4 + 3] > 140) {
                        targets.push([originX + px * scale, originY + py * scale]);
                    }
                }
            }

            const limit = lowEnd ? 260 : 420;
            const chosen = targets.length > limit ? rng.shuffle(targets).slice(0, limit) : targets;
            nameAlpha = 1;
            nameStars = chosen.map(([toX, toY]) => ({
                toX,
                toY,
                fromX: rng.range(-width * 0.2, width * 1.2),
                fromY: rng.range(-height * 0.3, height * 0.6),
                start: now + rng.range(0, 1400) + (toX / width) * 700,
                duration: rng.range(1600, 2600),
                size: rng.next() < 0.12 ? rng.range(1.5, 2.2) : rng.range(0.7, 1.3),
                phase: rng.next() * TAU,
            }));

            return 3300;
        },

        /** Le prénom s'efface doucement. */
        fadeName(duration = 900) {
            const start = performance.now();
            const from = nameAlpha;
            const step = () => {
                nameAlpha = Math.max(0, from * (1 - (performance.now() - start) / duration));
                if (nameAlpha > 0) requestAnimationFrame(step);
            };
            requestAnimationFrame(step);
        },

        destroy() {
            cancelAnimationFrame(frame);
            stopTilt();
            window.removeEventListener('resize', resize);
            window.removeEventListener('pointermove', onMove);
            window.removeEventListener('pointerup', onUp);
        },
    };
}
