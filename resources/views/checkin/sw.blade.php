{{--
    Service worker de la page Accueil (/accueil/{clé}/) : garde la page et ses
    fichiers sur le téléphone. Sans réseau, la page s'ouvre depuis cette copie
    et le scanner travaille avec la liste des invités enregistrée localement.
    Les envois (scans, synchronisation) ne passent jamais par le cache.
--}}
const CACHE = 'ouiday-accueil-{{ $wedding->id }}-v1';
const SCOPE = @js(route('checkin.show', $wedding->checkin_key));

self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const keys = await caches.keys();
        await Promise.all(keys.filter((key) => key.startsWith('ouiday-accueil-{{ $wedding->id }}-') && key !== CACHE).map((key) => caches.delete(key)));
        await self.clients.claim();
    })());
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    const isPage = request.mode === 'navigate' && url.href.split('?')[0].replace(/\/$/, '') === SCOPE.replace(/\/$/, '');
    const isAsset = url.origin === self.location.origin && (url.pathname.startsWith('/build/') || url.pathname.startsWith('/fonts/') || /\.(svg|png|ico|webmanifest)$/.test(url.pathname));

    if (!isPage && !isAsset) return;

    // Réseau d'abord (données fraîches), copie locale si le réseau ne répond pas.
    event.respondWith((async () => {
        const cache = await caches.open(CACHE);
        try {
            const response = await fetch(request);
            // Page : seulement le scanner déverrouillé (jamais l'écran du code PIN).
            const cacheable = response.ok && (!isPage || response.headers.get('X-Ouiday-Accueil') === 'scanner');
            if (cacheable) cache.put(isPage ? SCOPE : request, response.clone());
            return response;
        } catch (e) {
            const cached = await cache.match(isPage ? SCOPE : request);
            if (cached) return cached;
            throw e;
        }
    })());
});
