// Service worker: lets students open their QR without internet.
// Online: everything works normally. Offline: any page shows the offline QR page saved on the phone.
const CACHE = 'campusevents-offline';
const OFFLINE_URL = '/offline-qr';

self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) return;

    // Opening a page: try the internet first, use the saved offline QR page if there is none
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.open(CACHE).then((c) => c.match(OFFLINE_URL))));
        return;
    }

    // CSS/JS files: use the saved copy when offline
    if (url.pathname.startsWith('/build/')) {
        event.respondWith(fetch(request).catch(() => caches.open(CACHE).then((c) => c.match(request))));
    }
});