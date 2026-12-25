(() => {
    const root = document.documentElement;
    const system = matchMedia('(prefers-reduced-motion: reduce)');
    const hoverDevice = matchMedia('(any-hover: hover) and (any-pointer: fine)');
    const storageKey = 'axxis-animation-preference';
    const preferences = new EventTarget();
    const validValues = ['system', 'on', 'off'];
    let inputType;
    let choice = 'on';
    try {
        const saved = localStorage.getItem(storageKey);
        if (validValues.includes(saved)) choice = saved;
    } catch {
        // Motion can still be configured for this page.
    }

    function updateMotion() {
        const reduced = choice === 'off' || (choice === 'system' && system.matches);
        const previous = root.dataset.motion;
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
        hover: { get: () => root.hasAttribute('data-hover') },
        choice: { get: () => choice }
    });
    preferences.setChoice = value => {
        if (!validValues.includes(value)) return;
        choice = value;
        try {
            localStorage.setItem(storageKey, value);
        } catch {}
        updateMotion();
    };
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
