(() => {
    const params = new URLSearchParams(location.search);

    // Only bring public travel preferences forward. Never use a caller-supplied return URL.
    const back = document.querySelector('.package-trail a.back');
    if (back) {
        const section = [...document.querySelectorAll('.navigation__dropdown a')].find(
            (link) => link.textContent === params.get('from')
        );
        const target = new URL(section?.href || back.href);
        if (section) back.textContent = section.textContent.trim();
        const quote = new URL(document.querySelector('.package-detail-actions .raised-action').href);
        for (const key of [
            'q',
            'stars',
            'party',
            'nights',
            'min_price',
            'category',
            'sort',
            'pg',
            'month',
            'stopover',
            'date',
            'destination',
            'airport',
            'adults',
            'budget',
        ]) {
            if (!params.has(key)) continue;
            target.searchParams.set(key, params.get(key));
            if (['date', 'destination', 'adults', 'budget'].includes(key))
                quote.searchParams.set(key, params.get(key));
        }
        target.hash = 'package-results';
        back.href = target;
        document.querySelector('.package-detail-actions .raised-action').href = quote;
    }
    const feedback = document.querySelector('.enquiry-feedback');
    if (!feedback) return;
    const form = feedback.closest('form');
    const button = form.querySelector('button[type=submit]');
    const spinner = feedback.querySelector('.enquiry-loader');
    const status = feedback.querySelector('[role=status]');
    const correction = feedback.querySelector('.enquiry-correct');
    const card = document.querySelector('.enquiry-toast');
    const fields = form.elements;
    if (form.id === 'contact-message' && params.get('channel') === 'support') fields.topic.value = 'Booking Support';
    card.querySelector('.confirmation-close').addEventListener('click', () => card.close());
    if (form.matches('.quote')) {
        fields.date.min = new Intl.DateTimeFormat('sv-SE', { timeZone: 'Europe/London' }).format(new Date());
        for (const key of ['date', 'destination', 'airport', 'adults', 'budget', 'category']) {
            const value = params.get(key);
            if (!value || (fields.package.value && ['airport', 'category'].includes(key) && fields[key].value)) continue;
            if (key === 'category' && !/^[A-Za-z0-9 -]{1,60}$/.test(value)) continue;
            const control = fields.namedItem(key);
            const old = control.value;
            control.value = value;
            if (control.value !== value || !control.validity.valid) control.value = old;
        }
        const preference = form.querySelector('.quote-preference');
        if (preference && fields.category.value) {
            preference.textContent = 'Your request · ' + fields.category.value;
            preference.hidden = false;
        }
    }
    if (form.matches('.airport-quote-form')) {
        for (const [field, value] of [
            ['airport', params.get('airport')],
            ['month', params.get('month')],
            ['persons', params.get('party') || params.get('adults')],
        ]) {
            if (value && [...fields[field].options].some((option) => option.value === value))
                fields[field].value = value;
        }
    }
    let pending = false;
    let editedDuringSend = false;
    let invalidField;
    function showValidation() {
        invalidField = null;
        for (const field of fields) {
            if (!field.willValidate) continue;
            if (field.validity.valid) {
                field.removeAttribute('aria-invalid');
            } else {
                field.setAttribute('aria-invalid', 'true');
                invalidField ??= field;
            }
        }
        correction.hidden = !invalidField;
        if (!invalidField) return false;
        const label = invalidField.labels?.[0];
        const fieldName = label?.firstChild.textContent.trim().replace(/\s*\*$/, '');
        status.textContent = (fieldName ? fieldName + ': ' : '') + invalidField.validationMessage;
        return true;
    }

    correction.addEventListener('click', () => {
        const picker = invalidField?.closest('.has-picker')?.querySelector('.booking-picker-trigger');
        (picker || invalidField)?.focus();
    });
    form.addEventListener('input', () => {
        if (pending) {
            editedDuringSend = true;
            return;
        }
        button.disabled = false;
        button.removeAttribute('data-sent');
        if (!invalidField || !showValidation()) status.textContent = '';
    });

    async function send(data, signal) {
        const response = await fetch(form.action, {
            method: 'POST', headers: {'Content-Type': 'application/json'},
            credentials: 'omit', redirect: 'error', body: JSON.stringify(data), signal,
        });
        if (response.status === 429) throw new Error('limit');
        if (response.status === 422) throw new Error('invalid');
        if (!response.ok) throw new Error('unconfirmed');
        const result = await response.json();
        if (response.status === 200 && result.status === 'delivered') return null;
        if (response.status !== 202 || result.status !== 'pending' || !/^[a-f0-9]{64}$/.test(result.receipt)) {
            throw new Error('unconfirmed');
        }
        return result.receipt;
    }

    form.noValidate = true;
    button.disabled = false;
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (pending || button.disabled || showValidation()) return;
        const data = Object.fromEntries(new FormData(form));
        if (data.company_website || data.consent !== '1') return;
        if (!navigator.onLine) {
            status.textContent = 'You’re offline. Your details are still here. Reconnect and try again.';
            return;
        }
        pending = true;
        editedDuringSend = false;
        spinner.hidden = false;
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.setAttribute('data-sending', '');
        status.textContent = 'Sending your request…';
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 45000);
        try {
            // A provider acknowledgement is not proof of delivery. Poll only with the opaque receipt.
            let receipt = await send(data, controller.signal);
            for (let wait = 1000; receipt; wait = Math.min(4000, wait + 500)) {
                await new Promise(resolve => setTimeout(resolve, wait));
                receipt = await send({receipt}, controller.signal);
            }
            if (!editedDuringSend) button.setAttribute('data-sent', '');
            status.textContent = editedDuringSend ? 'Request received. Your later edits were not included.' : 'Your request has been received.';
            card.querySelector('bdi').textContent = data.name.trim();
            card.showModal();
        } catch (error) {
            status.textContent = error.message === 'limit' ? 'Please wait ten minutes before trying again.'
                : error.message === 'invalid' ? 'Please check your contact details and travel information.'
                : 'We could not confirm delivery. Your details are still here. Please try again or contact us directly.';
        } finally {
            clearTimeout(timeout);
            spinner.hidden = true;
            pending = false;
            button.disabled = button.hasAttribute('data-sent');
            button.removeAttribute('data-sending');
            button.removeAttribute('aria-busy');
        }
    });
})();
