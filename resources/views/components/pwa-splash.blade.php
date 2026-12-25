<div
    id="pwa-launch-splash"
    aria-hidden="true"
    style="display: none;"
    class="fixed inset-0 z-[1000] grid place-items-center bg-white transition-opacity duration-300 ease-out"
>
    <img
        data-src="{{ asset('images/brand/animated-primary-light.svg') }}"
        alt="CSBI"
        width="560"
        height="600"
        class="h-auto w-[min(220px,52vw)]"
    >
</div>
<script>
    (() => {
        const splash = document.getElementById('pwa-launch-splash');
        if (!splash) return;
        const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let seen = false;
        try { seen = sessionStorage.getItem('csbi_pwa_splash_done') === '1'; } catch {}
        if (!isStandalone || reduced || seen) {
            splash.remove();
            return;
        }
        try { sessionStorage.setItem('csbi_pwa_splash_done', '1'); } catch {}
        const img = splash.querySelector('img');
        if (img && img.dataset.src) img.src = img.dataset.src;
        splash.style.display = 'grid';
        const close = () => {
            splash.style.opacity = '0';
            splash.style.pointerEvents = 'none';
            window.setTimeout(() => splash.remove(), 320);
        };
        splash.addEventListener('pointerdown', close, { once: true, passive: true });
        window.setTimeout(close, 1950);
    })();
</script>
