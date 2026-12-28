import assert from 'node:assert/strict';
import { onRequest } from '../functions/api/enquiry.js';
const origin = 'https://preview.example.invalid';
const env = {
    ALLOWED_HOSTS: 'preview.example.invalid',
    TURNSTILE_SECRET: 'fixture',
    RESEND_API_KEY: 'fixture',
    MAIL_FROM: 'test@example.invalid',
    MAIL_TO: 'inbox@example.invalid',
    MAIL_TO_SUPPORT: 'support@example.invalid',
};
const input = {
    topic: 'Contact Us',
    name: 'Test',
    email: 'sender@example.invalid',
    message: 'Question',
    consent: '1',
    'cf-turnstile-response': 'test',
};
const token = { success: true, action: 'enquiry', hostname: new URL(origin).hostname };
let checked = token,
    sent = [],
    accepted = true;
globalThis.fetch = async (url, init) => {
    assert.equal(init.redirect, 'manual', 'Do not forward credentials across redirects');
    if (url === 'https://challenges.cloudflare.com/turnstile/v0/siteverify') return Response.json(checked);
    assert.equal(url, 'https://api.resend.com/emails');
    sent.push(JSON.parse(init.body));
    return accepted ? Response.json({ id: 'fixture' }) : Response.json({}, { status: 500 });
};
async function submit(body, expected, source = origin, settings = env) {
    const response = await onRequest({
        env: settings,
        request: new Request(origin + '/api/enquiry', {
            method: 'POST',
            headers: { Origin: source, 'Content-Type': 'application/json' },
            body: JSON.stringify(body),
        }),
    });
    assert.equal(response.status, expected);
    assert.deepEqual(await response.json(), { accepted: expected === 202 });
}
await submit(input, 403, 'https://other.example.invalid');
await submit(input, 503, origin, { ...env, RESEND_API_KEY: '' });
await submit({ ...input, to: 'other@example.invalid' }, 422);
await submit({ ...input, message: 'x'.repeat(18000) }, 413);
await submit({ ...input, consent: '0' }, 422);
await submit({ ...input, company_website: 'x' }, 422);
await submit({ ...input, email: 'a@example.invalid\ncc:other@example.invalid' }, 422);
checked = { ...token, hostname: 'other.example.invalid' };
await submit(input, 403);
assert.equal(sent.length, 0);
checked = token;
await submit(input, 202);
const travel = { ...input, adults: '2', phone: '000000000', destination: 'Dammam' };
for (const topic of ['Visa Assistance', 'Hotels', 'International Tours'])
    await submit({ ...travel, topic, country: 'UK', reply: 'Email' }, 202);
for (const topic of ['Umrah', 'B2B Travel Agents'])
    await submit(
        { ...travel, topic, airport: 'Manchester', room: 'Double', visa: 'Required', transport: 'Required' },
        202
    );
const { message, ...contactWithoutMessage } = input;
const airport = { ...contactWithoutMessage, topic: 'Airport Quote', airport: 'Manchester',
    month: 'October', days: '7', persons: '3', phone: '+44 7700 900000' };
await submit(airport, 202);
for (const fields of [{ month: 'Smarch' }, { days: '8' }, { persons: '21' }, { airport: '' }, { phone: '' }])
    await submit({ ...airport, ...fields }, 422);
assert.equal(sent.length, 7);
assert.match(sent.at(-1).text, /Manchester/);
assert.match(sent.at(-1).text, /October/);
for (const mail of sent) {
    assert.deepEqual(mail.to, [env.MAIL_TO]);
    assert.equal(mail.reply_to, input.email);
    assert(!mail.text.includes('turnstile'));
}
await submit({ ...input, topic: 'Booking Support' }, 202);
assert.deepEqual(sent.at(-1).to, [env.MAIL_TO_SUPPORT]);
await submit({ ...input, topic: 'Booking Support' }, 503, origin, { ...env, MAIL_TO_SUPPORT: '' });
accepted = false;
await submit(input, 502);
console.log('Eight mail topics, rejection paths and delivery failure passed with local mocks. No mail sent.');
