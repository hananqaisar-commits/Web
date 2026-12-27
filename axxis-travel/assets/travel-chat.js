const launch = document.querySelector('.travel-launch');
const panel = document.querySelector('#travel-chat');
const welcome = panel.querySelector('.travel-welcome');
const log = panel.querySelector('.travel-log');
const scrollArea = panel.querySelector('.travel-scroll');
const input = panel.querySelector('.travel-entry input');
const send = panel.querySelector('.travel-send');
const clear = panel.querySelector('.travel-clear');
const waiting = panel.querySelector('.travel-wait');
const loopback = location.origin === 'http://127.0.0.1:8788';
const previewStatus = document.createTextNode('AI search via OpenRouter. ');
if (loopback) {
    panel.querySelector('#voice-privacy span')?.remove();
    panel.querySelector('#voice-privacy').prepend(previewStatus);
}
let catalogue;
let request;
let preferences = {};
let widget;
let token = '';
let retryAfter = 0;

const mic = panel.querySelector('.travel-mic');
const voiceLanguage = panel.querySelector('.travel-language');
const voiceStatus = panel.querySelector('.travel-voice-status');
let recognition;
let dictation;
let language = 'en';

// Reveal whole graphemes so combining marks and emoji never appear broken.
function reduceMotion() {
    return window.siteMotion?.matches || matchMedia('(prefers-reduced-motion: reduce)').matches || !panel.open;
}

function writeText(text, update, signal) {
    if (reduceMotion()) {
        update(text);
        return Promise.resolve();
    }
    const letters = Intl.Segmenter ? Array.from(new Intl.Segmenter().segment(text), part => part.segment) : Array.from(text);
    const duration = Math.min(1450, letters.length * 24);
    return new Promise(resolve => {
        const start = performance.now();
        let frame;
        function finish() {
            cancelAnimationFrame(frame);
            signal.removeEventListener('abort', finish);
            resolve();
        }
        function type(now) {
            const progress = !panel.open || window.siteMotion?.matches ? 1 : Math.max(0, Math.min(1, (now - start) / duration));
            update(letters.slice(0, Math.ceil(letters.length * progress)).join(''));
            if (progress === 1) finish();
            else frame = requestAnimationFrame(type);
        }
        signal.addEventListener('abort', finish, { once: true });
        frame = requestAnimationFrame(type);
    });
}

function voiceNote(message) {
    voiceStatus.textContent = message;
    voiceStatus.hidden = !message;
}

function endVoice() {
    const previous = recognition;
    recognition = null;
    previous?.abort();
    dictation?.abort();
    dictation = null;
    mic.setAttribute('aria-pressed', 'false');
    mic.setAttribute('aria-label', 'Start voice input');
    input.readOnly = voiceLanguage.disabled = welcome.inert = false;
    send.disabled = mic.disabled = Boolean(request);
    waiting.hidden = !request;
    voiceNote('');
}

