(() => {
    const results = document.querySelector('#package-results');
    const output = results.querySelector('.catalog-results-content');
    const status = results.querySelector('.catalog-results-status');
    const trigger = results.querySelector('.catalog-dialog-trigger');
    const toolbar = trigger.parentElement;
    const dialog = document.querySelector('#catalog-search-dialog');
    const slot = document.querySelector('.catalog-search-slot');
    const form = slot.querySelector('form');
    const compact = matchMedia('(width < 1000px)');
    const reduced = window.siteMotion || matchMedia('(prefers-reduced-motion: reduce)');
    const { gsap, ScrollTrigger } = window;
    const seenCards = new Set();
    let reveals, transition;

    if (dialog.showModal) {
        const content = dialog.querySelector('.catalog-dialog-content');
        function matchLayout() {
            if (compact.matches) {
                content.append(form);
                slot.hidden = true;
                trigger.hidden = false;
            } else {
                const wasOpen = dialog.open;
                if (wasOpen) dialog.close();
                slot.append(form);
                slot.hidden = false;
                trigger.hidden = true;
                if (wasOpen) form.querySelector('[type=search]').focus({ preventScroll: true });
            }
        }
        trigger.addEventListener('click', () => dialog.showModal());
        dialog.querySelector('.catalog-dialog-dismiss').addEventListener('click', () => dialog.close());
        compact.addEventListener('change', matchLayout);
        matchLayout();
    } else {
        slot.classList.add('inline-fallback');
    }

    function watchCards(skipVisible = false) {
        if (!gsap || !ScrollTrigger) return;
        gsap.registerPlugin(ScrollTrigger);
        const cards = [...output.querySelectorAll('.package-tile')];
        if (skipVisible || reduced.matches) {
            cards.forEach((card) => {
                if (card.getBoundingClientRect().top < innerHeight) seenCards.add(card.dataset.packageId);
            });
        }
        reveals?.revert();
        if (reduced.matches) return;
        reveals = gsap.context((context) => {
            let mounted = true;
            const candidates = cards.filter((card) => !seenCards.has(card.dataset.packageId));
            if (candidates.length)
                ScrollTrigger.batch(candidates, {
                    start: 'top 96%',
                    once: true,
                    interval: 0.025,
                    onEnter: (batch) => {
                        if (!mounted) return;
                        batch.forEach((card) => seenCards.add(card.dataset.packageId));
                        const targets = batch.filter((card) => !card.contains(document.activeElement));
                        if (!targets.length) return;
                        context.add(() =>
                            gsap.from(targets, {
                                y: compact.matches ? 8 : 20,
                                opacity: 0,
                                duration: 0.5,
                                stagger: 0.07,
                                ease: 'power3.out',
                                clearProps: 'transform,opacity',
                            })
                        );
                    },
                });
            return () => {
                mounted = false;
            };
        }, output);
        ScrollTrigger.refresh();
    }
    const grid = output.querySelector('.results');
    const cards = [...grid.children];
    const likeTemplate = output.querySelector('#catalog-like').content.firstElementChild;
    const empty = output.querySelector('[data-no-results]');
    const count = toolbar.querySelector('.catalog-count');
    const pager = output.querySelector('.catalog-pagination');
    const badge = document.createElement('span');
    badge.className = 'catalog-active-count';
    trigger.append(badge);
    const preferences = document.createElement('p');
    preferences.className = 'catalog-preferences';
    document.querySelector('.catalog-layout').before(preferences);
    const airportLinks = [...document.querySelectorAll('.catalog-airports a')];
    const base = new URL(location.href);
    const filterKeys = [
        'q',
        'airport',
        'category',
        'min_price',
        'budget',
        'stars',
        'nights',
        'party',
        'month',
        'stopover',
        'sort',
    ];
    const pageSize = cards.length === 9 ? 9 : 8; // Avoid a second page for a single remaining offer.
    let trip;
    function setSearch(url, params) {
        // Local previews may keep the page path in the query string.
        const view = url.pathname === '/' && new URL(url.href).searchParams.get('view');
        url.search = params;
        if (view) {
            const search = new URLSearchParams(url.search);
            search.set('view', view);
            url.search = search;
        }
    }
    function destination(params) {
        const url = new URL(base);
        setSearch(url, params);
        url.hash = 'package-results';
        return url;
    }

    function readFilters(params) {
        const values = {};
        for (const key of filterKeys) {
            const field = form.elements.namedItem(key);
            if (!field) continue;
            const value = (params.get(key) || '').trim().slice(0, 100);
            if (field instanceof RadioNodeList) field.value = '';
            field.value = value;
            if (field.validity?.valid === false) field.value = '';
            if (field.value) values[key] = field.value;
        }
        const active = Object.keys(values).length;
        badge.hidden = !active;
        badge.textContent = active ? active + ' active' : '';
        return values;
    }

    function readTrip(params) {
        const trip = new URLSearchParams();
        if (['Jeddah', 'Madina', 'Riyadh', 'Dammam'].includes(params.get('destination')))
            trip.set('destination', params.get('destination'));
        if (/^\d{4}-\d{2}-\d{2}$/.test(params.get('date'))) trip.set('date', params.get('date'));
        if (/^[1-9]\d?$/.test(params.get('adults'))) trip.set('adults', params.get('adults'));
        preferences.hidden = !trip.size;
        preferences.textContent =
            'Your request · ' +
            [...trip]
                .map(([key, value]) =>
                    key === 'adults' ? value + (value === '1' ? ' pilgrim' : ' pilgrims') : value
                )
                .join(' · ') +
            '. We’ll confirm dates and availability when you request a quote.';
        for (const clear of document.querySelectorAll('[data-clear-filters]')) clear.href = destination(trip);
        return trip;
    }

    function updateAirportLinks(filters) {
        for (const link of airportLinks) {
            const airport = link.textContent.trim();
            const url = destination(filters);
            url.searchParams.set('airport', airport);
            link.href = url;
            if (filters.get('airport') === airport) link.setAttribute('aria-current', 'true');
            else link.removeAttribute('aria-current');
        }
    }

    function matchingCards(values) {
        const words = values.q?.toLowerCase().match(/[\p{L}\p{N}]+/gu) ?? [];
        const matched = cards.filter((card) => {
            const d = card.dataset;
            const searchable = [card.querySelector('.card-copy strong').textContent, d.airport, d.month, d.stopover]
                .join(' ').toLowerCase();
            return (
                words.every((word) => searchable.includes(word)) &&
                ['airport', 'category', 'stars', 'nights', 'party', 'month', 'stopover'].every(
                    (key) => !values[key] || values[key] === d[key]
                ) &&
                (!values.min_price || +d.price >= +values.min_price) &&
                (!values.budget || +d.price <= +values.budget)
            );
        });
        if (values.sort)
            matched.sort(
                (a, b) => (a.dataset.price - b.dataset.price) * (values.sort === 'price-desc' ? -1 : 1)
            );
        return matched;
    }

    function render(animate = false) {
        transition?.kill();
        reveals?.revert();
        const params = new URLSearchParams(location.search);
        const values = readFilters(params);
        trip = readTrip(params);
        const filters = new URLSearchParams(trip);
        for (const [key, value] of Object.entries(values)) filters.set(key, value);
        updateAirportLinks(filters);

        const matched = matchingCards(values);
        const pages = Math.max(1, Math.ceil(matched.length / pageSize));
        const page = Math.max(1, Math.min(pages, parseInt(params.get('pg'), 10) || 1));
        const start = (page - 1) * pageSize;
        const visible = matched.slice(start, start + pageSize);
        const moving = animate && gsap && !reduced.matches && visible.length;
        const previous = moving
            ? new Map([...grid.children].map((card) => [card, card.getBoundingClientRect().top]))
            : null;

        const query = new URLSearchParams(filters);
        query.set('from', document.querySelector('h1').textContent.trim());
        if (page > 1) query.set('pg', page);
        const quotePreferences = new URLSearchParams(trip);
        if (filters.has('budget')) quotePreferences.set('budget', filters.get('budget'));
        for (const card of visible) {
            const link = card.querySelector('.package-card');
            // Only create the interactive heart SVG when its package first becomes visible.
            if (!card.querySelector('.package-like')) {
                const like = likeTemplate.cloneNode(true);
                like.dataset.packageLike = card.dataset.packageId;
                like.setAttribute('aria-label', 'Like ' + link.querySelector('.card-copy strong').textContent);
                card.querySelector('.package-card-actions').prepend(like);
            }
            setSearch(link, query);
            setSearch(card.querySelector('.package-quote'), quotePreferences);
            card.style.removeProperty('transform');
            card.style.removeProperty('opacity');
        }
        grid.replaceChildren(...visible);
        grid.hidden = !visible.length;
        empty.hidden = !!visible.length;
        if (count) {
            count.hidden = !visible.length;
            count.lastChild.textContent =
                start + 1 + '–' + (start + visible.length) + ' of ' + matched.length + ' packages';
        }
        const note = output.querySelector('.catalog-note');
        if (note) note.hidden = !visible.some((card) => card.querySelector('.sample-badge'));
        if (!visible.length) updateEmptyState(values, filters);
        updatePagination(filters, page, pages);
        status.textContent = matched.length + ' packages found';
        if (moving) animateResults(visible, previous);
        watchCards(animate);
    }

    function updateEmptyState(values, filters) {
        const reason = empty.querySelector('[data-reason]');
        if (reason)
            reason.textContent =
                values.budget && +values.min_price > +values.budget
                    ? 'Enter a minimum price below or equal to the maximum price.'
                    : 'Try a different name, price range or group size.';
        const quote = empty.querySelector('.raised-action');
        const quoteParams = new URLSearchParams(quote.search);
        for (const key of ['airport', 'category', 'budget', 'date', 'destination', 'adults']) {
            if (filters.has(key)) quoteParams.set(key, filters.get(key));
            else if (key !== 'category' || form.elements.namedItem(key)) quoteParams.delete(key);
        }
        quote.search = quoteParams;
    }

    function updatePagination(filters, page, pages) {
        pager.hidden = pages <= 1;
        pager.querySelector('span').textContent = 'Page ' + page + ' of ' + pages;
        for (const [selector, number] of [
            ['.previous', page - 1],
            ['.next', page + 1],
        ]) {
            const link = pager.querySelector(selector);
            const url = destination(filters);
            if (number > 1) url.searchParams.set('pg', number);
            link.hidden = number < 1 || number > pages;
            link.href = url;
        }
    }

    function animateResults(visible, previous) {
        const limit = compact.matches ? 6 : 18;
        const offsets = visible.map((card) => {
            const distance = previous.has(card) ? previous.get(card) - card.getBoundingClientRect().top : 8;
            return gsap.utils.clamp(-limit, limit, distance);
        });
        transition = gsap.fromTo(
            visible,
            { opacity: 0.35, y: (i) => offsets[i] },
            {
                opacity: 1,
                y: 0,
                stagger: 0.02,
                duration: 0.32,
                clearProps: 'opacity,transform',
                ease: 'power2.out',
            }
        );
    }

    function navigate(url, paginate = false) {
        if (dialog.open) dialog.close();
        if (url.href !== location.href) history.pushState(null, '', url);
        render(true);
        if (paginate) {
            results.focus({ preventScroll: true });
            results.scrollIntoView({ block: 'start', behavior: reduced.matches ? 'instant' : 'smooth' });
        }
    }
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const params = new URLSearchParams(trip);
        for (const [key, value] of new FormData(form)) if (value.trim()) params.set(key, value.trim());
        navigate(destination(params));
    });
    form.addEventListener('change', (event) => {
        if (!compact.matches && event.target.name === 'sort') form.requestSubmit();
    });
    document.addEventListener('click', (event) => {
        const link = event.target.closest('.catalog-pagination a, .catalog-airports a, [data-clear-filters]');
        if (
            !link ||
            event.defaultPrevented ||
            event.button ||
            event.ctrlKey ||
            event.shiftKey ||
            event.altKey ||
            event.metaKey
        )
            return;
        event.preventDefault();
        navigate(new URL(link.href), !!link.closest('.catalog-pagination'));
    });
    window.addEventListener('popstate', () => render(true));
    window.addEventListener('pagehide', () => {
        transition?.progress(1);
        reveals?.revert();
    });
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) render();
    });
    reduced.addEventListener('change', () => {
        transition?.progress(1);
        watchCards(true);
    });
    // Optional WebMCP search uses only published cards, never form data or saved preferences.
    async function registerPackageSearch() {
        const context = document.modelContext || navigator.modelContext;
        if (!context?.registerTool || !cards.length || grid.querySelector('.sample-badge')) return;
        await context.registerTool({
            name: 'search_umrah_packages',
            description: 'Search the current Axxis Travels catalogue by airport, nights or hotel stars. Prices are starting prices, not confirmed availability.',
            annotations: { readOnlyHint: true },
            inputSchema: {
                type: 'object',
                additionalProperties: false,
                properties: {
                    airport: { type: 'string', maxLength: 70, description: 'Departure city or airport' },
                    nights: { type: 'integer', enum: [7, 10, 14] },
                    stars: { type: 'integer', enum: [3, 4, 5] },
                },
            },
            async execute({ airport = '', nights, stars }) {
                const matches = matchingCards({
                    q: String(airport).slice(0, 70),
                    nights: String(nights ?? ''),
                    stars: String(stars ?? ''),
                    sort: 'price-asc',
                });
                const offers = matches.map(card => ({
                    title: card.querySelector('.card-copy strong').textContent,
                    price: card.querySelector('.card-bottom b').textContent,
                    url: location.origin + '/package/' + card.dataset.packageId + '/',
                }));
                return { content: [{ type: 'text', text: JSON.stringify(offers) }] };
            },
        });
    }
    registerPackageSearch().catch(() => {}); // Experimental browser support must not block normal search.
    render();
})();
