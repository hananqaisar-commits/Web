(() => {
    const indicator = document.querySelector('.page-loading');
    const isReload = performance.getEntriesByType('navigation')[0]?.type === 'reload';
    let shownAt;
    let hideTimer;

    function show() {
        indicator.hidden = false;
        shownAt = performance.now();
    }

    // A manual refresh always gets feedback. Other visits show it only when loading takes time.
    if (isReload) show();
    const reveal = !isReload && document.readyState !== 'complete' ? setTimeout(show, 160) : undefined;
    const expiry = setTimeout(finish, 5000);

    function finishAfterLoad() {
        clearTimeout(reveal);
        if (shownAt === undefined) {
            finish();
            return;
        }
        const minimumVisible = isReload ? 650 : 240;
        const remaining = Math.max(0, minimumVisible - (performance.now() - shownAt));
        hideTimer = setTimeout(finish, remaining);
    }

    function finish() {
        clearTimeout(reveal);
        clearTimeout(hideTimer);
        clearTimeout(expiry);
        indicator.hidden = true;
    }

    if (document.readyState === 'complete') finishAfterLoad();
    else window.addEventListener('load', finishAfterLoad, { once: true });
    window.addEventListener('pagehide', finish, { once: true });
})();
