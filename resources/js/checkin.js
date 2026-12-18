/*
 | Scanner de la page Accueil (jour J).
 |
 | - Chrome Android : lecteur QR intégré (BarcodeDetector), rien à télécharger.
 | - Autres navigateurs : bibliothèque jsQR chargée à la demande.
 | - Retour immédiat : écran vert / orange / rouge, vibration et bip.
 | - Sans caméra : saisie du code ou recherche par nom.
 | - Sans réseau : la liste des invités est gardée sur le téléphone ; les
 |   entrées sont vérifiées et notées sur place, puis envoyées au serveur dès
 |   que la connexion revient (les autres téléphones les voient alors).
 */

const root = document.querySelector('[data-checkin]');

if (root) {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const urls = {
        scan: root.dataset.scanUrl,
        search: root.dataset.searchUrl,
        admit: root.dataset.admitUrl,
        data: root.dataset.dataUrl,
        sync: root.dataset.syncUrl,
        sw: root.dataset.swUrl,
        scope: root.dataset.scope,
    };
    const storeKey = `ouiday-accueil-${root.dataset.wedding}`;

    const video = root.querySelector('[data-video]');
    const startBtn = root.querySelector('[data-start]');
    const cameraBox = root.querySelector('[data-camera]');
    const cameraMsg = root.querySelector('[data-camera-msg]');
    const overlay = document.querySelector('[data-result]');
    const netBadge = root.querySelector('[data-net]');
    const conflictsBox = root.querySelector('[data-conflicts]');

    let scanning = false;
    let busy = false;
    let lastCode = null;
    let lastTime = 0;

    /* ------------------------------------------------------------
     | Copie locale : liste des invités et entrées en attente d'envoi
     | ------------------------------------------------------------ */
    const store = {
        read() {
            try { return JSON.parse(localStorage.getItem(storeKey)) || { guests: [], queue: [], conflicts: [] }; }
            catch (e) { return { guests: [], queue: [], conflicts: [] }; }
        },
        write(data) {
            try { localStorage.setItem(storeKey, JSON.stringify(data)); } catch (e) { /* stockage plein : on continue en ligne */ }
        },
        clear() {
            try { localStorage.removeItem(storeKey); } catch (e) { /* rien */ }
        },
    };

    const normalize = (input) => {
        let value = String(input || '');
        const match = value.match(/\/billet\/([A-Za-z0-9-]+)/);
        if (match) value = match[1];
        return value.replace(/[^A-Za-z0-9]/g, '').toUpperCase();
    };

    const nowLabel = () => {
        const d = new Date();
        return `${String(d.getHours()).padStart(2, '0')}h${String(d.getMinutes()).padStart(2, '0')}`;
    };

    /** Statistiques recalculées depuis la copie locale (mode hors ligne). */
    function localStats(guests) {
        const confirmed = guests.filter((g) => g.status === 'confirme');
        const inside = guests.filter((g) => g.checked_in_at);
        return {
            guests_in: inside.length,
            people_in: inside.reduce((sum, g) => sum + (g.arrived || g.people || 1), 0),
            expected_people: confirmed.reduce((sum, g) => sum + (g.expected || g.people || 1), 0),
        };
    }

    async function refreshData() {
        if (!urls.data) return;
        try {
            const response = await fetch(urls.data, { headers: { Accept: 'application/json' } });
            if (!response.ok) return;
            const json = await response.json();
            const data = store.read();
            // Entrées faites ici mais pas encore envoyées : on les ajoute à ce que dit le serveur.
            const pending = {};
            data.queue.forEach((entry) => { pending[entry.code] = (pending[entry.code] || 0) + (entry.people || 1); });
            data.guests = json.guests.map((g) => {
                const local = data.guests.find((l) => l.id === g.id);
                const waiting = pending[g.code] || 0;
                if (!waiting) return g;
                const arrived = Math.min(g.max_people, (g.arrived || 0) + waiting);
                return { ...g, arrived, remaining: Math.max(0, g.max_people - arrived), checked_in_at: g.checked_in_at || local?.checked_in_at || nowLabel() };
            });
            data.savedAt = json.generated_at;
            store.write(data);
            if (!data.queue.length) updateStats(json.stats);
            setOnline(true);
        } catch (e) {
            setOnline(false);
        }
    }

    /** Envoie les entrées notées hors ligne. */
    async function syncQueue() {
        const data = store.read();
        if (!data.queue.length || !urls.sync) return;
        try {
            const json = await post(urls.sync, { entries: data.queue });
            const done = new Set(json.results.map((r) => r.id));
            const fresh = store.read();
            fresh.queue = fresh.queue.filter((entry) => !done.has(entry.id));
            // Conflits : invité déjà entré par un autre téléphone, ou refusé.
            json.results.filter((r) => r.status !== 'ok').forEach((r) => {
                fresh.conflicts.unshift({ name: r.name || '?', status: r.status, at: r.checked_in_at || null });
            });
            fresh.conflicts = fresh.conflicts.slice(0, 20);
            store.write(fresh);
            updateStats(json.stats);
            renderConflicts();
            setOnline(true);
        } catch (e) {
            if (e.message !== 'session') setOnline(false);
        }
        renderNet();
    }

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
        if (!response.ok) throw new Error('http');
        return response.json();
    }

    /**
     * Entrée vérifiée et notée sur le téléphone, sans réseau. Sans nombre
     * précisé, une invitation de plusieurs places demande d'abord combien
     * de personnes entrent.
     */
    function admitOffline(code, arrival = null) {
        const data = store.read();
        if (!data.guests.length) {
            return { status: 'inconnu', message: 'Pas de réseau, et la liste des invités n\'a pas encore été téléchargée sur ce téléphone.' };
        }
        const guest = data.guests.find((g) => g.code === normalize(code));
        if (!guest) return { status: 'inconnu', message: 'QR code inconnu pour ce mariage. (hors ligne)' };
        if (guest.status !== 'confirme') {
            return { status: 'refuse', guest, message: guest.status === 'decline' ? 'Cet invité avait décliné l\'invitation.' : 'Cet invité n\'a pas confirmé sa présence.' };
        }
        const seats = guest.max_people || 1;
        const arrived = guest.arrived || 0;
        const remaining = Math.max(0, seats - arrived);
        if (!remaining) {
            return { status: 'deja', guest, message: seats > 1 ? `Toute l'invitation est déjà entrée (${arrived} personnes).` : `Déjà entré à ${guest.checked_in_at}.` };
        }
        if (!arrival && remaining > 1) return { status: 'choisir', guest, offline: true };

        const people = Math.max(1, Math.min(arrival?.people || 1, remaining));
        guest.arrived = arrived + people;
        guest.remaining = remaining - people;
        guest.checked_in_at = guest.checked_in_at || nowLabel();
        guest.arrivals = [...(guest.arrivals || []), { at: nowLabel(), people, names: arrival?.names || null }];
        data.queue.push({ id: `${Date.now()}-${Math.random().toString(36).slice(2, 8)}`, code: guest.code, people, names: arrival?.names || null, at: new Date().toISOString() });
        store.write(data);
        renderNet();
        return { status: 'ok', guest, admitted: people, offline: true, message: 'Bienvenue ! (enregistré sur ce téléphone, envoi dès le retour du réseau)', stats: localStats(data.guests) };
    }

    /* ------------------------------------------------------------
     | Arrivée en plusieurs fois : combien de personnes entrent ?
     | ------------------------------------------------------------ */
    const chooser = document.querySelector('[data-choose]');

    /** Ouvre le choix ; résout avec { people, names }, ou null si annulé. */
    function choose(guest) {
        const seats = guest.max_people || 1;
        const arrived = guest.arrived || 0;
        const remaining = Math.max(1, seats - arrived);
        // Par défaut : les personnes annoncées pas encore arrivées (au moins 1).
        let count = Math.max(1, Math.min(remaining, (guest.expected || seats) - arrived));

        const $ = (selector) => chooser.querySelector(selector);
        const plural = (n) => `${n} personne${n > 1 ? 's' : ''}`;
        $('[data-c-name]').textContent = guest.name;
        $('[data-c-summary]').textContent = [
            `${seats} place${seats > 1 ? 's' : ''}`,
            arrived ? `${arrived} déjà arrivé${arrived > 1 ? 's' : ''}` : 'personne n\'est encore arrivé',
            guest.table || null,
        ].filter(Boolean).join(' · ');

        const list = $('[data-c-arrivals]');
        list.innerHTML = '';
        (guest.arrivals || []).forEach((a) => {
            const li = document.createElement('li');
            li.className = 'flex items-baseline justify-between gap-4 rounded-2xl bg-white/5 px-4 py-3 text-sm ring-1 ring-white/10';
            const left = document.createElement('span');
            left.className = 'min-w-0 truncate text-ivory-100';
            left.textContent = a.names || plural(a.people);
            const right = document.createElement('span');
            right.className = 'shrink-0 text-xs text-ivory-200/60';
            right.textContent = a.names ? `${plural(a.people)} · ${a.at}` : a.at;
            li.append(left, right);
            list.append(li);
        });

        const names = $('[data-c-names]');
        names.value = '';
        const render = () => {
            $('[data-c-count]').textContent = count;
            $('[data-c-minus]').disabled = count <= 1;
            $('[data-c-plus]').disabled = count >= remaining;
            $('[data-c-left]').textContent = `sur ${remaining} place${remaining > 1 ? 's' : ''} restante${remaining > 1 ? 's' : ''}`;
            $('[data-c-all]').textContent = `Toutes les places (${remaining})`;
            $('[data-c-all]').hidden = count === remaining || remaining < 2;
            $('[data-c-confirm]').textContent = `Faire entrer ${plural(count)}`;
        };
        render();
        chooser.hidden = false;
        $('[data-c-confirm]').focus({ preventScroll: true });

        return new Promise((resolve) => {
            const controls = {
                '[data-c-minus]': () => { count = Math.max(1, count - 1); render(); },
                '[data-c-plus]': () => { count = Math.min(remaining, count + 1); render(); },
                '[data-c-all]': () => { count = remaining; render(); },
                '[data-c-confirm]': () => finish({ people: count, names: names.value.trim() || null }),
                '[data-c-cancel]': () => finish(null),
            };
            const handlers = Object.entries(controls).map(([selector, fn]) => {
                const el = $(selector);
                el.addEventListener('click', fn);
                return () => el.removeEventListener('click', fn);
            });
            function finish(value) {
                handlers.forEach((off) => off());
                chooser.hidden = true;
                resolve(value);
            }
        });
    }

    /**
     * Fait entrer un invité : en ligne (url + corps), sinon sur le
     * téléphone. Si l'invitation a plusieurs places, on demande d'abord
     * combien de personnes entrent.
     */
    async function enter(url, body, code) {
        let result;
        try {
            result = await post(url, body);
            setOnline(true);
        } catch (e) {
            if (e.message === 'session') return;
            setOnline(false);
            result = code ? admitOffline(code) : { status: 'inconnu', message: 'Pas de réseau.' };
        }

        if (result.status === 'choisir') {
            const arrival = await choose(result.guest);
            if (!arrival) {
                hide();
                return;
            }
            if (result.offline) {
                result = admitOffline(code, arrival);
            } else {
                try {
                    result = await post(url, { ...body, ...arrival });
                } catch (e) {
                    if (e.message === 'session') return;
                    setOnline(false);
                    result = code ? admitOffline(code, arrival) : { status: 'inconnu', message: 'Pas de réseau.' };
                }
            }
        }

        markLocal(result);
        show(result);
    }

    async function submitCode(code) {
        if (busy) return;
        busy = true;
        await enter(urls.scan, { code }, code);
    }

    /** Une entrée faite en ligne est aussi notée dans la copie locale. */
    function markLocal(result) {
        if (result.status !== 'ok' || !result.guest || result.offline) return;
        const data = store.read();
        const guest = data.guests.find((g) => g.id === result.guest.id);
        if (guest) {
            ['checked_in_at', 'people', 'arrived', 'remaining', 'arrivals'].forEach((key) => {
                if (key in result.guest) guest[key] = result.guest[key];
            });
            store.write(data);
        }
    }

    /* ------------------------------------------------------------
     | Réseau : badge et conflits
     | ------------------------------------------------------------ */
    let online = navigator.onLine;
    function setOnline(value) {
        online = value;
        renderNet();
    }

    function renderNet() {
        if (!netBadge) return;
        const pending = store.read().queue.length;
        netBadge.dataset.state = online ? (pending ? 'pending' : 'online') : 'offline';
        netBadge.textContent = online
            ? (pending ? `En ligne · envoi de ${pending} entrée(s)…` : 'En ligne')
            : `Hors ligne${pending ? ` · ${pending} entrée(s) à envoyer` : ' · les entrées restent possibles'}`;
    }

    function renderConflicts() {
        if (!conflictsBox) return;
        const { conflicts } = store.read();
        const list = conflictsBox.querySelector('ul');
        list.innerHTML = '';
        conflicts.forEach((c) => {
            const li = document.createElement('li');
            li.className = 'py-1.5';
            li.textContent = c.status === 'deja'
                ? `${c.name} : déjà entré à ${c.at} par un autre téléphone (vérifiez qu'il ne s'agit pas d'un billet transféré).`
                : `${c.name} : entrée refusée par le serveur (invité non confirmé).`;
            list.append(li);
        });
        conflictsBox.hidden = !conflicts.length;
    }

    conflictsBox?.querySelector('[data-conflicts-clear]')?.addEventListener('click', () => {
        const data = store.read();
        data.conflicts = [];
        store.write(data);
        renderConflicts();
    });

    window.addEventListener('online', () => { setOnline(true); syncQueue(); refreshData(); });
    window.addEventListener('offline', () => setOnline(false));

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
        const guest = result.guest;
        overlay.dataset.status = status;
        overlay.querySelector('[data-r-title]').textContent = titles[status];
        overlay.querySelector('[data-r-name]').textContent = guest ? guest.name : '';
        const entering = result.admitted || guest?.people || 0;
        overlay.querySelector('[data-r-people]').textContent = guest && status === 'ok'
            ? `${entering} personne${entering > 1 ? 's' : ''}`
              + ((guest.max_people || 1) > 1 ? ` · ${guest.arrived ?? entering} / ${guest.max_people} arrivés` : '')
            : '';
        // Prénoms des accompagnants et moments confirmés : l'accueil sait qui attendre.
        const details = [];
        if (guest && guest.companions && guest.companions.length) details.push(`Avec ${guest.companions.join(', ')}`);
        if (guest && guest.table) details.push(guest.table);
        overlay.querySelector('[data-r-table]').textContent = details.join(' · ');
        overlay.querySelector('[data-r-events]').textContent = guest && guest.events && guest.events.length ? `Confirmé pour : ${guest.events.join(', ')}` : '';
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
     | Recherche par nom (en ligne, ou dans la copie locale)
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
            const partial = (g.max_people || 1) > 1 && g.arrived ? `${g.arrived}/${g.max_people} arrivés` : null;
            meta.textContent = [g.full_name, statusLabels[g.status], g.table, partial || (g.checked_in_at ? `entré à ${g.checked_in_at}` : null)].filter(Boolean).join(' · ');
            info.append(name, meta);
            li.append(info);

            const remaining = g.remaining ?? (g.checked_in_at ? 0 : 1);
            if (g.status === 'confirme' && remaining > 0) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'shrink-0 rounded-full bg-ink-900 px-4 py-2 text-sm font-semibold text-ivory-50';
                btn.textContent = g.arrived ? 'Faire entrer la suite' : 'Faire entrer';
                btn.addEventListener('click', async () => {
                    if (busy) return;
                    busy = true;
                    btn.disabled = true;
                    // Hors ligne : entrée par le code de l'invité, dans la copie locale.
                    const local = store.read().guests.find((l) => l.id === g.id);
                    await enter(urls.admit.replace('__ID__', g.id), {}, local?.code || null);
                    searchInput.value = '';
                    results.innerHTML = '';
                });
                li.append(btn);
            }
            results.append(li);
        });
    }

    function searchLocal(q) {
        const term = q.toLowerCase();
        return store.read().guests
            .filter((g) => g.name.toLowerCase().includes(term) || (g.full_name || '').toLowerCase().includes(term))
            .slice(0, 12);
    }

    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);
        const q = searchInput.value.trim();
        if (q.length < 2) { results.innerHTML = ''; return; }
        searchTimer = setTimeout(async () => {
            try {
                const response = await fetch(`${urls.search}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('http');
                renderResults((await response.json()).guests);
            } catch (e) {
                setOnline(false);
                renderResults(searchLocal(q));
            }
        }, 250);
    });

    /* ------------------------------------------------------------
     | Verrouiller : on efface aussi la copie locale du téléphone.
     | ------------------------------------------------------------ */
    root.querySelector('[data-lock]')?.addEventListener('submit', async () => {
        store.clear();
        try {
            const registrations = await navigator.serviceWorker?.getRegistrations?.() || [];
            registrations.filter((r) => r.scope.startsWith(urls.scope)).forEach((r) => r.unregister());
            const keys = await caches.keys();
            keys.filter((k) => k.startsWith(`ouiday-accueil-${root.dataset.wedding}-`)).forEach((k) => caches.delete(k));
        } catch (e) { /* rien à effacer */ }
    });

    /* ------------------------------------------------------------
     | Démarrage : page gardée hors ligne, liste téléchargée, envois en attente
     | ------------------------------------------------------------ */
    if ('serviceWorker' in navigator && window.isSecureContext && urls.sw) {
        navigator.serviceWorker.register(urls.sw, { scope: urls.scope }).catch(() => { /* hors ligne non disponible */ });
    }

    renderNet();
    renderConflicts();
    refreshData().then(syncQueue);
    // Liste rafraîchie et entrées envoyées régulièrement (plusieurs téléphones à l'accueil).
    setInterval(() => { syncQueue(); refreshData(); }, 30000);
}
