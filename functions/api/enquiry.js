// Optional Cloudflare Pages Function. Never put delivery credentials in the static output.
const contact = {
    topic: 32,
    name: 150,
    email: 254,
    phone: 40,
    message: 2000,
    consent: 1,
    itinerary: 180,
    company_website: 100,
    'cf-turnstile-response': 2048,
};
const shared = { airport: 100, destination: 120, adults: 2, children: 2, budget: 11, hotel: 16 };
const quote = {
    ...contact,
    ...shared,
    package: 71,
    category: 60,
    date: 10,
    infants: 2,
    makkah: 2,
    madinah: 2,
    room: 20,
    visa: 20,
    transport: 20,
};
const personal = { ...contact, ...shared, country: 80, dates: 120, services: 180, reply: 12 };
const airportQuote = { ...contact, airport: 100, month: 9, days: 2, persons: 2 };
const months = new Set([
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December',
]);
const topics = new Map([
    ['Contact Us', contact],
    ['Booking Support', contact],
    ['Umrah', quote],
    ['Airport Quote', airportQuote],
    ['B2B Travel Agents', quote],
    ['International Tours', personal],
    ['Visa Assistance', personal],
    ['Hotels', personal],
]);
const reply = (status) =>
    Response.json(
        { accepted: status === 202 },
        {
            status,
            headers: { 'Cache-Control': 'no-store', 'X-Content-Type-Options': 'nosniff', Allow: 'POST' },
        }
    );
const email = /^[^\s<>@,;]+@[^\s<>@,;]+\.[^\s<>@,;]+$/;
function valid(data) {
    const schema = topics.get(data?.topic);
    if (!schema || data.company_website || data.consent !== '1' || !data['cf-turnstile-response'])
        return false;
    for (const [key, value] of Object.entries(data)) {
        if (
            !Object.hasOwn(schema, key) ||
            typeof value !== 'string' ||
            value.length > schema[key] ||
            /[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/.test(value) ||
            (key !== 'message' && /[\r\n]/.test(value))
        )
            return false;
    }
    if (!data.name?.trim() || !data.email || !email.test(data.email)) return false;
    if (data.phone && !/^[+0-9 ().-]{6,40}$/.test(data.phone)) return false;
    if (schema === contact) return !!data.message?.trim();
    if (schema === airportQuote) {
        return !!data.phone && !!data.airport?.trim() && months.has(data.month) &&
            ['7', '10', '14'].includes(data.days) && /^(?:[1-9]|1[0-9]|20)$/.test(data.persons);
    }
    if (!data.phone || !data.destination?.trim() || !/^[1-9]\d?$/.test(data.adults)) return false;
    for (const field of ['children', 'infants', 'makkah', 'madinah']) {
        if (data[field] && !/^\d{1,2}$/.test(data[field])) return false;
    }
    if (data.budget && !/^\d{1,8}(\.\d{1,2})?$/.test(data.budget)) return false;
    if (data.hotel && !['3-Star', '4-Star', '5-Star'].includes(data.hotel)) return false;
    if (schema === personal)
        return !!data.country?.trim() && ['Email', 'Phone', 'WhatsApp'].includes(data.reply);
    if (
        data.date &&
        (!/^\d{4}-\d{2}-\d{2}$/.test(data.date) ||
            !Number.isFinite(Date.parse(data.date)) ||
            new Date(data.date).toISOString().slice(0, 10) !== data.date)
    )
        return false;
    return (
        !!data.airport?.trim() &&
        ['Jeddah', 'Madina', 'Riyadh', 'Dammam'].includes(data.destination) &&
        ['Double', 'Triple', 'Quad', 'Single'].includes(data.room) &&
        ['visa', 'transport'].every((k) => ['Required', 'Not required'].includes(data[k]))
    );
}

export async function onRequest({ request, env }) {
    if (request.method !== 'POST') return reply(405);
    const url = new URL(request.url);
    const allowed = (env.ALLOWED_HOSTS || '').split(',').map((x) => x.trim().toLowerCase());
    if (
        url.protocol !== 'https:' ||
        !allowed.includes(url.host) ||
        request.headers.get('Origin') !== url.origin ||
        (request.headers.get('Sec-Fetch-Site') || 'same-origin') !== 'same-origin'
    )
        return reply(403);
    if (!env.RESEND_API_KEY || !env.TURNSTILE_SECRET || !env.MAIL_FROM || !env.MAIL_TO) return reply(503);
    if (request.headers.get('Content-Type')?.split(';')[0] !== 'application/json') return reply(415);
    const limit = 16384;
    if (Number(request.headers.get('Content-Length')) > limit) return reply(413);
    let data;
    try {
        const reader = request.body.getReader();
        const decoder = new TextDecoder('utf-8', { fatal: true });
        let body = '',
            bytes = 0;
        while (true) {
            const { value, done } = await reader.read();
            if (done) break;
            bytes += value.byteLength;
            if (bytes > limit) {
                await reader.cancel();
                return reply(413);
            }
            body += decoder.decode(value, { stream: true });
        }
        data = JSON.parse(body + decoder.decode());
        if (!valid(data)) return reply(422);
    } catch {
        return reply(400);
    }

    const recipient = data.topic === 'Booking Support' ? env.MAIL_TO_SUPPORT : env.MAIL_TO;
    if (!recipient) return reply(503);
    try {
        const check = await fetch('https://challenges.cloudflare.com/turnstile/v0/siteverify', {
            method: 'POST',
            body: new URLSearchParams({
                secret: env.TURNSTILE_SECRET,
                response: data['cf-turnstile-response'],
            }),
            redirect: 'manual',
            signal: AbortSignal.timeout(6000),
        });
        if (!check.ok) return reply(503);
        const token = await check.json();
        if (!token.success || token.hostname !== url.hostname || token.action !== 'enquiry')
            return reply(403);
        const text = Object.entries(data)
            .filter(
                ([key, value]) =>
                    value && !['company_website', 'cf-turnstile-response', 'consent'].includes(key)
            )
            .map(([key, value]) => (key === 'destination' ? 'Destination airport' : key[0].toUpperCase() + key.slice(1)) + ': ' + value)
            .join('\n');
        const result = await fetch('https://api.resend.com/emails', {
            method: 'POST',
            redirect: 'manual',
            signal: AbortSignal.timeout(9000),
            headers: { Authorization: 'Bearer ' + env.RESEND_API_KEY, 'Content-Type': 'application/json' },
            body: JSON.stringify({
                from: env.MAIL_FROM,
                to: [recipient],
                reply_to: data.email,
                subject: 'Axxis Travels enquiry – ' + data.topic,
                text,
            }),
        });
        return result.ok && (await result.json()).id ? reply(202) : reply(502);
    } catch {
        return reply(503);
    }
}
