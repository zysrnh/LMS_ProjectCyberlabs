const lesson = document.querySelector('[data-study-url]');
if (lesson) trackStudyTime(lesson);

function trackStudyTime(root) {
    let last = performance.now();
    let activeUntil = last + 90000;
    let pending = 0;
    let visible = !document.hidden && document.hasFocus();
    let submitting = false;

    function update() {
        const now = performance.now();
        if (visible && now - last <= 30000) {
            pending += Math.max(0, Math.min(activeUntil, now) - last);
        }
        last = now;
    }

    function takeSeconds() {
        update();
        const seconds = Math.min(30, Math.floor(pending / 1000));
        pending -= seconds * 1000;
        return seconds;
    }

    function flush() {
        if (submitting) return;
        const seconds = takeSeconds();
        if (!seconds) return;
        fetch(root.dataset.studyUrl, {
            method: 'POST',
            keepalive: true,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                Accept: 'application/json',
            },
            body: new URLSearchParams({ seconds }),
        }).catch(() => {});
    }

    function onVisibility() {
        update();
        visible = !document.hidden && document.hasFocus();
        if (visible) activeUntil = last + 90000;
        else flush();
    }

    for (const event of ['scroll', 'pointerdown', 'keydown', 'touchmove']) {
        document.addEventListener(event, () => {
            update();
            activeUntil = last + 90000;
        }, { capture: true, passive: true });
    }
    document.addEventListener('visibilitychange', onVisibility);
    window.addEventListener('blur', onVisibility);
    window.addEventListener('focus', onVisibility);
    window.addEventListener('pagehide', flush);
    window.addEventListener('pageshow', () => {
        submitting = false;
        last = performance.now();
        onVisibility();
    });
    window.setInterval(flush, 15000);

    root.addEventListener('submit', event => {
        submitting = true;
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'seconds';
        input.value = takeSeconds();
        event.target.append(input);
    });
}
