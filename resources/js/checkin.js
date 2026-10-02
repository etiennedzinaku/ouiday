/*
 | Scanner de la page Accueil (jour J).
 |
 | - Chrome Android : lecteur QR intégré (BarcodeDetector), rien à télécharger.
 | - Autres navigateurs : bibliothèque jsQR chargée à la demande.
 | - Retour immédiat : écran vert / orange / rouge, vibration et bip.
 | - Sans caméra : saisie du code ou recherche par nom.
 */

const root = document.querySelector('[data-checkin]');

if (root) {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const urls = { scan: root.dataset.scanUrl, search: root.dataset.searchUrl, admit: root.dataset.admitUrl };

    const video = root.querySelector('[data-video]');
    const startBtn = root.querySelector('[data-start]');
    const cameraBox = root.querySelector('[data-camera]');
    const cameraMsg = root.querySelector('[data-camera-msg]');
    const overlay = document.querySelector('[data-result]');

    let scanning = false;
    let busy = false;
    let lastCode = null;
    let lastTime = 0;

    /* ------------------------------------------------------------
     | Appels au serveur
     | ------------------------------------------------------------ */
    async function post(url, body) {
        const response = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
            body: JSON.stringify(body),
        });
        if (response.status === 419 || response.status === 403) {
            window.location.reload(); // session expirée : on redemande le PIN
            throw new Error('session');
        }
        if (response.status === 429) {
            return { status: 'inconnu', message: 'Trop de scans en peu de temps, patientez quelques secondes.' };
        }
        return response.json();
    }

    async function submitCode(code) {
        if (busy) return;
        busy = true;
        try {
            show(await post(urls.scan, { code }));
        } catch (e) {
            if (e.message !== 'session') show({ status: 'inconnu', message: 'Connexion impossible. Vérifiez le réseau et réessayez.' });
        }
    }

    /* ------------------------------------------------------------
     | Écran de résultat
     | ------------------------------------------------------------ */
    const tones = { ok: [880, 1320], deja: [440], refuse: [300], inconnu: [220] };
    const titles = { ok: 'Bienvenue', deja: 'Déjà entré', refuse: 'Non confirmé', inconnu: 'QR inconnu' };

    function beep(status) {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            (tones[status] || [440]).forEach((freq, i) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.frequency.value = freq;
                gain.gain.setValueAtTime(0.2, ctx.currentTime + i * 0.14);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + i * 0.14 + 0.13);
                osc.connect(gain).connect(ctx.destination);
                osc.start(ctx.currentTime + i * 0.14);
                osc.stop(ctx.currentTime + i * 0.14 + 0.14);
            });
        } catch (e) { /* son facultatif */ }
    }

    function show(result) {
        const status = result.status || 'inconnu';
        overlay.dataset.status = status;
        overlay.querySelector('[data-r-title]').textContent = titles[status];
        overlay.querySelector('[data-r-name]').textContent = result.guest ? result.guest.name : '';
        overlay.querySelector('[data-r-people]').textContent = result.guest && status === 'ok'
            ? `${result.guest.people} personne${result.guest.people > 1 ? 's' : ''}`
            : '';
        overlay.querySelector('[data-r-table]').textContent = result.guest && result.guest.table ? result.guest.table : '';
        overlay.querySelector('[data-r-message]').textContent = result.message || '';
        overlay.hidden = false;

        if (navigator.vibrate) navigator.vibrate(status === 'ok' ? 120 : [80, 60, 80, 60, 200]);
        beep(status);
        if (result.stats) updateStats(result.stats);

        // Le résultat reste à l'écran : l'accueil passe au suivant avec le bouton.
        overlay.querySelector('[data-r-next]').focus({ preventScroll: true });
    }

    function hide() {
        overlay.hidden = true;
        busy = false;
        // Le billet encore devant la caméra ne doit pas être relu aussitôt (« Déjà entré »).
        lastTime = Date.now();
    }
    overlay.querySelector('[data-r-next]').addEventListener('click', hide);

    function updateStats(stats) {
        root.querySelector('[data-people-in]').textContent = stats.people_in;
        root.querySelector('[data-guests-in]').textContent = stats.guests_in;
        root.querySelector('[data-expected]').textContent = stats.expected_people;
        const pct = stats.expected_people ? Math.min(100, Math.round(stats.people_in / stats.expected_people * 100)) : 0;
        root.querySelector('[data-progress]').style.width = pct + '%';
    }

    /* ------------------------------------------------------------
     | Caméra
     | ------------------------------------------------------------ */
    async function startCamera() {
        if (!window.isSecureContext || !navigator.mediaDevices) {
            cameraMsg.textContent = 'La caméra nécessite une connexion sécurisée (https). Utilisez la saisie du code ou la recherche par nom ci-dessous.';
            return;
        }
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
            video.srcObject = stream;
            await video.play();
            cameraBox.classList.add('is-on');
            startBtn.hidden = true;
            scanning = true;
            loop(await makeDetector());
        } catch (e) {
            cameraMsg.textContent = 'Impossible d\'ouvrir la caméra. Autorisez son accès dans le navigateur, ou utilisez la saisie du code.';
        }
    }

    async function makeDetector() {
        if ('BarcodeDetector' in window) {
            try {
                const formats = await window.BarcodeDetector.getSupportedFormats();
                if (formats.includes('qr_code')) {
                    const detector = new window.BarcodeDetector({ formats: ['qr_code'] });
                    return async () => (await detector.detect(video))[0]?.rawValue || null;
                }
            } catch (e) { /* repli sur jsQR */ }
        }
        // Bibliothèque de secours, téléchargée uniquement si nécessaire.
        const { default: jsQR } = await import('jsqr');
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        return async () => {
            const w = video.videoWidth;
            const h = video.videoHeight;
            if (!w || !h) return null;
            const scale = Math.min(1, 640 / w);
            canvas.width = w * scale;
            canvas.height = h * scale;
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            const img = ctx.getImageData(0, 0, canvas.width, canvas.height);
            return jsQR(img.data, img.width, img.height, { inversionAttempts: 'dontInvert' })?.data || null;
        };
    }

    function loop(detect) {
        if (!scanning) return;
        setTimeout(async () => {
            if (!busy && overlay.hidden) {
                try {
                    const code = await detect();
                    // Ignore le même QR resté devant la caméra quelques secondes.
                    if (code && !(code === lastCode && Date.now() - lastTime < 5000)) {
                        lastCode = code;
                        lastTime = Date.now();
                        submitCode(code);
                    }
                } catch (e) { /* image illisible : on continue */ }
            }
            loop(detect);
        }, 220);
    }

    startBtn.addEventListener('click', startCamera);

    /* ------------------------------------------------------------
     | Saisie manuelle du code
     | ------------------------------------------------------------ */
    root.querySelector('[data-manual]').addEventListener('submit', (e) => {
        e.preventDefault();
        const input = e.target.querySelector('input');
        if (input.value.trim()) submitCode(input.value.trim());
        input.value = '';
    });

    /* ------------------------------------------------------------
     | Recherche par nom
     | ------------------------------------------------------------ */
    const searchInput = root.querySelector('[data-search]');
    const results = root.querySelector('[data-search-results]');
    let searchTimer;

    const statusLabels = { confirme: 'Confirmé', decline: 'Décliné', en_attente: 'Sans réponse' };

    function renderResults(guests) {
        results.innerHTML = '';
        if (!guests.length) {
            results.innerHTML = '<li class="px-4 py-3 text-sm text-ink-500">Aucun invité trouvé.</li>';
            return;
        }
        guests.forEach((g) => {
            const li = document.createElement('li');
            li.className = 'flex items-center justify-between gap-3 px-4 py-3';
            const info = document.createElement('div');
            info.className = 'min-w-0';
            const name = document.createElement('p');
            name.className = 'truncate font-semibold text-ink-900';
            name.textContent = g.name;
            const meta = document.createElement('p');
            meta.className = 'truncate text-xs text-ink-500';
            meta.textContent = [g.full_name, statusLabels[g.status], g.table, g.checked_in_at ? `entré à ${g.checked_in_at}` : null].filter(Boolean).join(' · ');
            info.append(name, meta);
            li.append(info);

            if (g.status === 'confirme' && !g.checked_in_at) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'shrink-0 rounded-full bg-ink-900 px-4 py-2 text-sm font-semibold text-ivory-50';
                btn.textContent = 'Faire entrer';
                btn.addEventListener('click', async () => {
                    btn.disabled = true;
                    try {
                        show(await post(urls.admit.replace('__ID__', g.id), {}));
                        searchInput.value = '';
                        results.innerHTML = '';
                    } catch (e) { btn.disabled = false; }
                });
                li.append(btn);
            }
            results.append(li);
        });
    }

    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);
        const q = searchInput.value.trim();
        if (q.length < 2) { results.innerHTML = ''; return; }
        searchTimer = setTimeout(async () => {
            const response = await fetch(`${urls.search}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } });
            if (response.ok) renderResults((await response.json()).guests);
        }, 250);
    });
}
