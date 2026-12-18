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
    // Nuit très sombre, à peine teintée (bleu nuit, aubergine ou pétrole selon la carte).
    const hue = rng.pick([222, 232, 248, 262, 278, 200]);
    const gold = rng.range(38, 46);

    return {
        skyTop: `hsl(${hue}, 45%, 3.5%)`,
        skyBottom: `hsl(${(hue + rng.range(10, 30)) % 360}, 40%, 8%)`,
        nebula: [
            `hsla(${hue}, 60%, 45%, 0.10)`,
            `hsla(${(hue + 40) % 360}, 55%, 40%, 0.08)`,
            `hsla(${(hue + 320) % 360}, 50%, 45%, 0.07)`,
        ],
        glow: `hsla(${gold}, 60%, 60%, 0.07)`,
        star: `hsl(${gold}, 70%, 90%)`,
        name: `hsl(${gold}, 75%, 82%)`,
        accent: `hsl(${gold}, 55%, 68%)`,
        // Feux d'artifice sobres : champagne, or, blanc, rose poudré, bleu glacier.
        fireworks: ['#F3E2B3', '#E9C982', '#FFF8EC', '#F2C6C2', '#BFD4F2'],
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

    // Nébuleuses : grandes taches de lumière diffuse, dessinées une fois.
    const nebula = document.createElement('canvas');
    nebula.width = 1024;
    nebula.height = 512;
    {
        const n = nebula.getContext('2d');
        for (let i = 0; i < 9; i++) {
            const x = rng.range(0, 1024);
            const y = rng.range(80, 420);
            const radius = rng.range(120, 300);
            const gradient = n.createRadialGradient(x, y, 0, x, y, radius);
            gradient.addColorStop(0, colors.nebula[i % colors.nebula.length]);
            gradient.addColorStop(1, 'rgba(0, 0, 0, 0)');
            n.fillStyle = gradient;
            n.fillRect(0, 0, 1024, 512);
        }
    }

    // Regard : cible (capteurs, doigt) et position lissée.
    const view = { yaw: 0, pitch: 0.12, targetYaw: 0, targetPitch: 0.12, drift: 0.00025 };
    let nameStars = [];
    let nameText = null;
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

        // Nébuleuses qui défilent avec le regard (tour complet = une largeur d'image).
        const nebulaWidth = canvas.width * 2;
        const offset = ((((view.yaw / TAU) * nebulaWidth) % nebulaWidth) + nebulaWidth) % nebulaWidth;
        const nebulaY = canvas.height * (0.05 + view.pitch * 0.25);
        context.globalAlpha = 1 - dim * 0.6;
        context.drawImage(nebula, -offset, nebulaY, nebulaWidth, canvas.height);
        context.drawImage(nebula, nebulaWidth - offset, nebulaY, nebulaWidth, canvas.height);
        context.globalAlpha = 1;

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

            // Les plus belles étoiles scintillent en croix.
            if (star.size > 1.7) {
                const length = star.size * 7 * twinkle * ratio;
                context.globalAlpha = twinkle * 0.35 * (1 - dim * 0.7);
                context.fillRect(point.x * ratio - length, point.y * ratio - 0.5 * ratio, length * 2, ratio);
                context.fillRect(point.x * ratio - 0.5 * ratio, point.y * ratio - length, ratio, length * 2);
            }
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

        // Le prénom net apparaît quand les étoiles sont arrivées.
        if (nameText && time > nameText.start) {
            const appear = Math.min(1, (time - nameText.start) / 1600);
            context.globalAlpha = nameAlpha * appear * (0.92 + 0.08 * Math.sin(time * 0.002));
            context.drawImage(nameText.sprite, nameText.x * ratio, nameText.y * ratio);
            context.globalAlpha = 1;
        }

        context.globalCompositeOperation = 'lighter';
        for (const star of nameStars) {
            const progress = Math.min(1, Math.max(0, (time - star.start) / star.duration));
            const ease = 1 - Math.pow(1 - progress, 3);
            const x = star.fromX + (star.toX - star.fromX) * ease;
            const y = star.fromY + (star.toY - star.fromY) * ease;
            const twinkle = 0.55 + 0.45 * Math.sin(time * 0.004 + star.phase);
            const settle = nameText && time > nameText.start ? Math.max(0.35, 1 - (time - nameText.start) / 2000) : 1;
            context.globalAlpha = nameAlpha * Math.min(1, progress * 2) * twinkle * settle;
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
        async writeName(text, { y = 0.36, maxWidth = 0.84 } = {}) {
            try {
                await Promise.race([document.fonts?.load('italic 300 120px "Cormorant Garamond"'), new Promise((resolve) => setTimeout(resolve, 1200))]);
            } catch {
                // Police indisponible : la police de secours fera l'affaire.
            }

            const font = (size) => `italic 300 ${size}px "Cormorant Garamond", Georgia, serif`;
            const probe = document.createElement('canvas').getContext('2d');
            probe.font = font(100);
            const fontSize = Math.min(((width * maxWidth) / Math.max(1, probe.measureText(text).width)) * 100, height * 0.2, 170);

            // Le prénom net, en or, avec une lueur : dessiné une fois.
            const pad = fontSize * 0.6;
            probe.font = font(fontSize);
            const textWidth = probe.measureText(text).width;
            const sprite = document.createElement('canvas');
            sprite.width = Math.ceil((textWidth + pad * 2) * ratio);
            sprite.height = Math.ceil((fontSize * 1.4 + pad) * ratio);
            const draw = sprite.getContext('2d', { willReadFrequently: true });
            draw.scale(ratio, ratio);
            draw.font = font(fontSize);
            draw.textBaseline = 'middle';
            const gradient = draw.createLinearGradient(0, pad * 0.5, 0, fontSize * 1.4);
            gradient.addColorStop(0, '#FFFBF0');
            gradient.addColorStop(0.55, colors.name);
            gradient.addColorStop(1, '#B8935A');
            draw.shadowColor = 'rgba(243, 226, 179, 0.55)';
            draw.shadowBlur = fontSize * 0.18;
            draw.fillStyle = gradient;
            draw.fillText(text, pad, (fontSize * 1.4 + pad) / 2);

            // Points d'arrivée des étoiles, tirés au hasard dans les lettres (pas de grille).
            const pixels = draw.getImageData(0, 0, sprite.width, sprite.height).data;
            const originX = (width - sprite.width / ratio) / 2;
            const originY = height * y - sprite.height / ratio / 2;
            const wanted = lowEnd ? 110 : 170;
            const targets = [];
            for (let tries = 0; targets.length < wanted && tries < wanted * 60; tries++) {
                const px = Math.floor(rng.next() * sprite.width);
                const py = Math.floor(rng.next() * sprite.height);
                if (pixels[(py * sprite.width + px) * 4 + 3] > 200) {
                    targets.push([originX + px / ratio, originY + py / ratio]);
                }
            }

            const now = performance.now();
            nameAlpha = 1;
            nameText = { sprite, x: originX, y: originY, start: now + 2300 };
            nameStars = targets.map(([toX, toY]) => ({
                toX,
                toY,
                fromX: rng.range(-width * 0.2, width * 1.2),
                fromY: rng.range(-height * 0.3, height * 0.7),
                start: now + rng.range(0, 900),
                duration: rng.range(1500, 2300),
                size: rng.next() < 0.15 ? rng.range(1.1, 1.6) : rng.range(0.4, 0.9),
                phase: rng.next() * TAU,
            }));

            return 3600;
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
