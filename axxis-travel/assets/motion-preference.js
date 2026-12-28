(() => {
    const root = document.documentElement;
    const system = matchMedia('(prefers-reduced-motion: reduce)');
    const hoverDevice = matchMedia('(any-hover: hover) and (any-pointer: fine)');
    const preferences = new EventTarget();
    let inputType;

    // Keep the choice made with the old footer control. An explicit preview
    // link can override it for this tab without changing the device setting.
    const key = 'axxis-animation-preference';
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
        const reduced = choice === 'off' || (choice !== 'on' && system.matches);
        root.dataset.motion = reduced ? 'off' : 'on';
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
