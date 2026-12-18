/**
 * Capteurs du téléphone, toujours avec un plan B : rien ici ne doit
 * faire planter la carte (navigateur de WhatsApp, vieux Android, iPhone).
 */

/** Vibration courte (Android ; sans effet ailleurs). */
export function vibrate(pattern) {
    try {
        navigator.vibrate?.(pattern);
    } catch {
        // Pas de vibration : tant pis.
    }
}

/** iPhone : le gyroscope demande une autorisation, au moment d'un toucher. */
export async function requestMotionPermission() {
    const ask = async (type) => {
        try {
            if (typeof type?.requestPermission === 'function') {
                return (await type.requestPermission()) === 'granted';
            }
        } catch {
            return false;
        }
        return true;
    };

    const orientation = await ask(window.DeviceOrientationEvent);
    const motion = await ask(window.DeviceMotionEvent);
    return orientation && motion;
}

/**
 * Orientation du téléphone (lacet et tangage, en radians, relatifs à la
 * position de départ). Rappelle onChange ; renvoie une fonction d'arrêt.
 */
export function watchTilt(onChange) {
    let origin = null;

    const handler = (event) => {
        if (event.alpha === null && event.beta === null) return;
        const yaw = ((event.alpha ?? 0) * Math.PI) / 180;
        const pitch = (((event.beta ?? 90) - 90) * Math.PI) / 180;
        const roll = ((event.gamma ?? 0) * Math.PI) / 180;
        origin ??= { yaw, pitch };
        onChange({ yaw: yaw - origin.yaw, pitch: pitch - origin.pitch, roll });
    };

    window.addEventListener('deviceorientation', handler);
    return () => window.removeEventListener('deviceorientation', handler);
}

/** Secousse du téléphone ; renvoie une fonction d'arrêt. */
export function watchShake(onShake, threshold = 16) {
    let last = null;
    let lastShake = 0;

    const handler = (event) => {
        const a = event.accelerationIncludingGravity;
        if (!a || a.x === null) return;
        if (last) {
            const delta = Math.abs(a.x - last.x) + Math.abs(a.y - last.y) + Math.abs(a.z - last.z);
            const now = Date.now();
            if (delta > threshold && now - lastShake > 700) {
                lastShake = now;
                onShake(delta);
            }
        }
        last = { x: a.x, y: a.y, z: a.z };
    };

    window.addEventListener('devicemotion', handler);
    return () => window.removeEventListener('devicemotion', handler);
}

/**
 * Écoute le souffle dans le micro. onLevel(niveau de 0 à 1, souffle ?) est
 * appelé à chaque image. Lève une erreur si le micro est absent ou refusé :
 * l'appelant passe alors au plan B (toucher).
 */
export async function listenBlow(onLevel) {
    if (!navigator.mediaDevices?.getUserMedia) {
        throw new Error('micro indisponible');
    }

    const stream = await navigator.mediaDevices.getUserMedia({
        audio: { echoCancellation: false, noiseSuppression: false, autoGainControl: false },
    });
    const AudioContext = window.AudioContext || window.webkitAudioContext;
    if (!AudioContext) {
        stream.getTracks().forEach((track) => track.stop());
        throw new Error('audio indisponible');
    }

    const context = new AudioContext();
    await context.resume?.();
    const source = context.createMediaStreamSource(stream);
    const analyser = context.createAnalyser();
    analyser.fftSize = 512;
    analyser.smoothingTimeConstant = 0.3;
    source.connect(analyser);

    const wave = new Uint8Array(analyser.fftSize);
    const spectrum = new Uint8Array(analyser.frequencyBinCount);
    // Le souffle est un bruit fort dans les graves (jusqu'à ~1 kHz).
    const lowBins = Math.max(4, Math.round((1000 / (context.sampleRate / 2)) * analyser.frequencyBinCount));
    const startedAt = performance.now();
    let ambient = 0;
    let ambientSamples = 0;
    let blowingSince = 0;
    let frame = 0;
    let stopped = false;

    const loop = () => {
        if (stopped) return;
        analyser.getByteTimeDomainData(wave);
        analyser.getByteFrequencyData(spectrum);

        let sum = 0;
        for (let i = 0; i < wave.length; i++) {
            const value = (wave[i] - 128) / 128;
            sum += value * value;
        }
        const rms = Math.sqrt(sum / wave.length);
        let low = 0;
        for (let i = 1; i < lowBins; i++) low += spectrum[i];
        low = low / (lowBins - 1) / 255;

        const now = performance.now();
        // Première demi-seconde : on mesure le bruit ambiant.
        if (now - startedAt < 500) {
            ambient += rms;
            ambientSamples++;
        } else {
            const threshold = Math.max(0.09, (ambient / Math.max(1, ambientSamples)) * 3);
            const strong = rms > threshold && low > 0.45;
            blowingSince = strong ? blowingSince || now : 0;
            const level = Math.min(1, Math.max(0, (rms - threshold * 0.6) / 0.35));
            onLevel(level, Boolean(blowingSince) && now - blowingSince > 180);
        }
        frame = requestAnimationFrame(loop);
    };
    loop();

    return () => {
        stopped = true;
        cancelAnimationFrame(frame);
        stream.getTracks().forEach((track) => track.stop());
        context.close?.().catch(() => {});
    };
}
