// Keep the public wa.me URL as the static and mobile browser fallback.
function whatsappHandoff(url) {
    const agent = navigator.userAgent;
    const mobile = navigator.userAgentData?.mobile || /Android|iPhone|iPad|iPod/i.test(agent)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const phone = url.pathname.slice(1).replace(/\/$/, '');
    if (/Android/.test(agent) && /Chrome\//.test(agent) && !/; wv\)|SamsungBrowser|EdgA|OPR\//.test(agent)
        && url.origin === 'https://wa.me' && /^\d{7,15}$/.test(phone)) {
        // Only the store listing goes to Google Play. Never include an enquiry in the fallback URL.
        const store = encodeURIComponent('https://play.google.com/store/apps/details?id=com.whatsapp');
        const text = url.searchParams.get('text');
        const query = 'phone=' + phone + (text ? '&text=' + encodeURIComponent(text) : '');
        return {
            href: 'intent://send?' + query + '#Intent;scheme=whatsapp;package=com.whatsapp;S.browser_fallback_url=' + store + ';end',
            target: '_self',
        };
    }
    return { href: url.href, target: mobile ? '_self' : '_blank' };
}

(() => {
    document.documentElement.classList.add('js');
    const reducedMotion = window.siteMotion || { matches: true };
    for (const link of document.querySelectorAll('a[href^="https://wa.me/"]')) {
        const { href, target } = whatsappHandoff(new URL(link.href));
        link.target = target;
        if (link.href !== href) link.href = href;
    }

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
            cookieSettings.setAttribute('aria-expanded', String(visible));
        }
        cookieSettings.hidden = false;
        showCookieNotice(!acknowledged);
        cookieSettings.addEventListener('click', () => {
            showCookieNotice(true);
            cookieNotice.querySelector('h2').focus({ preventScroll: true });
        });
        cookieNotice.querySelector('.cookie-notice-dismiss').addEventListener('click', () => {
            try { localStorage.setItem(acknowledgementKey, String(Date.now())); } catch { }
            showCookieNotice(false);
            if (cookieSettings.getBoundingClientRect().top < innerHeight) cookieSettings.focus({ preventScroll: true });
        });
    }

    // One alternate local export if a selected image is missing on the CDN.
    for (const image of document.querySelectorAll(':is(.travel-service, .about-page) img[srcset]')) {
        function useFallback() {
            if (!image.srcset || !image.currentSrc || !navigator.onLine) return;
            const compact = image.srcset.split(' ')[0];
            const alternate = image.currentSrc === image.src ? compact : image.src;
            image.removeAttribute('srcset');
            image.src = alternate;
        }
        if (image.complete && !image.naturalWidth) useFallback();
        else image.addEventListener('error', useFallback, { once: true });
    }

    const nav = document.querySelector('.navigation');
    const menu = document.querySelector('.menu-switch');
    const disclosure = menu.parentElement;
    const groups = [...nav.querySelectorAll('details')];
    const tabs = [...nav.querySelectorAll(':scope > a, :scope > details > summary')];
    const currentTab = tabs.find(tab => tab.matches('[aria-current="page"], [data-current]'));
    const compactNav = matchMedia('(max-width:1099px)');
    let highlightedTab;
    function highlightTab(tab) {
        highlightedTab?.removeAttribute('data-highlighted');
        highlightedTab = tab;
        if (!tab || (compactNav.matches && !disclosure.open)) {
            nav.removeAttribute('data-glider');
            return;
        }
        const bounds = tab.getBoundingClientRect();
        const parent = nav.getBoundingClientRect();
        nav.style.setProperty('--glider-x', `${bounds.left - parent.left - nav.clientLeft + nav.scrollLeft}px`);
        nav.style.setProperty('--glider-y', `${bounds.top - parent.top - nav.clientTop + nav.scrollTop}px`);
        nav.style.setProperty('--glider-width', `${bounds.width}px`);
        tab.setAttribute('data-highlighted', '');
        nav.setAttribute('data-glider', '');
    }
    function restoreTab() {
        highlightTab(nav.querySelector('details[open] > summary') || currentTab);
    }
    for (const tab of tabs) {
        tab.addEventListener('pointerenter', event => {
            if (event.pointerType === 'mouse') highlightTab(tab);
        });
        tab.addEventListener('focus', () => highlightTab(tab));
    }
    nav.addEventListener('pointerleave', restoreTab);
    const navSize = new ResizeObserver(() => highlightTab(highlightedTab || currentTab));
    navSize.observe(nav);
    tabs.forEach(tab => navSize.observe(tab));
    // The initial ResizeObserver notification positions the glider after layout.
    const closeMenu = () => {
        groups.forEach(group => { group.open = false; });
        disclosure.open = false;
        restoreTab();
    };
    nav.addEventListener('focusout', event => {
        if (!event.relatedTarget || nav.contains(event.relatedTarget)) return;
        if (event.relatedTarget === menu) restoreTab();
        else closeMenu();
    });
    nav.setAttribute('data-lenis-prevent', '');
    disclosure.addEventListener('toggle', () => {
        if (disclosure.open) (currentTab || tabs[0]).focus({ preventScroll: true });
        else closeMenu();
    });
    groups.forEach(group => group.addEventListener('toggle', () => {
        if (group.open) groups.forEach(other => { if (other !== group) other.open = false; });
        restoreTab();
    }));
    document.addEventListener('click', e => {
        if (!menu.contains(e.target) && !nav.contains(e.target)) closeMenu();
    });
    document.addEventListener('keydown', e => {
        if (e.key !== 'Escape') return;
        const open = groups.find(group => group.open);
        if (open) { open.open = false; open.querySelector('summary').focus({ preventScroll: true }); }
        else if (disclosure.open) { closeMenu(); menu.focus({ preventScroll: true }); }
    });
    matchMedia('(max-width:1099px)').addEventListener('change', closeMenu);

    // Keep tap feedback visible long enough to paint before a link changes pages.
    const tapFeedbackMs = 180;
    let pressedControl = null;
    let pressTimer;
    let navigationTimer;
    function clearTouchPress() {
        clearTimeout(pressTimer);
        pressedControl?.classList.remove('touch-pressed');
        pressedControl = null;
    }
    document.addEventListener('pointerdown', event => {
        if (!event.isPrimary || event.pointerType !== 'touch') return;
        clearTimeout(navigationTimer);
        clearTouchPress();
        pressedControl = event.target.closest(
            '.btn, .booking-link, .menu-switch, .hero-explore, .destination-learn, .package-card, form button, .circle, .booking-toggle, .catalog-dialog-trigger, .catalog-pagination a, .package-star-links a, .whatsapp-action, .navigation__dropdown a'
        );
        pressedControl?.classList.add('touch-pressed');
    }, { passive: true });
    window.addEventListener('pointerup', event => {
        if (event.isPrimary && event.pointerType === 'touch' && pressedControl) {
            pressTimer = setTimeout(clearTouchPress, tapFeedbackMs);
        }
    }, { passive: true });
    window.addEventListener('pointercancel', event => {
        if (event.isPrimary && event.pointerType === 'touch') clearTouchPress();
    }, { passive: true });
    document.addEventListener('click', event => {
        const link = event.target.closest('a.hero-explore, a.destination-learn, a.raised-action, a.booking-link, .navigation > a, .navigation__dropdown a');
        const touch = event.pointerType ? event.pointerType === 'touch' : link === pressedControl;
        const navTab = link?.parentElement === nav;
        const headerAction = navTab || link?.matches('.booking-link');
        if (!link || (!touch && !headerAction) || !event.detail || reducedMotion.matches || event.defaultPrevented || event.button ||
            event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (link.origin !== location.origin || (link.target && link.target !== '_self') || link.hasAttribute('download')) return;
        // Form shortcuts use the browser's native fragment navigation and focus.
        if (link.hash) return;
        if (navTab) highlightTab(link);
        event.preventDefault();
        clearTimeout(navigationTimer);
        if (pressedControl !== link) clearTouchPress();
        pressedControl = link;
        link.classList.add('touch-pressed');
        clearTimeout(pressTimer);
        navigationTimer = setTimeout(() => location.assign(link.href), navTab ? 260 : tapFeedbackMs);
    });
    window.addEventListener('pagehide', () => {
        clearTimeout(navigationTimer);
        clearTouchPress();
    });
    window.addEventListener('pageshow', restoreTab);

    const packageArea = document.querySelector('.home-packages, #package-results, .package-detail-actions');
    if (packageArea) {
        const likeSelector = '[data-package-like]';
        const likePrefix = 'axxis-package-like:';
        const temporaryLikes = new Map();
        function syncPackageLikes() {
            for (const button of packageArea.querySelectorAll(likeSelector)) {
                const key = likePrefix + button.dataset.packageLike;
                let liked = temporaryLikes.get(key) ?? false;
                try { liked = localStorage.getItem(key) === '1'; } catch { }
                button.setAttribute('aria-pressed', String(liked));
                button.hidden = false;
            }
        }
        packageArea.addEventListener('click', event => {
            const button = event.target.closest(likeSelector);
            if (!button || event.defaultPrevented) return;
            const key = likePrefix + button.dataset.packageLike;
            const liked = button.getAttribute('aria-pressed') !== 'true';
            temporaryLikes.set(key, liked);
            try {
                if (liked) localStorage.setItem(key, '1');
                else localStorage.removeItem(key);
            } catch { }
            syncPackageLikes();
            button.classList.toggle('is-celebrating', liked && !reducedMotion.matches);
        });
        packageArea.addEventListener('animationend', event => {
            if (event.animationName === 'package-like-fill') event.target.closest(likeSelector)?.classList.remove('is-celebrating');
        });
        new MutationObserver(syncPackageLikes).observe(packageArea, { childList: true, subtree: true });
        window.addEventListener('storage', event => {
            if (!event.key || event.key.startsWith(likePrefix)) syncPackageLikes();
        });
        window.addEventListener('pageshow', syncPackageLikes);
        syncPackageLikes();
    }

    const hero = document.querySelector('.hero');
    if (!hero) return;
    const space = hero.querySelector('.booking-space');
    const bar = space.querySelector('.booking');
    const toggle = bar.querySelector('.booking-toggle');
    const date = bar.querySelector('[type=date]');
    const syncDate = () => date.parentNode.classList.toggle('has-date', !!date.value);
    date.addEventListener('input', syncDate);
    window.addEventListener('pageshow', syncDate);
    syncDate();
    const mobile = matchMedia('(max-width:759px)');
    const copy = hero.querySelector('.hero-copy');
    const dimensions = new ResizeObserver(() => {
        const height = copy.offsetHeight;
        const barHeight = bar.offsetHeight;
        hero.style.setProperty('--copy-height', height + 'px');
        if (!bar.classList.contains('sticky')) space.style.minHeight = barHeight + 'px';
    });
    dimensions.observe(copy);
    dimensions.observe(bar);
    const collapse = () => toggle.setAttribute('aria-expanded', 'false');
    toggle.addEventListener('click', () => toggle.setAttribute('aria-expanded', String(toggle.getAttribute('aria-expanded') !== 'true')));
    document.addEventListener('click', event => {
        if (!bar.contains(event.target) && !event.target.closest('dialog.booking-choice')) collapse();
    });
    bar.addEventListener('keydown', e => {
        if (e.key === 'Escape' && mobile.matches && bar.classList.contains('sticky')) {
            collapse();
            toggle.focus({ preventScroll: true });
        }
    });
    new IntersectionObserver(([entry]) => {
        const sticky = entry.boundingClientRect.bottom <= 0;
        if (sticky === bar.classList.contains('sticky')) return;
        bar.classList.toggle('sticky', sticky);
        toggle.setAttribute('aria-expanded', String(sticky && bar.contains(document.activeElement)));
        if (sticky && !reducedMotion.matches) {
            bar.animate([{ opacity: .3, translate: '0 -8px' }, { opacity: 1, translate: '0 0' }],
                { duration: 200, easing: 'cubic-bezier(.23,1,.32,1)' });
        }
    }).observe(hero);
    // Measure the natural bar in its slot again after a breakpoint change.
    mobile.addEventListener('change', () => {
        const sticky = bar.classList.contains('sticky');
        bar.classList.remove('sticky');
        space.style.minHeight = bar.offsetHeight + 'px';
        bar.classList.toggle('sticky', sticky);
        collapse();
    });
})();

(() => {
    const dock = document.querySelector('.quick-contact');
    const footer = document.querySelector('#site-footer');
    if (!dock || !footer || !window.IntersectionObserver) return;
    const blockers = new Set();
    function updateDock(entries) {
        for (const entry of entries) {
            if (entry.isIntersecting) blockers.add(entry.target);
            else blockers.delete(entry.target);
        }
        dock.hidden = blockers.size > 0;
    }
    const observer = new IntersectionObserver(updateDock);
    observer.observe(footer);
    // Keep fixed shortcuts clear of fields and submit controls, including after rotation.
    const forms = document.querySelectorAll('form[action="/api/enquiry.php"], .flight-quick');
    if (!forms.length) return;
    let fieldObserver;
    function watchBottomEdge() {
        fieldObserver?.disconnect();
        const top = Math.max(0, window.innerHeight - 96);
        fieldObserver = new IntersectionObserver(updateDock, {rootMargin: '-' + top + 'px 0px 0px'});
        forms.forEach(form => fieldObserver.observe(form));
    }
    watchBottomEdge();
    window.addEventListener('resize', watchBottomEdge);
})();
