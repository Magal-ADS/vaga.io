const VERSION = 'vaga-pwa-v2';
const STATIC_CACHE = `${VERSION}-static`;
const PAGE_CACHE = `${VERSION}-pages`;
const OFFLINE_URL = '/offline.html';
const STATIC_PATHS = new Set(['/favicon.svg', '/pwa-icon.svg', '/manifest.webmanifest', '/pwa-icons/icon-192.png', '/pwa-icons/icon-512.png', '/pwa-icons/apple-touch-icon.png', OFFLINE_URL]);

function mayCachePublicPage(path) {
    return path === '/' || /^\/o\/[^/]+$/.test(path) || /^\/e\/[^/]+$/.test(path) || /^\/o\/[^/]+\/e\/[^/]+$/.test(path);
}

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(STATIC_CACHE).then((cache) => cache.addAll([...STATIC_PATHS])));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(Promise.all([
        caches.keys().then((keys) => Promise.all(keys.filter((key) => key.startsWith('vaga-pwa-') && !key.startsWith(VERSION)).map((key) => caches.delete(key)))),
        self.clients.claim(),
    ]));
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (request.mode === 'navigate') {
        if (url.origin !== self.location.origin) return;
        event.respondWith((async () => {
            try {
                const response = await fetch(request);
                if (response.ok && mayCachePublicPage(url.pathname)) {
                    const cache = await caches.open(PAGE_CACHE);
                    await cache.put(request, response.clone());
                }
                return response;
            } catch {
                if (mayCachePublicPage(url.pathname)) {
                    const cached = await caches.match(request);
                    if (cached) return cached;
                }
                return caches.match(OFFLINE_URL);
            }
        })());
        return;
    }

    const staticAsset = url.origin === self.location.origin && (STATIC_PATHS.has(url.pathname) || url.pathname.startsWith('/build/assets/'));
    const fontAsset = ['fonts.googleapis.com', 'fonts.gstatic.com'].includes(url.hostname);
    if (!staticAsset && !fontAsset) return;

    event.respondWith((async () => {
        const cache = await caches.open(STATIC_CACHE);
        const cached = await cache.match(request);
        if (cached) return cached;
        const response = await fetch(request);
        if (response.ok || response.type === 'opaque') await cache.put(request, response.clone());
        return response;
    })());
});
