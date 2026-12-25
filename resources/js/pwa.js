let deferredInstallPrompt = null;
const INSTALL_DISMISS_KEY = 'csbi_pwa_ios_dismissed';

if (typeof window !== 'undefined') {
    window.addEventListener('beforeinstallprompt', event => {
        event.preventDefault();
        deferredInstallPrompt = event;
        window.dispatchEvent(new CustomEvent('csbi-pwa-installable'));
    });

    window.addEventListener('appinstalled', () => {
        deferredInstallPrompt = null;
        window.dispatchEvent(new CustomEvent('csbi-pwa-installed'));
    });
}

export async function registerAppServiceWorker() {
    if (!('serviceWorker' in navigator)) return null;

    try {
        const registrations = await navigator.serviceWorker.getRegistrations();
        await Promise.all(
            registrations
                .filter(reg => reg.active?.scriptURL?.endsWith('/sw-notifications.js'))
                .map(reg => reg.unregister())
        );

        await navigator.serviceWorker.register('/sw.js', { scope: '/' });
        return await Promise.race([
            navigator.serviceWorker.ready,
            new Promise((_, reject) => window.setTimeout(() => reject(new Error('SW ready timeout')), 10000)),
        ]);
    } catch {
        return null;
    }
}

export function pwaInstall() {
    const isStandalone = window.matchMedia('(display-mode: standalone)').matches
        || window.navigator.standalone === true;
    const ua = window.navigator.userAgent || '';
    const isIos = /iPad|iPhone|iPod/.test(ua)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const isSafari = /Safari/i.test(ua) && !/CriOS|FxiOS|EdgiOS|OPiOS|Chrome/i.test(ua);

    return {
        canInstall: Boolean(deferredInstallPrompt) && !isStandalone,
        showIosHint: !isStandalone && isIos && isSafari && localStorage.getItem(INSTALL_DISMISS_KEY) !== '1',
        installed: isStandalone,
        installing: false,
        init() {
            if (deferredInstallPrompt && !this.installed) {
                this.canInstall = true;
            }
            window.addEventListener('csbi-pwa-installable', () => {
                if (!this.installed) {
                    this.canInstall = true;
                }
            });
            window.addEventListener('csbi-pwa-installed', () => {
                this.canInstall = false;
                this.installed = true;
                this.showIosHint = false;
            });
        },
        async install() {
            if (!deferredInstallPrompt || this.installing) return;
            this.installing = true;
            try {
                deferredInstallPrompt.prompt();
                await deferredInstallPrompt.userChoice;
            } finally {
                deferredInstallPrompt = null;
                this.canInstall = false;
                this.installing = false;
            }
        },
        dismissIos() {
            this.showIosHint = false;
            localStorage.setItem(INSTALL_DISMISS_KEY, '1');
        },
    };
}

export function initPwaAndLogoutCleanup() {
    if ('serviceWorker' in navigator) {
        registerAppServiceWorker();
    }

    document.addEventListener('submit', async event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches('[data-student-logout]')) return;
        if (form.dataset.pushCleaned === '1') return;
        if (!('serviceWorker' in navigator)) return;

        event.preventDefault();
        form.dataset.pushCleaned = '1';

        try {
            const registration = await navigator.serviceWorker.getRegistration('/');
            const subscription = await registration?.pushManager?.getSubscription();
            if (subscription) {
                const unsubscribeUrl = form.dataset.unsubscribeUrl;
                const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
                if (unsubscribeUrl && csrf) {
                    await Promise.race([
                        fetch(unsubscribeUrl, {
                            method: 'DELETE',
                            credentials: 'same-origin',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrf,
                                Accept: 'application/json',
                            },
                            body: JSON.stringify({ endpoint: subscription.endpoint }),
                        }),
                        new Promise(resolve => window.setTimeout(resolve, 1500)),
                    ]);
                }
                await subscription.unsubscribe().catch(() => {});
            }
        } catch {
            // Never block student logout if cleanup fails.
        } finally {
            form.submit();
        }
    });
}
