// One real, keyboard-accessible copy of each link. Only clone the trailing
// distance needed to cover the viewport as the last original scrolls out.
window.mountPackages = function mountPackages(root) {
    const track = root.querySelector('.track');
    const viewport = root.querySelector('.window');
    const cards = Array.from(track.children);
    const controls = root.querySelector('.carousel-controls');
    const reduced = window.siteMotion;
    const controller = new AbortController();
    const on = (node, event, listener, options = {}) =>
        node.addEventListener(event, listener, { ...options, signal: controller.signal });
    if (!cards.length) return () => {};

    const setX = gsap.quickSetter(track, 'x', 'px');
    const state = { x: 0 };
    let step = 0, width = 0, lastViewportWidth = 0, tween, pointer, suppressClick = false;
    function draw() {
        // Keep the position in one cycle, including while dragging backwards.
        setX(-gsap.utils.wrap(0, width, state.x));
    }
    function resize() {
        const fraction = step ? state.x / step : 0;
        const gap = parseFloat(getComputedStyle(track).columnGap);
        const nextStep = cards[0].getBoundingClientRect().width + gap;
        if (nextStep === step && viewport.clientWidth === lastViewportWidth) return;
        lastViewportWidth = viewport.clientWidth;
        tween?.kill();
        step = nextStep;
        width = step * cards.length;
        if (!width) return;
        const fits = width - gap <= viewport.clientWidth + 1;
        controls.hidden = fits;
        const extra = fits || root.hasAttribute('data-await-image') ? 0 : Math.ceil(viewport.clientWidth / step) + 1;
        const target = cards.length + extra;
        while (track.childElementCount > target) track.lastElementChild.remove();
        while (track.childElementCount < target) {
            const copy = cards[track.childElementCount % cards.length].cloneNode(true);
            copy.querySelectorAll('a,button,summary').forEach(control => { control.tabIndex = -1; });
            copy.querySelector('.package-disclosure')?.removeAttribute('open');
            copy.querySelector('.package-like')?.classList.remove('is-celebrating');
            copy.setAttribute('aria-hidden', 'true');
            track.append(copy);
        }
        state.x = fits ? 0 : fraction * step;
        draw();
    }
    function go(index, instant = false) {
        tween?.kill();
        const x = index * step;
        if (instant || reduced.matches) {
            state.x = x;
            draw();
        } else {
            tween = gsap.to(state, { x, duration: .42, ease: 'power3.out', onUpdate: draw });
        }
    }
    function closeDetails() {
        const details = track.querySelector('.package-disclosure[open]');
        if (details) details.open = false;
    }
    function move(dir) {
        closeDetails();
        const at = state.x / step;
        go(dir > 0 ? Math.floor(at + .03) + 1 : Math.ceil(at - .03) - 1);
    }
    function updateMotion() {
        if (reduced.matches) go(Math.round(state.x / step), true);
    }
    root.classList.add('enhanced');
    viewport.scrollLeft = 0;
    resize();
    updateMotion();
    // Cloning a lazy img can trigger a request even in a distant, clipped row.
    on(root, 'carousel-near', () => {
        lastViewportWidth = 0;
        resize();
    }, { once: true });
    const sizes = new ResizeObserver(resize);
    sizes.observe(viewport);
    sizes.observe(cards[0]);
    on(reduced, 'change', updateMotion);
    on(root, 'focusin', e => {
        if (controls.hidden) return;
        const focused = e.target.matches(':focus-visible');
        const index = cards.indexOf(e.target.closest('.package-tile'));
        if (focused && index >= 0) go(index, true);
    });
    on(root.querySelector('.previous'), 'click', () => move(-1));
    on(root.querySelector('.next'), 'click', () => move(1));
    on(viewport, 'pointerdown', e => {
        if (controls.hidden || !e.isPrimary || e.button !== 0) return;
        tween?.kill();
        suppressClick = false;
        pointer = { id: e.pointerId, x: e.clientX, y: e.clientY, origin: state.x, dragging: false };
    });
    on(window, 'pointermove', e => {
        if (pointer?.id !== e.pointerId) return;
        const dx = pointer.x - e.clientX;
        if (!pointer.dragging) {
            if (Math.abs(dx) < 7 || Math.abs(dx) < Math.abs(pointer.y - e.clientY)) return;
            closeDetails();
            pointer.dragging = true;
            viewport.setPointerCapture(e.pointerId);
        }
        state.x = pointer.origin + dx;
        draw();
    }, { passive: true });
    function finish(e) {
        if (pointer?.id !== e.pointerId) return;
        if (pointer.dragging) {
            suppressClick = true;
            const delta = (state.x - pointer.origin) / step;
            const distance = Math.abs(delta) > .12 ? Math.sign(delta) * Math.max(1,Math.round(Math.abs(delta))) : 0;
            go(Math.round(pointer.origin / step) + distance);
        }
        pointer = null;
    }
    on(window, 'pointerup', finish);
    on(window, 'pointercancel', finish);
    on(viewport, 'click', e => {
        if (suppressClick && e.detail) e.preventDefault();
        suppressClick = false;
    }, { capture: true });
    return () => {
        controller.abort();
        sizes.disconnect();
        tween?.kill();
        track.querySelectorAll('[aria-hidden="true"].package-tile').forEach(copy => copy.remove());
        gsap.set(track, { clearProps: 'transform' });
        controls.hidden = true;
        root.classList.remove('enhanced');
    };
};
