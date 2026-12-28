// Text reveal adapted from Ruixen UI. Native details keep the answers available without JS.
(() => {
    const items = [...document.querySelectorAll('.faq-topic details')];
    let current;
    for (const item of items) {
        item.addEventListener('toggle', () => {
            if (!item.open) return;
            // Also support browsers without native exclusive details groups.
            if (current && current !== item) current.open = false;
            current = item;
            if (!window.siteMotion || window.siteMotion.matches) return;
            const answer = item.querySelector('p');
            if (answer.childElementCount) return;
            // Wrap words only as needed, preserving spaces and normal line breaking.
            const words = answer.textContent.split(' ');
            const fragment = document.createDocumentFragment();
            words.forEach((word, i) => {
                const span = document.createElement('span');
                span.textContent = word;
                span.style.animationDelay = Math.min(300, i * 15) + 'ms';
                if (i) fragment.append(' ');
                fragment.append(span);
            });
            answer.replaceChildren(fragment);
        });
    }

    const search = document.querySelector('.faq-search');
    if (!search) return;
    const input = search.querySelector('input');
    const status = search.querySelector('[role=status]');
    const empty = document.querySelector('.faq-empty');
    const groups = [...document.querySelectorAll('.faq-topic')];
    const normalise = text => text.toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
    const index = items.map(item => normalise(item.textContent));

    function filter() {
        const query = normalise(input.value);
        const terms = query.split(' ');
        let count = 0;
        items.forEach((item, i) => {
            item.hidden = !terms.every(term => index[i].includes(term));
            if (item.hidden) item.open = false;
            else count++;
        });
        for (const group of groups) group.hidden = !group.querySelector('details:not([hidden])');
        empty.hidden = count !== 0;
        status.textContent = query ? count + (count === 1 ? ' answer' : ' answers') : '';
    }

    input.addEventListener('input', filter);
    empty.querySelector('button').addEventListener('click', () => {
        input.value = '';
        filter();
        input.focus();
    });
    window.addEventListener('pageshow', filter);
    search.hidden = false;
})();
