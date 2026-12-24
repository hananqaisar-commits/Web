(() => {
    document.documentElement.classList.add('js');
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

    const filters = document.querySelector('.catalog-filter-panel');
    if (filters) {
        const compact = matchMedia('(max-width:759px)');
        const matchLayout = () => { filters.open = !compact.matches; };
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
