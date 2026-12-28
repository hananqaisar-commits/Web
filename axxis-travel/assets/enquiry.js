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
    const options = document.querySelector('.delivery-options');
    if (!options) return;
    const form = options.closest('form');
    const button = form.querySelector('button[type=submit]');
    const emailButton = form.querySelector('.email-submit');
    const feedback = form.querySelector('.enquiry-feedback');
    const spinner = feedback.querySelector('.enquiry-loader');
    const status = feedback.querySelector('[role=status]');
    const correction = feedback.querySelector('.enquiry-correct');
    const emailFallback = feedback.querySelector('.enquiry-email-fallback');
    const draft = feedback.querySelector('textarea');
    const toast = document.querySelector('.enquiry-toast');
    const whatsapp = options.dataset.whatsapp;
    const direct = options.dataset.direct === '1';
    const requiresTurnstile = options.dataset.turnstile === '1';
    const fields = form.elements;
    if (emailButton && form.id === 'contact-message') {
        function selectInbox(channel) {
            fields.topic.value = channel === 'support' ? 'Booking Support' : 'Contact Us';
        }
        const channel = params.get('channel');
        if (['support', 'email'].includes(channel)) selectInbox(channel);
        // On the contact page keep partially completed fields intact.
        for (const link of document.querySelectorAll('a[href^="/contact/?channel="]')) {
            link.addEventListener('click', (event) => {
                if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                selectInbox(new URL(link.href).searchParams.get('channel'));
                fields.topic.dispatchEvent(new Event('input', { bubbles: true }));
                form.scrollIntoView({ block: 'start' });
                fields.namedItem('email').focus({ preventScroll: true });
            });
        }
    }
    function enquiryEmail(topic) {
        return topic === 'Booking Support' ? options.dataset.supportEmail : options.dataset.email;
    }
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
    let toastTimer;

    function dismissToast() {
        clearTimeout(toastTimer);
        toast.removeAttribute('data-visible');
    }

    function announceResult(title, message) {
        status.textContent = title + (title.endsWith('!') ? ' ' : '. ') + message;
        toast.querySelector('strong').textContent = title;
        toast.querySelector('p').textContent = message;
        toast.setAttribute('data-visible', '');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(dismissToast, 4200);
    }
    window.addEventListener('pagehide', dismissToast);

    function showValidation(skipEmail = false) {
        invalidField = null;
        for (const field of fields) {
            if (!field.willValidate || (skipEmail && field.name === 'email')) continue;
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

    correction.addEventListener('click', () => invalidField?.focus());
    form.addEventListener('input', (event) => {
        if (event.target === draft) return;
        if (pending) {
            editedDuringSend = true;
            return;
        }
        dismissToast();
        if (invalidField && showValidation(emailButton && !fields.namedItem('email').required)) return;
        for (const submit of form.querySelectorAll('button[type=submit]')) {
            submit.removeAttribute('data-sent');
            submit.disabled = false;
        }
        if (emailFallback) emailFallback.hidden = true;
        status.textContent = '';
        draft.value = '';
        draft.hidden = true;
    });
    emailFallback?.addEventListener('click', () => {
        if (!pending && !showValidation()) prepareDraft(Object.fromEntries(new FormData(form)));
    });
    function showDraft(body) {
        draft.value = body;
        draft.hidden = false;
        announceResult('Draft ready', 'Copy the draft below and send it from your preferred app.');
    }
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const submit = event.submitter || button;
        if (pending || submit.disabled) return;
        const viaWhatsApp = whatsapp && submit !== emailButton;
        if (emailButton) {
            const email = fields.namedItem('email');
            email.required = !viaWhatsApp;
            email.removeAttribute('aria-invalid');
        }
        if (showValidation(viaWhatsApp)) return;
        const data = Object.fromEntries(new FormData(form));
        if (viaWhatsApp) delete data.email;
        else if (emailButton && 'country' in data) data.reply = 'Email';
        if (data.company_website || data.consent !== '1') return;
        if ((direct || whatsapp) && !navigator.onLine) {
            status.textContent = 'You’re offline. Your details are still here. Reconnect and try again.';
            return;
        }
        if (requiresTurnstile && !data['cf-turnstile-response']) {
            status.textContent = 'Please complete the security check before sending.';
            return;
        }
        dismissToast();
        if (viaWhatsApp) {
            const url = new URL(whatsapp);
            url.search = '?text=' + encodeURIComponent(whatsappMessage(data));
            status.textContent = 'Review your enquiry in WhatsApp and tap Send.';
            const handoff = typeof whatsappHandoff === 'function' ? whatsappHandoff(url) : url;
            if (handoff.target === '_blank') window.open(handoff.href, '_blank', 'noopener,noreferrer');
            else location.assign(handoff.href);
            return;
        }
        if (emailFallback) emailFallback.hidden = true;
        pending = true;
        editedDuringSend = false;
        status.textContent = direct ? 'Sending your enquiry…' : '';
        const reveal = setTimeout(() => {
            if (!direct) status.textContent = 'Preparing your enquiry…';
            spinner.hidden = false;
        }, 160);
        try {
            if (direct) await submitEnquiry(data, submit);
            else await prepareDraft(data);
        } finally {
            clearTimeout(reveal);
            spinner.hidden = true;
            pending = false;
        }
    });
    // Check the native constraints without moving focus away from the submit button.
    form.noValidate = true;
    button.disabled = false;

    if (emailButton) emailButton.disabled = false;

    function whatsappMessage(data) {
        const titles = {
            'Contact Us': 'General enquiry',
            'Booking Support': 'Booking Support',
            'Airport Quote': 'Umrah quote request',
            Umrah: 'Umrah quote request',
        };
        const heading = titles[data.topic] || data.topic + ' enquiry';
        const lines = ['*' + heading + '*', '', 'Hello Axxis Travels,'];
        if (data.airport || data.destination) lines.push('Please send me a quote based on the details below.');
        const row = (label, value) => {
            if (value?.trim()) lines.push('*' + label + ':* ' + value.trim());
        };
        const section = (label, values) => {
            if (!values.some(([, value]) => value?.trim())) return;
            lines.push('', '*' + label + '*');
            for (const [key, value] of values) row(key, value);
        };
        section('Travel details', [
            ['Package', data.itinerary], ['Reference', data.package], ['Category', data.category],
            ['Departure country', data.country], ['Departure airport', data.airport],
            ['Destination airport', data.destination], ['Travel month', data.month],
            ['Travel date', data.date && new Date(data.date + 'T00:00:00Z').toLocaleDateString('en-GB', {
                day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC',
            })],
            ['Preferred dates', data.dates], ['Duration', data.days && data.days + ' days'],
            ['Travellers', data.persons], ['Adults', data.adults], ['Children', data.children], ['Infants', data.infants],
            ['Nights in Makkah', data.makkah], ['Nights in Madinah', data.madinah],
            ['Hotel', data.hotel], ['Room', data.room], ['Visa assistance', data.visa], ['Transport', data.transport],
            ['Services', data.services], [data.country ? 'Budget per person' : 'Budget', data.budget && '£' + data.budget],
        ]);
        section('Contact details', [['Name', data.name], ['Phone', data.phone]]);
        if (data.message?.trim()) lines.push('', '*Message*', data.message.trim());
        lines.push('', 'Thank you.');
        return lines.join('\n');
    }

    function enquiryDetails(data) {
        return Object.entries(data)
            .filter(
                ([key, value]) =>
                    value && !['company_website', 'consent', 'cf-turnstile-response'].includes(key)
            )
            .map(([key, value]) => (key === 'destination' ? 'Destination airport' : key[0].toUpperCase() + key.slice(1)) + ': ' + value)
            .join('\n');
    }

    async function prepareDraft(data) {
        const mail = enquiryEmail(data.topic);
        const subject = 'Axxis Travels enquiry – ' + data.topic;
        const body = enquiryDetails(data);
        if (mail) {
            const href =
                'mailto:' +
                mail +
                '?subject=' +
                encodeURIComponent(subject) +
                '&body=' +
                encodeURIComponent(body);
            if (href.length < 1900) {
                status.textContent = 'Review your draft in your email app and press Send there.';
                location.href = href;
                return;
            }
        }
        try {
            await navigator.clipboard.writeText(body);
            announceResult(
                'Draft copied',
                mail ? 'Paste it into an email to ' + mail + '.' : 'Paste it into your preferred app to send it.'
            );
        } catch {
            showDraft(body);
            if (mail) status.textContent += ' Email it to ' + mail + '.';
        }
    }

    async function submitEnquiry(data, button) {
        button.disabled = true;
        button.setAttribute('data-sending', '');
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 20000);
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data),
                credentials: 'omit',
                redirect: 'error',
                signal: controller.signal,
            });
            if (response.status === 429) {
                status.textContent = 'Too many recent enquiries. Please try again in ten minutes or use another contact method.';
                if (emailFallback) emailFallback.hidden = !enquiryEmail(data.topic);
                return;
            }
            if (response.status !== 202 || (await response.json()).accepted !== true) throw new Error();
            if (editedDuringSend) {
                button.disabled = false;
                announceResult('Enquiry submitted', 'Your later edits were not included. Review them before sending again.');
                return;
            }
            announceResult('Thank you!', 'Your enquiry has been submitted successfully.');
            button.setAttribute('data-sent', '');
        } catch {
            button.disabled = false;
            status.textContent =
                'We could not confirm delivery. Please check your details or use another contact method.';
            if (emailFallback) emailFallback.hidden = !enquiryEmail(data.topic);
        } finally {
            clearTimeout(timeout);
            if (!button.hasAttribute('data-sent')) button.disabled = false;
            button.removeAttribute('data-sending');
            window.turnstile?.reset?.(form.querySelector('.cf-turnstile'));
        }
    }
})();
