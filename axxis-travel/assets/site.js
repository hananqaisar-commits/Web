(() => {
    document.documentElement.classList.add('js');
    const cookieNotice = document.querySelector('.cookie-notice');
    const cookieSettings = document.querySelector('.cookie-settings');
    if (cookieNotice && cookieSettings) {
        const acknowledgementKey = 'axxis-cookie-notice-v1';
        const acknowledgementAge = 180 * 24 * 60 * 60 * 1000;
        let acknowledged = false;
        try {
            const dismissedAt = Number(localStorage.getItem(acknowledgementKey));
            acknowledged = dismissedAt > 0 && dismissedAt <= Date.now() && Date.now() - dismissedAt < acknowledgementAge;
        } catch {
            // The notice still works if the browser disallows persistent storage.
        }
        function showCookieNotice(visible) {
            cookieNotice.hidden = !visible;
            cookieSettings.setAttribute('aria-expanded',String(visible));
        }
        cookieSettings.hidden = false;
        showCookieNotice(!acknowledged);
        cookieSettings.addEventListener('click', () => {
            showCookieNotice(true);
            cookieNotice.querySelector('h2').focus({preventScroll:true});
        });
        cookieNotice.querySelector('.cookie-notice-dismiss').addEventListener('click', () => {
            try { localStorage.setItem(acknowledgementKey, String(Date.now())); } catch {}
            showCookieNotice(false);
            if (cookieSettings.getBoundingClientRect().top < innerHeight) cookieSettings.focus({preventScroll:true});
        });
    }

    const nav = document.querySelector('.navigation');
    const menu = document.querySelector('.menu-switch');
    const groups = [...nav.querySelectorAll('details')];
    const closeMenu = () => {
        groups.forEach(group => { group.open = false; });
        nav.classList.remove('is-open');
        menu.setAttribute('aria-expanded', 'false');
    };
    nav.setAttribute('data-lenis-prevent','');
    menu.addEventListener('click', () => {
        if (nav.classList.contains('is-open')) closeMenu();
        else {
            nav.classList.add('is-open');
            menu.setAttribute('aria-expanded', 'true');
            nav.querySelector('a').focus({preventScroll:true});
        }
    });
    groups.forEach(group => group.addEventListener('toggle', () => {
        if (group.open) groups.forEach(other => { if (other !== group) other.open = false; });
    }));
    document.addEventListener('click', e => {
        if (!menu.contains(e.target) && !nav.contains(e.target)) closeMenu();
    });
    document.addEventListener('keydown', e => {
        if (e.key !== 'Escape') return;
        const open = groups.find(group => group.open);
        if (open) { open.open = false; open.querySelector('summary').focus(); }
        else if (nav.classList.contains('is-open')) { closeMenu(); menu.focus(); }
    });
    matchMedia('(max-width:999px)').addEventListener('change', closeMenu);

    // Some touch browsers defer :active until the tap ends.
    let pressedControl = null;
    function clearTouchPress() {
        pressedControl?.classList.remove('touch-pressed');
        pressedControl = null;
    }
    document.addEventListener('pointerdown', event => {
        if (!event.isPrimary || event.pointerType !== 'touch') return;
        clearTouchPress();
        pressedControl = event.target.closest(
            '.btn, form button, .circle, .booking-toggle, .catalog-dialog-trigger, .catalog-pagination a, .package-star-links a, .whatsapp-action'
        );
        pressedControl?.classList.add('touch-pressed');
    }, {passive:true});
    for (const type of ['pointerup','pointercancel']) {
        window.addEventListener(type, event => {
            if (event.isPrimary && event.pointerType === 'touch') clearTouchPress();
        }, {passive:true});
    }
    window.addEventListener('pagehide',clearTouchPress);

    const hero = document.querySelector('.hero');
    if (!hero) return;
    const space = hero.querySelector('.booking-space');
    const bar = space.querySelector('.booking');
    const toggle = bar.querySelector('.booking-toggle');
    const date = bar.querySelector('[type=date]');
    const syncDate = () => date.parentNode.classList.toggle('has-date', !!date.value);
    date.addEventListener('input', syncDate);
    window.addEventListener('pageshow',syncDate);
    syncDate();
    const mobile = matchMedia('(max-width:759px)');
    const copy = hero.querySelector('.hero-copy');
    const dimensions = new ResizeObserver(() => {
        hero.style.setProperty('--copy-height', copy.offsetHeight + 'px');
        if (!bar.classList.contains('sticky')) space.style.minHeight = bar.offsetHeight + 'px';
    });
    dimensions.observe(copy);
    dimensions.observe(bar);
    const collapse = () => toggle.setAttribute('aria-expanded','false');
    toggle.addEventListener('click', () => toggle.setAttribute('aria-expanded',String(toggle.getAttribute('aria-expanded') !== 'true')));
    document.addEventListener('click', e => { if (!bar.contains(e.target)) collapse(); });
    bar.addEventListener('keydown', e => {
        if (e.key === 'Escape' && mobile.matches && bar.classList.contains('sticky')) {
            collapse();
            toggle.focus();
        }
    });
    new IntersectionObserver(([entry]) => {
        const sticky = entry.boundingClientRect.bottom <= 0;
        if (sticky === bar.classList.contains('sticky')) return;
        bar.classList.toggle('sticky',sticky);
        toggle.setAttribute('aria-expanded',String(sticky && bar.contains(document.activeElement)));
        if (sticky && !matchMedia('(prefers-reduced-motion:reduce)').matches) {
            bar.animate([{ opacity: .3, translate:'0 -8px' },{ opacity:1, translate:'0 0' }],
                { duration:200, easing:'cubic-bezier(.23,1,.32,1)' });
        }
    }).observe(hero);
    // Measure the natural bar in its slot again after a breakpoint change.
    mobile.addEventListener('change', () => {
        const sticky = bar.classList.contains('sticky');
        bar.classList.remove('sticky');
        space.style.minHeight = bar.offsetHeight + 'px';
        bar.classList.toggle('sticky',sticky);
        collapse();
    });
})();