mic.addEventListener('click', () => {
    if (recognition) {
        voiceNote('Finishing…');
        recognition.stop();
        return;
    }
    const Speech = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!Speech || !window.isSecureContext) {
        voiceNote('Voice input is unavailable here. Please type your question.');
        input.focus({ preventScroll: true });
        return;
    }
    try {
        const session = recognition = new Speech();
        session.lang = voiceLanguage.value;
        session.continuous = false;
        session.interimResults = false;
        let transcript = '';
        session.onresult = event => {
            transcript = Array.from(event.results).filter(part => part.isFinal).map(part => part[0].transcript.trim()).join(' ');
        };
        session.onerror = event => {
            if (recognition !== session) return;
            endVoice();
            voiceNote(event.error === 'not-allowed' ? 'Microphone access is off. You can still type.' :
                'I couldn’t hear that. Please try again or type your question.');
        };
        session.onend = async () => {
            if (recognition !== session) return;
            recognition = null;
            endVoice();
            if (!transcript) return voiceNote('No speech detected. Please try again or type.');
            const prefix = input.value.trim() ? input.value.trim() + ' ' : '';
            if ((prefix + transcript).length > input.maxLength) return voiceNote('That was too long. Try a shorter question.');
            const controller = dictation = new AbortController();
            input.readOnly = send.disabled = mic.disabled = welcome.inert = true;
            waiting.hidden = false;
            scrollArea.scrollTop = scrollArea.scrollHeight;
            voiceNote('Writing your question…');
            await writeText(transcript, text => {
                input.value = prefix + text;
                input.scrollLeft = input.scrollWidth;
            }, controller.signal);
            if (controller.signal.aborted) return;
            endVoice();
            voiceNote('Check your question, then press Send.');
        };
        input.readOnly = send.disabled = voiceLanguage.disabled = welcome.inert = true;
        mic.setAttribute('aria-pressed', 'true');
        mic.setAttribute('aria-label', 'Stop voice input');
        voiceNote('Listening… Tap the mic to finish.');
        session.start();
    } catch {
        endVoice();
        voiceNote('Voice input couldn’t start. Please type your question.');
    }
});
input.addEventListener('input', () => voiceNote(''));

function loadGuide() {
    if (!catalogue) {
        catalogue = Promise.all([
            import(panel.dataset.search),
            fetch(panel.dataset.guide, { signal: AbortSignal.timeout(10000) }).then(response => {
                if (!response.ok) throw new Error();
                return response.json();
            }),
        ]).catch(error => {
            catalogue = null;
            throw error;
        });
    }
    return catalogue;
}

// Render a separate challenge so resetting chat never invalidates an enquiry form.
function enableSearch() {
    if (!panel.dataset.sitekey || widget !== undefined) return;
    function mount() {
        if (!window.turnstile || widget !== undefined || !panel.open) return;
        widget = window.turnstile.render(panel.querySelector('.travel-check'), {
            sitekey: panel.dataset.sitekey,
            action: 'travel_chat', size: 'flexible', appearance: 'interaction-only',
            callback: value => { token = value; },
            'expired-callback': () => { token = ''; },
            'error-callback': () => { token = ''; return true; },
        });
    }
    if (window.turnstile) return mount();
    let script = document.querySelector('script[src^="https://challenges.cloudflare.com/turnstile/"]');
    if (!script) {
        script = document.createElement('script');
        script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
        document.head.append(script);
    }
    script.addEventListener('load', mount, { once: true });
}

async function classify(question, signal) {
    if (Date.now() < retryAfter) return null;
    const proof = token;
    token = '';
    try {
        const result = await fetch('/api/chat', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ question, token: proof }), credentials: 'omit',
            redirect: 'error', signal: AbortSignal.any([signal, AbortSignal.timeout(26000)]),
        });
        if (result.ok) return await result.json();
        if (result.status === 429) retryAfter = Date.now() + 60000;
    } catch {
        // Offline, timeout and exhausted free quota all use the published local guide.
    } finally {
        if (widget !== undefined) window.turnstile?.reset(widget);
    }
    return null;
}

function element(tag, text, className) {
    const node = document.createElement(tag);
    if (text) node.textContent = text;
    if (className) node.className = className;
    return node;
}

function localLink(label, path) {
    const link = element('a', label);
    const target = new URL(path, location.origin);
    if (target.origin !== location.origin) throw new Error();
    if (location.pathname === '/' && new URLSearchParams(location.search).has('view')) {
        target.searchParams.set('view', target.pathname.slice(1));
        target.pathname = '/';
    }
    link.href = target.href;
    return link;
}

