<div
    id="pwa-launch-splash"
    aria-hidden="true"
    style="display: none;"
    class="fixed inset-0 z-[120] flex flex-col items-center justify-center bg-[#F7F9FC] transition-opacity duration-300 ease-out"
>
    <div class="flex flex-col items-center gap-3 px-6 text-center">
        <img
            data-src="{{ asset('images/brand/animated-primary-light.svg') }}"
            alt="CSBI"
            width="140"
            height="150"
            class="h-28 w-auto object-contain"
        >
        <p class="text-xs font-semibold tracking-wide text-[#1860C3]">LMS CSBI</p>
    </div>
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
        splash.style.display = 'flex';
        const close = () => {
            splash.style.opacity = '0';
            splash.style.pointerEvents = 'none';
            window.setTimeout(() => splash.remove(), 320);
        };
        splash.addEventListener('pointerdown', close, { once: true, passive: true });
        window.setTimeout(close, 950);
    })();
</script>
