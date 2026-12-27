(() => {
    const results = document.querySelector('#package-results');
    const output = results.querySelector('.catalog-results-content');
    const status = results.querySelector('.catalog-results-status');
    const loading = results.querySelector('.catalog-loading');
    const trigger = results.querySelector('.catalog-dialog-trigger');
    const toolbar = trigger.parentElement;
    const dialog = document.querySelector('#catalog-search-dialog');
    const slot = document.querySelector('.catalog-search-slot');
    const form = slot.querySelector('form');
    const compact = matchMedia('(width < 1000px)');
    const reduced = window.siteMotion;
    const { gsap, ScrollTrigger } = window;
    const seenCards = new Set();
    let reveals, request, transition, loadingTimer;
    let displayedQuery = location.search;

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
                if (wasOpen) form.querySelector('[type=search]').focus({preventScroll:true});
            }
        }
        trigger.addEventListener('click', () => dialog.showModal());
        dialog.querySelector('.catalog-dialog-dismiss').addEventListener('click', () => dialog.close());
        compact.addEventListener('change', matchLayout);
        matchLayout();
    }

    function watchCards(skipVisible = false) {
        if (!gsap || !ScrollTrigger) return;
        gsap.registerPlugin(ScrollTrigger);
        const cards = [...output.querySelectorAll('.package-tile')];
        if (skipVisible || reduced.matches) {
            cards.forEach(card => {
                if (card.getBoundingClientRect().top < innerHeight) seenCards.add(card.dataset.packageId);
            });
        }
        reveals?.revert();
        if (reduced.matches) return;
        reveals = gsap.context(context => {
            let mounted = true;
            const candidates = cards.filter(card => !seenCards.has(card.dataset.packageId));
            if (candidates.length) ScrollTrigger.batch(candidates, {
                start:'top 96%',
                once:true,
                interval:.025,
                onEnter: batch => {
                    if (!mounted) return;
                    batch.forEach(card => seenCards.add(card.dataset.packageId));
                    const targets = batch.filter(card => !card.contains(document.activeElement));
                    if (!targets.length) return;
                    context.add(() => gsap.from(targets,{
                        y:compact.matches ? 8 : 20, opacity:0, duration:.5, stagger:.07,
                        ease:'power3.out', clearProps:'transform,opacity'
                    }));
                }
            });
            return () => { mounted = false; };
        }, output);
        ScrollTrigger.refresh();
    }
    watchCards();

    function stopTransition() {
        if (!transition) return;
        transition.kill();
        transition = null;
        gsap.set(output,{clearProps:'opacity,transform'});
        const cards = output.querySelectorAll('.package-tile');
        if (cards.length) gsap.set(cards,{clearProps:'transform,opacity'});
    }

    function finishLoading() {
        clearTimeout(loadingTimer);
        loading.hidden = true;
        output.removeAttribute('aria-busy');
    }

    function cancelResultsUpdate() {
        request?.abort();
        request = null;
        stopTransition();
        finishLoading();
        status.textContent = '';
    }

    async function loadResults(url, addHistory) {
        cancelResultsUpdate();
        const controller = new AbortController();
        request = controller;
        output.setAttribute('aria-busy','true');
        status.textContent = 'Updating packages';
        if (dialog.open) dialog.close();
        loadingTimer = setTimeout(() => { loading.hidden = false; }, 180);
        try {
            const response = await fetch(url, {signal:controller.signal});
            if (!response.ok) throw new Error('Catalogue request failed');
            const next = new DOMParser().parseFromString(await response.text(),'text/html');
            const nextContent = next.querySelector('.catalog-results-content');
            const nextForm = next.querySelector('.package-search-form');
            const nextTrigger = next.querySelector('.catalog-dialog-trigger');
            if (!nextContent || !nextForm || !nextTrigger) throw new Error('Catalogue results unavailable');
            if (controller.signal.aborted) return;
            clearTimeout(loadingTimer);

            function render() {
                if (controller.signal.aborted) return;
                request = null;
                const focused = document.activeElement;
                const restoreFormFocus = form.contains(focused);
                const focusedClearLink = focused.matches('[data-clear-filters]');
                reveals?.revert();
                const animate = gsap && !reduced.matches;
                const previous = new Map();
                if (animate) for (const card of output.querySelectorAll('.package-tile')) {
                    previous.set(card.dataset.packageId,card.getBoundingClientRect());
                }
                form.replaceChildren(...nextForm.childNodes);
                trigger.replaceChildren(...nextTrigger.childNodes);
                toolbar.querySelector('.catalog-count')?.remove();
                const count = next.querySelector('.catalog-count');
                if (count) toolbar.append(count);
                const airports = document.querySelector('.catalog-airports');
                if (airports) airports.replaceChildren(...next.querySelector('.catalog-airports').childNodes);
                document.querySelector('.catalog-preferences')?.remove();
                const preferences = next.querySelector('.catalog-preferences');
                if (preferences) document.querySelector('.catalog-layout').before(preferences);
                output.replaceChildren(...nextContent.childNodes);
                finishLoading();
                status.textContent = count?.textContent.trim() || output.querySelector('h2').textContent;
                if (restoreFormFocus) {
                    const control = form.elements.namedItem(focused.name);
                    const target = focusedClearLink ? form.querySelector('[data-clear-filters]') : control;
                    (target?.focus ? target : form.querySelector('.catalog-search-actions button')).focus({preventScroll:true});
                } else if (focusedClearLink) {
                    results.focus({preventScroll:true});
                }
                if (addHistory && url.href !== location.href) history.pushState(null,'',url);
                displayedQuery = url.search;
                if (animate) {
                    const cards = [...output.querySelectorAll('.package-tile')];
                    const positions = cards.map(card => card.getBoundingClientRect());
                    const limit = compact.matches ? 6 : 18;
                    const delta = (i,axis) => {
                        const old = previous.get(cards[i].dataset.packageId);
                        if (!old) return axis === 'top' ? 6 : 0;
                        return gsap.utils.clamp(-limit,limit,old[axis]-positions[i][axis]);
                    };
                    transition = gsap.timeline().fromTo(output,{opacity:0},{
                        opacity:1,duration:.24,ease:'power2.out',clearProps:'opacity'
                    });
                    if (cards.length) transition.from(cards,{
                        x:i=>delta(i,'left'), y:i=>delta(i,'top'), duration:.32,
                        ease:'power3.out', clearProps:'transform'
                    },0);
                } else gsap?.set(output, {clearProps:'opacity,transform'});
                watchCards(true);
            }

            if (gsap && !reduced.matches) {
                transition = gsap.to(output,{opacity:0,duration:.14,ease:'power2.in',onComplete:render});
            } else {
                render();
            }
        } catch (error) {
            if (controller.signal.aborted) return;
            finishLoading();
            if (addHistory) location.assign(url);
            else location.reload();
        }
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        const url = new URL(form.action);
        url.search = new URLSearchParams(new FormData(form));
        loadResults(url,true);
    });
    form.addEventListener('change', event => {
        if (!compact.matches && event.target.name === 'sort') form.requestSubmit();
    });
    function followFilter(event) {
        const link = event.target.closest('a');
        if (!link || event.defaultPrevented || event.button || event.ctrlKey || event.shiftKey || event.metaKey || event.altKey) return;
        event.preventDefault();
        loadResults(new URL(link.href),true);
    }
    form.addEventListener('click',followFilter);
    output.addEventListener('click',event => {
        if (event.target.closest('[data-clear-filters]')) followFilter(event);
    });
    document.querySelector('.catalog-airports')?.addEventListener('click',followFilter);
    window.addEventListener('popstate', () => {
        if (location.search !== displayedQuery) loadResults(new URL(location.href),false);
        else if (request) cancelResultsUpdate();
    });
    reduced.addEventListener('change', () => {
        if (reduced.matches) transition?.progress(1);
        watchCards(true);
    });
    window.addEventListener('pagehide', () => {
        cancelResultsUpdate();
        reveals?.revert();
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted) watchCards(true);
    });
})();