function renderOffer(offer) {
    const link = localLink('', offer.url);
    link.className = 'travel-result';
    const photo = element('img');
    photo.src = offer.image;
    photo.alt = '';
    photo.loading = 'lazy';
    const body = element('span');
    const stays = [offer.makkah + ' in Makkah', offer.madinah + ' in Madinah'];
    if (offer.stopover) stays.push(offer.stopover.nights + ' in ' + offer.stopover.destination);
    body.append(element('strong', offer.title), element('small', 'Nights · ' + stays.join(' · ')));
    if (offer.dates.length) body.append(element('small', offer.dates.join(' · ')));
    body.append(element('b', 'From ' + offer.priceLabel));
    link.append(photo, body, panel.querySelector('.travel-suggestions .icon-arrow').cloneNode(true));
    return link;
}

async function showReply({ text, cards, link, lang = 'en', moreLabel = 'Show more' }) {
    const controller = request;
    waiting.hidden = true;
    // Only the completed message enters the live region.
    if (!reduceMotion()) {
        const typing = element('p', '', 'travel-writing');
        typing.dir = 'auto';
        typing.lang = lang;
        typing.setAttribute('aria-hidden', 'true');
        log.after(typing);
        scrollArea.scrollTop = scrollArea.scrollHeight;
        const follow = new ResizeObserver(() => {
            if (scrollArea.scrollHeight - scrollArea.clientHeight - scrollArea.scrollTop <= 45)
                scrollArea.scrollTop = scrollArea.scrollHeight;
        });
        follow.observe(typing);
        await writeText(text, part => { typing.textContent = part; }, controller.signal);
        follow.disconnect();
        typing.remove();
        if (controller.signal.aborted) return;
    }
    const reply = element('div', '', 'travel-reply');
    const message = element('p', text);
    message.dir = 'auto';
    message.lang = lang;
    reply.append(message);
    if (cards?.length) {
        const list = element('div');
        const more = element('button', moreLabel, 'travel-more');
        let offset = 0;
        function next() {
            const items = cards.slice(offset, offset + 3).map(renderOffer);
            list.append(...items);
            if (offset) items[0].focus();
            offset += items.length;
            more.hidden = offset >= cards.length;
        }
        next();
        more.addEventListener('click', next);
        reply.append(list, more);
    }
    reply.append(localLink(...link));
    log.append(reply);
    const question = reply.previousElementSibling;
    const start = question?.classList.contains('travel-question') ? question : reply;
    scrollArea.scrollTop = start.offsetTop - scrollArea.offsetTop - 16;
}

