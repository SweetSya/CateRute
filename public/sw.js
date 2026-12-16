// Lightweight KaterRute PWA Service Worker.
// Only caches static public assets under /build/ and /icons/; never caches authenticated HTML or API responses
// to guarantee strict multi-tenant session isolation across kitchens.
const CACHE_NAME = 'katerrute-static-v1';

self.addEventListener('install', () => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((key) => key !== CACHE_NAME)
                        .map((key) => caches.delete(key)),
                ),
            )
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    const isStaticAsset =
        url.origin === self.location.origin &&
        (url.pathname.startsWith('/build/') ||
            url.pathname.startsWith('/icons/') ||
            url.pathname === '/manifest.webmanifest');

    if (!isStaticAsset) {
        return;
    }

    event.respondWith(
        caches.match(request).then(
            (cached) =>
                cached ||
                fetch(request).then((response) => {
                    if (response.ok) {
                        const clone = response.clone();
                        void caches
                            .open(CACHE_NAME)
                            .then((cache) => cache.put(request, clone));
                    }

                    return response;
                }),
        ),
    );
});
