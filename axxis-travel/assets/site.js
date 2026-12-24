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
            '.btn, form button, .circle, .booking-toggle, .catalog-dialog-trigger, .catalog-pagination a, .package-star-links a, .footer-whatsapp, a.package-whatsapp'
        );
        pressedControl?.classList.add('touch-pressed');
    }, {passive:true});
    for (const type of ['pointerup','pointercancel']) {
        window.addEventListener(type, event => {
            if (event.isPrimary && event.pointerType === 'touch') clearTouchPress();
        }, {passive:true});
    }
    window.addEventListener('pagehide',clearTouchPress);

    const catalogDialog = document.querySelector('#catalog-search-dialog');
    if (catalogDialog?.showModal) {
        const form = document.querySelector('.package-search-form');
        const slot = form.parentElement;
        const trigger = document.querySelector('.catalog-dialog-trigger');
        const content = catalogDialog.querySelector('.catalog-dialog-content');
        const search = form.querySelector('[type=search]');
        const compact = matchMedia('(max-width:759px)');
        const matchLayout = () => {
            if (compact.matches) {
                content.append(form);
                slot.hidden = true;
                trigger.hidden = false;
            } else {
                const wasOpen = catalogDialog.open;
                if (wasOpen) catalogDialog.close();
                slot.append(form);
                slot.hidden = false;
                trigger.hidden = true;
                if (wasOpen) search.focus({preventScroll:true});
            }
        };
        trigger.addEventListener('click', () => {
            closeMenu();
            catalogDialog.showModal();
        });
        catalogDialog.querySelector('.catalog-dialog-dismiss').addEventListener('click', () => catalogDialog.close());
        matchLayout();
        compact.addEventListener('change', matchLayout);
    }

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
        const sticky = entry.boundingClientRect.bottom < 0;
        if (sticky === bar.classList.contains('sticky')) return;
        bar.classList.toggle('sticky',sticky);
        toggle.setAttribute('aria-expanded',String(sticky && bar.contains(document.activeElement)));
        if (sticky && !matchMedia('(prefers-reduced-motion:reduce)').matches) {
            bar.animate([{ opacity: .3, translate:'0 -8px' },{ opacity:1, translate:'0 0' }],
                { duration:200, easing:'cubic-bezier(.23,1,.32,1)' });
        }
    }).observe(space);
    // Measure the natural bar in its slot again after a breakpoint change.
    mobile.addEventListener('change', () => {
        const sticky = bar.classList.contains('sticky');
        bar.classList.remove('sticky');
        space.style.minHeight = bar.offsetHeight + 'px';
        bar.classList.toggle('sticky',sticky);
        collapse();
    });

    const tour = document.querySelector('#tour');
    const slides = [...tour.querySelectorAll('figure')];
    let index = 0, timer;
    function show(i) {
        index = (i + slides.length) % slides.length;
        slides.forEach((slide, n) => { slide.hidden = index !== n; });
    }
    document.querySelector('.watch').addEventListener('click', e => {
        if (!tour.showModal) return;
        e.preventDefault();
        // The fallback href is for non-dialog browsers only. Do not let Lenis
        // also navigate to #journey behind the open photo viewer.
        e.stopPropagation();
        closeMenu();
        show(0);
        tour.showModal();
        if (!matchMedia('(prefers-reduced-motion:reduce)').matches) {
            timer = setInterval(() => {
                show(index+1);
                if (index === slides.length-1) clearInterval(timer);
            }, 3700);
        }
    });
    tour.querySelector('.close').onclick = () => tour.close();
    tour.querySelector('.next').onclick = () => { clearInterval(timer); show(index+1); };
    tour.querySelector('.previous').onclick = () => { clearInterval(timer); show(index-1); };
    tour.addEventListener('close', () => clearInterval(timer));
})();