async function ask(question, shortcut) {
    question = question.trim();
    if (!question || request || recognition || dictation) return;
    voiceNote('');
    const controller = new AbortController();
    request = controller;
    input.value = '';
    send.disabled = mic.disabled = true;
    clear.hidden = false;
    welcome.hidden = true;
    waiting.hidden = false;
    scrollArea.scrollTop = scrollArea.scrollHeight;
    try {
        const [engine, guide] = await loadGuide();
        if (controller.signal.aborted) return;
        if (engine.privateQuestion(question)) {
            await showReply(engine.localise({
                text: 'Please leave contact, passport and payment details out of chat. Ask about your travel plans only.',
                link: ['Contact us', '/contact-us/#contact-message'],
            }, 'private', engine.detectLanguage(question)));
            return;
        }
        const bubble = element('p', question, 'travel-question');
        bubble.dir = 'auto';
        log.append(bubble);
        scrollArea.scrollTop = scrollArea.scrollHeight;
        const local = shortcut ? { topic: shortcut } : engine.interpret(question, guide);
        const useProvider = !shortcut && !local.handoff && local.topic !== 'hello' && (token || loopback);
        const remote = useProvider ? await classify(question, controller.signal) : null;
        if (controller.signal.aborted) return;
        if (loopback) {
            previewStatus.data = !useProvider ? 'Local answer. ' :
                remote ? 'OpenRouter connected. ' :
                Date.now() < retryAfter ? 'Rate limit reached. Using local search for a minute. ' :
                'OpenRouter unavailable. Using local search. ';
        }
        const { language: detected, translation, ...filtersFromApi } = remote || {};
        language = engine.detectLanguage(question, detected, language);
        const search = { ...filtersFromApi, ...local };
        if (remote && (local.topic === 'help' || ['help', 'contact'].includes(remote.topic)))
            search.topic = remote.topic;
        const specific = /\b(this|it|its|is mein|iska)\b/i.test(question);
        const current = panel.dataset.package && (shortcut === 'inclusions' || specific ||
            ['dates', 'inclusions', 'booking'].includes(search.topic) && Object.keys(search).length === 1);
        if (['packages', 'inclusions', 'dates'].includes(search.topic)) {
            if (shortcut || current || search.packageId || /\b(reset|new search|all packages|start over)\b/i.test(question)) preferences = {};
            const { topic, ...filters } = search;
            if (!filters.packageId && Object.keys(filters).length) delete preferences.packageId;
            preferences = { ...preferences, ...filters };
            if (filters.month || filters.relative || filters.weekday) {
                for (const key of ['day', 'month', 'year', 'weekday', 'relative']) {
                    if (!(key in filters)) delete preferences[key];
                }
            }
            Object.assign(search, preferences);
        }
        const result = engine.answer(guide, search, current ? panel.dataset.package : '');
        await showReply(engine.localise(result, search.topic, language, translation));
    } catch {
        if (!controller.signal.aborted) await showReply({
            text: 'The travel guide couldn’t load. Please check your connection and try again.',
            link: ['Send an enquiry', '/contact-us/#contact-message'],
        });
    } finally {
        if (request === controller) {
            request = null;
            waiting.hidden = true;
            send.disabled = mic.disabled = false;
        }
    }
}

function resetChat() {
    request?.abort();
    request = null;
    endVoice();
    language = 'en';
    previewStatus.data = 'AI search via OpenRouter. ';
    preferences = {};
    input.value = '';
    log.replaceChildren();
    waiting.hidden = clear.hidden = true;
    send.disabled = welcome.hidden = false;
    scrollArea.scrollTop = 0;
}

// Mobile browsers can keep the layout viewport tall while the keyboard covers the composer.
function fitKeyboard() {
    const viewport = window.visualViewport;
    if (!viewport || !panel.open) return;
    panel.style.maxHeight = Math.max(160, viewport.height - 8) + 'px';
    panel.style.bottom = viewport.height < innerHeight - 90 ?
        Math.max(0, innerHeight - viewport.height - viewport.offsetTop) + 'px' : '';
}
if (panel.showModal) launch.hidden = false;
launch.addEventListener('click', () => {
    panel.showModal();
    fitKeyboard();
    window.visualViewport?.addEventListener('resize', fitKeyboard);
    window.visualViewport?.addEventListener('scroll', fitKeyboard);
    loadGuide().catch(() => {});
    enableSearch();
});
panel.addEventListener('close', () => {
    endVoice();
    window.visualViewport?.removeEventListener('resize', fitKeyboard);
    window.visualViewport?.removeEventListener('scroll', fitKeyboard);
    launch.focus({ preventScroll: true });
});
panel.addEventListener('click', event => {
    // A link to an anchor on the current page must also dismiss the modal.
    if (event.target.closest('a[href]')) {
        panel.close();
        return;
    }
    if (event.target !== panel) return;
    const rect = panel.getBoundingClientRect();
    if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) panel.close();
});
panel.querySelector('.travel-close').addEventListener('click', () => panel.close());
clear.addEventListener('click', () => {
    resetChat();
    panel.querySelector('.travel-close').focus();
});
send.addEventListener('click', () => ask(input.value));
input.addEventListener('keydown', event => {
    if (event.key === 'Enter' && !event.isComposing) ask(input.value);
});
for (const button of welcome.querySelectorAll('[data-topic]')) {
    button.addEventListener('click', () => ask(button.textContent, button.dataset.topic));
}
window.addEventListener('pagehide', resetChat);
