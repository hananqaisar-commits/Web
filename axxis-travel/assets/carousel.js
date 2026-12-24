// One real, keyboard-accessible copy of each link. Only clone the trailing
// distance needed to cover the viewport as the last original scrolls out.
window.mountPackages = function mountPackages(root) {
    const track = root.querySelector('.track');
    const viewport = root.querySelector('.window');
    const cards = Array.from(track.children);
    const controls = root.querySelector('.carousel-controls');
    const playback = root.querySelector('.playback');
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const mouse = matchMedia('(hover: hover) and (pointer: fine)');
    const controller = new AbortController();
    const on = (node, event, listener, options = {}) =>
        node.addEventListener(event, listener, { ...options, signal: controller.signal });
    if (!cards.length) return () => {};

    const setX = gsap.quickSetter(track, 'x', 'px');
    const state = { x: 0 };
    let step = 0, width = 0, tween, pointer, suppressClick = false;
    let paused = false, hovered = false, focused = false, visible = false;
    let resumeAt = 0;
    function draw() {
        // Keep the position in one cycle, including while dragging backwards.
        setX(-gsap.utils.wrap(0, width, state.x));
    }
    function resize() {
        const fraction = step ? state.x / step : 0;
        tween?.kill();
        const gap = parseFloat(getComputedStyle(track).columnGap);
        step = cards[0].getBoundingClientRect().width + gap;
        width = step * cards.length;
        if (!width) return;
        const extra = Math.ceil(viewport.clientWidth / step) + 1;
        const target = cards.length + extra;
        while (track.childElementCount > target) track.lastElementChild.remove();
        while (track.childElementCount < target) {
            const copy = cards[track.childElementCount % cards.length].cloneNode(true);
            copy.querySelectorAll('a,button').forEach(control => { control.tabIndex = -1; });
            copy.setAttribute('aria-hidden', 'true');
            track.append(copy);
        }
        state.x = fraction * step;
        draw();
    }
    function advance(_, elapsed) {
        if (!visible || !width || paused || hovered || focused || pointer || reduced.matches ||
            document.hidden || tween?.isActive() || performance.now() < resumeAt) return;
        state.x = (state.x + Math.min(elapsed, 50) * (mouse.matches ? .026 : .017)) % width;
        draw();
    }
    function go(index, instant = false) {
        tween?.kill();
        resumeAt = performance.now() + 1800;
        const x = index * step;
        if (instant || reduced.matches) {
            state.x = x;
            draw();
        } else {
            tween = gsap.to(state, { x, duration: .42, ease: 'power3.out', onUpdate: draw });
        }
    }
    function move(dir) {
        const at = state.x / step;
        go(dir > 0 ? Math.floor(at + .03) + 1 : Math.ceil(at - .03) - 1);
    }
    function updateMotion() {
        playback.hidden = reduced.matches;
        if (reduced.matches) go(Math.round(state.x / step), true);
    }
    root.classList.add('enhanced');
    controls.hidden = false;
    viewport.scrollLeft = 0;
    resize();
    updateMotion();
    const sizes = new ResizeObserver(resize);
    sizes.observe(viewport);
    sizes.observe(cards[0]);
    const visibility = new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; });
    visibility.observe(root);
    gsap.ticker.add(advance);
    on(reduced, 'change', updateMotion);
    on(root, 'pointerenter', e => { hovered = mouse.matches && e.pointerType === 'mouse'; });
    on(root, 'pointerleave', () => { hovered = false; });
    // A dialog or a layout change can move the carousel out from under a stationary pointer.
    on(window, 'pointermove', e => {
        if (e.pointerType === 'mouse' && mouse.matches) hovered = root.contains(e.target);
    }, { passive:true });
    on(root, 'focusin', e => {
        focused = e.target.matches(':focus-visible');
        const index = cards.indexOf(e.target.closest('.package-tile'));
        if (focused && index >= 0) go(index, true);
    });
    on(root, 'focusout', () => { focused = false; });
    on(root.querySelector('.previous'), 'click', () => move(-1));
    on(root.querySelector('.next'), 'click', () => move(1));
    on(playback, 'click', () => {
        paused = !paused;
        playback.setAttribute('aria-label', paused ? 'Play carousel' : 'Pause carousel');
        playback.querySelector('path').setAttribute('d', paused ? 'M7 4v16l13-8Z' : 'M8 5v14m8-14v14');
    });
    on(viewport, 'pointerdown', e => {
        if (!e.isPrimary || e.button !== 0) return;
        tween?.kill();
        suppressClick = false;
        pointer = { id: e.pointerId, x: e.clientX, y: e.clientY, origin: state.x, dragging: false };
    });
    on(window, 'pointermove', e => {
        if (pointer?.id !== e.pointerId) return;
        const dx = pointer.x - e.clientX;
        if (!pointer.dragging) {
            if (Math.abs(dx) < 7 || Math.abs(dx) < Math.abs(pointer.y - e.clientY)) return;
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
        visibility.disconnect();
        tween?.kill();
        gsap.ticker.remove(advance);
        track.querySelectorAll('[aria-hidden="true"].package-tile').forEach(copy => copy.remove());
        gsap.set(track, { clearProps: 'transform' });
        controls.hidden = true;
        root.classList.remove('enhanced');
    };
};
