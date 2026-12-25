const SHELL_CACHE = 'csbi-shell-v2';
const PRECACHE_URLS = [
    '/offline.html',
    '/images/icons/icon-192.png?v=2',
    '/images/icons/icon-512.png?v=2',
];

self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(SHELL_CACHE)
            .then(cache => cache.addAll(PRECACHE_URLS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys()
            .then(keys => Promise.all(
                keys.filter(key => key !== SHELL_CACHE).map(key => caches.delete(key))
            ))
            .then(() => self.clients.claim())
    );
});

function isStaticAsset(url) {
    return url.pathname.startsWith('/build/')
        || url.pathname.startsWith('/images/')
        || url.pathname === '/manifest.webmanifest'
        || url.pathname === '/offline.html';
}

self.addEventListener('fetch', event => {
    const request = event.request;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    // Never cache private pages, API responses, PDFs, submissions, or authenticated routes.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match('/offline.html'))
        );
        return;
    }

    if (isStaticAsset(url)) {
        event.respondWith(
            caches.match(request).then(cached => {
                if (cached) return cached;
                return fetch(request).then(response => {
                    if (response && response.ok && response.type === 'basic') {
                        const clone = response.clone();
                        caches.open(SHELL_CACHE).then(cache => cache.put(request, clone));
                    }
                    return response;
                });
            })
        );
    }
});

self.addEventListener('push', event => {
    if (!event.data) return;
    let payload;
    try {
        payload = event.data.json();
    } catch {
        return;
    }

    const title = payload.title || 'LMS CSBI';
    const targetUrl = payload.url || '/siswa/dashboard';

    event.waitUntil(
        self.registration.showNotification(title, {
            body: payload.body || '',
            icon: '/images/icons/icon-192.png?v=2',
            badge: '/images/icons/icon-192.png?v=2',
            tag: payload.tag || undefined,
            data: { url: targetUrl },
        })
    );
});

self.addEventListener('notificationclick', event => {
    event.notification.close();
    const target = new URL(event.notification.data?.url || '/siswa/dashboard', self.location.origin);
    if (target.origin !== self.location.origin) return;

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(windowClients => {
            for (const client of windowClients) {
                if (client.url === target.href && 'focus' in client) {
                    return client.focus();
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(target.href);
            }
            return undefined;
        })
    );
});
