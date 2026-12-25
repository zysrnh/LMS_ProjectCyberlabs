import { registerAppServiceWorker } from './pwa';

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
                    const registration = await navigator.serviceWorker.getRegistration('/');
                    const existing = await registration?.pushManager?.getSubscription();
                    if (existing) {
                        this.pushEnabled = await this.syncSubscription(existing);
                    }
                } catch {
                    this.pushEnabled = false;
                }
            }
        },
        async syncSubscription(subscription) {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
            if (!csrf) return false;
            try {
                const response = await fetch(this.subscribeUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        Accept: 'application/json',
                    },
                    body: JSON.stringify(subscription.toJSON()),
                });
                return response.ok;
            } catch {
                return false;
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
                }).catch(() => {});
            }
            window.location.assign(item.url);
        },
        async enablePush() {
            if (this.busy) return;
            this.error = '';

            if (!this.supported) {
                this.error = this.labels.unsupported;
                return;
            }
            if (!this.publicKey) {
                this.error = this.labels.failed;
                return;
            }

            this.busy = true;
            try {
                this.permission = await Notification.requestPermission();
                if (this.permission === 'denied') {
                    this.error = this.labels.denied;
                    return;
                }
                if (this.permission !== 'granted') return;

                const registration = await registerAppServiceWorker();
                if (!registration?.pushManager) {
                    throw new Error(this.labels.failed);
                }

                let subscription = await registration.pushManager.getSubscription();
                if (!subscription) {
                    subscription = await registration.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: decodeKey(this.publicKey),
                    });
                }

                const synced = await this.syncSubscription(subscription);
                if (!synced) {
                    throw new Error(this.labels.failed);
                }
                this.pushEnabled = true;
            } catch {
                this.error = this.labels.failed;
            } finally {
                this.busy = false;
            }
        },
    };
}
