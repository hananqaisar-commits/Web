// Native lazy loading reaches several screens ahead. Queue whole carousels together
// so the next slide and wraparound copies are ready before the first swipe.
(() => {
    const root = document.documentElement;
    if (window.IntersectionObserver) {
        const near = new IntersectionObserver(entries => {
            for (const {target, isIntersecting} of entries) {
                if (!isIntersecting) continue;
                target.removeAttribute('data-await-image');
                near.unobserve(target);
                if (target.matches('.carousel')) target.dispatchEvent(new Event('carousel-near'));
            }
        }, {rootMargin: '360px 0px'});
        for (const frame of document.querySelectorAll('.carousel, .results .card-photo, .service-card-art, .city, .package-overview-star')) {
            frame.setAttribute('data-await-image', '');
            near.observe(frame);
        }
    }
    root.classList.add('images-ready');
})();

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
