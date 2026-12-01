const CACHE_NAME = 'mpe-static-v1';
const STATIC_ASSETS = [
    'assets/css/app.css',
    'assets/js/app.js',
    'assets/js/pwa.js',
    'assets/images/apple-touch-icon.png',
    'assets/images/icon-192.png',
    'assets/images/logo.png',
    'assets/images/logo-sm.png',
    'offline.html'
];

self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(cache => cache.addAll(STATIC_ASSETS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys()
            .then(keys => Promise.all(keys
                .filter(key => key.startsWith('mpe-static-') && key !== CACHE_NAME)
                .map(key => caches.delete(key))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', event => {
    const request = event.request;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match('offline.html'))
        );
        return;
    }

    const scopePath = new URL(self.registration.scope).pathname;
    const assetPath = url.pathname.startsWith(scopePath)
        ? url.pathname.slice(scopePath.length)
        : '';
    if (!STATIC_ASSETS.includes(assetPath)) return;

    event.respondWith(
        caches.match(request).then(cached => cached || fetch(request))
    );
});
