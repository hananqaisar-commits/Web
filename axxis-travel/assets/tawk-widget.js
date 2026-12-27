(() => {
    function loadChat() {
        if (document.getElementById('tawk-chat-widget')) return;
        window.Tawk_API = window.Tawk_API || {};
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
