const CACHE_VERSION = 'v1.0.0-4cdfe69c9c';
const CACHE_PREFIX = 'aarambh-billing-';
const STATIC_CACHE = `${CACHE_PREFIX}static-${CACHE_VERSION}`;
const ASSETS_CACHE = `${CACHE_PREFIX}assets-${CACHE_VERSION}`;

const PRECACHE_URLS = [
    '/offline.html',
    '/aarambh-logo.jpeg',
    '/pwa-icons/icon-192x192.png',
    '/pwa-icons/icon-512x512.png',
    '/pwa-icons/apple-touch-icon.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(STATIC_CACHE).then((cache) => cache.addAll(PRECACHE_URLS)));
});

self.addEventListener('activate', (event) => {
    const allowedCaches = new Set([STATIC_CACHE, ASSETS_CACHE]);

    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((key) => key.startsWith(CACHE_PREFIX) && !allowedCaches.has(key))
                        .map((key) => caches.delete(key))
                )
            )
            .then(() => self.clients.claim())
    );
});

self.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});

function isCacheableStaticAsset(url) {
    return (
        url.pathname.startsWith('/build/assets/') ||
        url.pathname.startsWith('/pwa-icons/') ||
        url.pathname === '/aarambh-logo.jpeg' ||
        url.pathname === '/manifest.webmanifest'
    );
}

self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    // Never cache API, auth, or dynamic authenticated data
    if (
        url.pathname.startsWith('/api/') ||
        url.pathname === '/login' ||
        url.pathname === '/logout'
    ) {
        return;
    }

    // Navigations: strictly network-first, fallback only to static offline shell
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match('/offline.html')));
        return;
    }

    // Immutable build assets and public icons: cache-first
    if (isCacheableStaticAsset(url)) {
        event.respondWith(
            caches.match(request).then((cached) => {
                if (cached) {
                    return cached;
                }

                return fetch(request).then((response) => {
                    if (response && response.status === 200 && response.type === 'basic') {
                        const copy = response.clone();
                        caches.open(ASSETS_CACHE).then((cache) => cache.put(request, copy));
                    }

                    return response;
                });
            })
        );
    }
});
