(() => {
    const form = document.querySelector('#flight-quote');
    const fields = form.elements;
    const quick = document.querySelector('.flight-quick');
    const legs = form.querySelector('.flight-legs');
    const today = new Intl.DateTimeFormat('sv-SE', {timeZone: 'Europe/London'}).format(new Date());
    fields.date.min = quick.elements.date.min = today;
    let count = 2;

    function updateRoute() {
        const returning = fields.trip.value === 'Return';
        fields.returnDate.closest('.flight-date').hidden = fields.returnDate.disabled = !returning;
        fields.returnDate.required = returning;
        fields.returnDate.min = fields.date.value || today;
        legs.hidden = fields.trip.value !== 'Multi-city';
        let previous = fields.date.value || today;
        for (let n = 1; n <= 5; n++) {
            const suffix = n === 1 ? '' : n;
            const start = fields['airport' + suffix];
            const end = fields['destination' + suffix];
            if (n > 1) {
                const leg = start.closest('fieldset');
                leg.disabled = leg.hidden = legs.hidden || n > count;
                fields['date' + n].min = previous;
                previous = fields['date' + n].value || previous;
            }
            const same = start.value.trim().toLowerCase() === end.value.trim().toLowerCase();
            end.setCustomValidity(same && end.value ? 'Choose a different destination airport.' : '');
        }
        for (const button of legs.querySelectorAll('[data-leg]')) {
            button.hidden = Number(button.dataset.leg) > 0 ? count === 5 : count === 2;
        }
    }
    form.addEventListener('input', updateRoute);
    legs.addEventListener('click', event => {
        const step = Number(event.target.dataset.leg);
        if (!step) return;
        count = Math.min(5, Math.max(2, count + step));
        updateRoute();
        if (step > 0) fields['airport' + count].focus();
        form.dispatchEvent(new Event('input', {bubbles: true}));
    });
    quick.hidden = false;
    quick.addEventListener('submit', event => {
        event.preventDefault();
        for (const [key, value] of new FormData(quick)) {
            if (!value.trim()) continue;
            fields[key].value = value;
            if (key === 'date') fields.date.dispatchEvent(new Event('change'));
        }
        form.dispatchEvent(new Event('input', {bubbles: true}));
        form.focus({preventScroll: true});
        form.scrollIntoView({block: 'start', behavior: window.siteMotion?.matches ? 'instant' : 'smooth'});
    });
    updateRoute();
})();
