(() => {
    const indicator = document.querySelector('.page-loading');
    if (document.readyState === 'complete') return;

    // Skip the indicator on fast loads and let the page remain usable if an asset hangs.
    const reveal = setTimeout(() => { indicator.hidden = false; }, 160);
    const expiry = setTimeout(finish, 5000);
    function finish() {
        clearTimeout(reveal);
        clearTimeout(expiry);
        indicator.hidden = true;
    }

    window.addEventListener('load', finish, { once: true });
    window.addEventListener('pagehide', finish, { once: true });
})();
