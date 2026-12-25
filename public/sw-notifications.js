self.addEventListener('push', event => {
    if (!event.data) return;
    let payload;
    try { payload = event.data.json(); } catch { return; }
    event.waitUntil(self.registration.showNotification(payload.title || 'CSBI', {
        body: payload.body || '',
        icon: '/images/brand/symbol.svg?v=kit2',
        data: { url: payload.url || '/siswa/dashboard' },
    }));
});

self.addEventListener('notificationclick', event => {
    event.notification.close();
    const target = new URL(event.notification.data?.url || '/siswa/dashboard', self.location.origin);
    if (target.origin !== self.location.origin) return;
    event.waitUntil(clients.openWindow(target.href));
});
