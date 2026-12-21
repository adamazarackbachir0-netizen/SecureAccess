const CACHE_NAME = 'secureaccess-static-v1';
const STATIC_ASSETS = [
    '/css/site.css',
    '/js/confirm.js',
    '/js/menu.js',
    '/js/pwa.js',
    '/vendor/fontawesome/css/all.min.css',
    '/vendor/fontawesome/webfonts/fa-solid-900.woff2',
    '/vendor/fontawesome/webfonts/fa-regular-400.woff2',
    '/vendor/fontawesome/webfonts/fa-brands-400.woff2',
    '/fonts/space-grotesk-latin-600-normal.woff2',
    '/fonts/space-grotesk-latin-700-normal.woff2',
    '/fonts/inter-latin-400-normal.woff2',
    '/fonts/inter-latin-500-normal.woff2',
    '/fonts/inter-latin-600-normal.woff2',
    '/fonts/inter-latin-700-normal.woff2',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/icons/icon-maskable-512.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS)));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(
            keys.filter((key) => key.startsWith('secureaccess-static-') && key !== CACHE_NAME)
                .map((key) => caches.delete(key)),
        )),
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin || url.search) return;
    if (request.mode === 'navigate' || url.pathname.startsWith('/api/')) return;

    event.respondWith(caches.match(request).then((cached) => cached || fetch(request)));
});
