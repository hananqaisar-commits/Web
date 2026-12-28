(() => {
    function keepFooterClear(api) {
        const footer = document.getElementById('site-footer');
        if (!footer || !window.IntersectionObserver) return;
        let overFooter = false;
        let hiddenByPage = false;
        function syncLauncher() {
            if (overFooter) {
                if (hiddenByPage || api.isChatMaximized() || api.isChatHidden()) return;
                hiddenByPage = true;
                api.hideWidget();
            } else if (hiddenByPage) {
                hiddenByPage = false;
                api.showWidget();
            }
        }

        const onLoad = api.onLoad;
        const onMinimize = api.onChatMinimized;
        api.onLoad = function (...args) {
            onLoad?.apply(this, args);
            new IntersectionObserver(([entry]) => {
                overFooter = entry.isIntersecting;
                syncLauncher();
            }).observe(footer);
        };
        // Leave a conversation open until the visitor minimises it.
        api.onChatMinimized = function (...args) {
            onMinimize?.apply(this, args);
            syncLauncher();
        };
    }

    function loadChat() {
        if (document.getElementById('tawk-chat-widget')) return;
        window.Tawk_API = window.Tawk_API || {};
        keepFooterClear(window.Tawk_API);
        window.Tawk_LoadStart = new Date();

        const script = document.createElement('script');
        script.id = 'tawk-chat-widget';
        script.src = 'https://embed.tawk.to/6b30e8df41942e44491ba426/1kargrahu';
        script.async = true;
        script.crossOrigin = 'anonymous';
        script.referrerPolicy = 'strict-origin';
        document.body.append(script);
    }
    if (document.readyState === 'complete') loadChat();
    else window.addEventListener('load', loadChat, { once: true });
})();
