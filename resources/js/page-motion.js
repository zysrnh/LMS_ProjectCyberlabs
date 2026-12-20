// Browsers without cross-document transitions still get a short navigation cue.
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const nativeNavigation = 'onpageswap' in window && 'onpagereveal' in window
    && CSS.supports('view-transition-name', 'page-content');

if (!nativeNavigation && !reducedMotion.matches) {
    const content = document.querySelector('main');
    let leaving = false;

    const enter = () => {
        leaving = false;
        if (!content || reducedMotion.matches) return;
        content.getAnimations().forEach(animation => animation.cancel());
        content.animate([
            { opacity: 0.85, transform: 'translateY(5px)' },
            { opacity: 1, transform: 'translateY(0)' },
        ], { duration: 180, easing: 'ease-out' });
    };

    window.addEventListener('pageshow', enter);
    if (document.readyState === 'complete') enter();

    document.addEventListener('click', async event => {
        const link = event.target.closest('a[href]');
        if (!content || !link || event.defaultPrevented || event.button !== 0
            || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey
            || link.hasAttribute('download') || (link.target && link.target !== '_self')
            || reducedMotion.matches || document.querySelector('dialog[open]')) return;

        const url = new URL(link.href, location.href);
        if (url.origin !== location.origin || !['http:', 'https:'].includes(url.protocol)
            || (url.pathname === location.pathname && url.search === location.search)) return;

        event.preventDefault();
        if (leaving) return;
        leaving = true;
        const animation = content.animate([
            { opacity: 1, transform: 'translateY(0)' },
            { opacity: 0.8, transform: 'translateY(-4px)' },
        ], { duration: 110, easing: 'ease-in' });
        await animation.finished.catch(() => {});
        location.assign(url.href);
    });
}
