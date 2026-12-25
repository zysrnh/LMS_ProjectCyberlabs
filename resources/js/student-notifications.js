function decodeKey(value) {
    const padding = '='.repeat((4 - value.length % 4) % 4);
    const binary = atob((value + padding).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from(binary, char => char.charCodeAt(0));
}

export default function studentNotifications(config) {
    return {
        ...config,
        open: false,
        unread: 0,
        items: [],
        busy: false,
        error: '',
        pushEnabled: false,
        supported: 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window,
        permission: 'Notification' in window ? Notification.permission : 'unsupported',
        async init() {
            await this.refresh();
            this.timer = window.setInterval(() => this.refresh(), 45000);
            if (this.supported && this.publicKey) {
                try {
                    const registration = await navigator.serviceWorker.getRegistration('/sw-notifications.js');
                    this.pushEnabled = Boolean(await registration?.pushManager.getSubscription());
                } catch {
                    this.pushEnabled = false;
                }
            }
        },
        async refresh() {
            try {
                const response = await fetch(this.listUrl, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
                if (!response.ok) return;
                const data = await response.json();
                this.unread = data.unread;
                this.items = data.items;
            } catch {
                // The bell remains usable when the connection returns.
            }
        },
        async go(item) {
            if (!item.read) {
                await fetch(this.readUrl.replace('__id__', encodeURIComponent(item.id)), {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, Accept: 'application/json' },
                });
            }
            window.location.assign(item.url);
        },
        async enablePush() {
            if (!this.supported || !this.publicKey || this.busy) return;
            this.busy = true;
            this.error = '';
            try {
                this.permission = await Notification.requestPermission();
                if (this.permission !== 'granted') return;
                await navigator.serviceWorker.register('/sw-notifications.js');
                const registration = await Promise.race([
                    navigator.serviceWorker.ready,
                    new Promise((_, reject) => window.setTimeout(() => reject(new Error(this.labels.failed)), 10000)),
                ]);
                const subscription = await registration.pushManager.getSubscription()
                    || await registration.pushManager.subscribe({
                        userVisibleOnly: true, applicationServerKey: decodeKey(this.publicKey),
                    });
                const response = await fetch(this.subscribeUrl, {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, Accept: 'application/json' },
                    body: JSON.stringify(subscription.toJSON()),
                });
                if (!response.ok) throw new Error(this.labels.failed);
                this.pushEnabled = true;
            } catch {
                this.error = this.labels.failed;
            } finally {
                this.busy = false;
            }
        },
    };
}
