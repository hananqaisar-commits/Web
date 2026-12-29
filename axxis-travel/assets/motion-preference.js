(() => {
    const root = document.documentElement;
    const system = matchMedia('(prefers-reduced-motion: reduce)');
    const hoverDevice = matchMedia('(any-hover: hover) and (any-pointer: fine)');
    const preferences = new EventTarget();
    let inputType;

    const toggle = document.querySelector('.motion-switch');
    // Preview links override the saved preference for this tab until the next manual choice.
    // Motion starts on. Only the explicit system mode follows device preferences.
    const key = 'axxis-motion-switch-v1';
    const requested = new URLSearchParams(location.search).get('motion');
    let choice = ['on', 'off', 'system'].includes(requested) ? requested : null;
    try {
        if (choice) sessionStorage.setItem(key, choice);
        else choice = sessionStorage.getItem(key) || localStorage.getItem(key);
    } catch {
        // Storage can be blocked. A direct preview link still works.
    }

    function updateMotion() {
        const previous = root.dataset.motion;
        const reduced = choice === 'off' || (choice === 'system' && system.matches);
        root.dataset.motion = reduced ? 'off' : 'on';
        toggle?.setAttribute('aria-checked', String(!reduced));
        if (previous && previous !== root.dataset.motion) preferences.dispatchEvent(new Event('change'));
    }

    function updateHover() {
        const hover = inputType ? inputType === 'mouse' : hoverDevice.matches;
        const previous = root.hasAttribute('data-hover');
        root.toggleAttribute('data-hover', hover);
        if (previous !== hover) preferences.dispatchEvent(new Event('pointerchange'));
    }

    Object.defineProperties(preferences, {
        matches: { get: () => root.dataset.motion === 'off' },
        hover: { get: () => root.hasAttribute('data-hover') }
    });
    window.siteMotion = preferences;
    updateMotion();
    updateHover();

    if (toggle) {
        toggle.hidden = false;
        toggle.addEventListener('click', () => {
            choice = preferences.matches ? 'on' : 'off';
            updateMotion();
            try {
                localStorage.setItem(key, choice);
                sessionStorage.removeItem(key);
            } catch {
                // The switch still works on this page when storage is blocked.
            }
            const url = new URL(location.href);
            if (url.searchParams.has('motion')) {
                url.searchParams.delete('motion');
                history.replaceState(history.state, '', url);
            }
        });
    }

    function syncChoice() {
        try {
            choice = sessionStorage.getItem(key) || localStorage.getItem(key);
        } catch {
            return;
        }
        updateMotion();
    }
    window.addEventListener('pageshow', event => { if (event.persisted) syncChoice(); });
    window.addEventListener('storage', event => { if (event.key === key || event.key === null) syncChoice(); });
    system.addEventListener('change', updateMotion);
    hoverDevice.addEventListener('change', () => {
        inputType = undefined;
        updateHover();
    });
    function detectPointer(event) {
        const type = event.pointerType;
        if ((type === 'mouse' || type === 'touch') && type !== inputType) {
            inputType = type;
            updateHover();
        }
    }
    for (const event of ['pointerover', 'pointerdown']) {
        document.addEventListener(event, detectPointer, { capture: true, passive: true });
    }
})();
