import assert from 'node:assert/strict';
import { onRequest } from '../functions/api/chat.js';
import { answer, interpret, privateQuestion, detectLanguage, localise } from '../axxis-travel/assets/travel-guide.js';

const guide = {
    airports: ['London', 'Manchester'], stopovers: ['Dubai'], services: {},
    months: Array.from({ length: 12 }, (_, i) => new Intl.DateTimeFormat('en', { month: 'long', timeZone: 'UTC' }).format(Date.UTC(2027, i))),
    offers: [
        { id: 'test', airport: 'Manchester', nights: 7, hotel_stars: 4, price: 800,
            included: ['Transport included'], departures: ['2027-01-01', '2027-02-05', '2027-02-06'] },
        { id: 'monthly', price: 600, month: 'February', included: [] },
    ],
};
const ask = question => answer(guide, interpret(question, guide), '', '2027-02-04');
assert.equal(ask('Manchester se 7 din 4 star £850').cards[0].id, 'test');
assert.equal(ask('February packages').cards.length, 2);
assert.equal(ask('February 5 2027').cards.length, 1);
assert.equal(ask('tomorrow').cards[0].dates.length, 1);
assert.equal(ask('Friday departures').cards[0].dates.length, 1);
assert.equal(ask('2027-01-01').cards, undefined);
assert.equal(ask('2027-02-07').cards, undefined);
assert.equal(ask('Manchester under £700').cards, undefined);
assert.equal(ask('London 7 nights').cards, undefined);
assert(privateQuestion('My number is +44 7700 900000'));
assert(privateQuestion('qa@example.invalid'));
assert(!privateQuestion('2027-02-05'));

assert.equal(detectLanguage('7 nights from London'), 'en');
assert.equal(detectLanguage('Mujhe London se package chahiye'), 'ur-Latn');
assert.equal(detectLanguage('لندن سے عمرہ'), 'ur');
assert.equal(detectLanguage('عمرة من لندن'), 'ar');
assert.equal(interpret('لندن سے ۷ راتیں', guide).airport, 'London');
assert(privateQuestion('۰۱۲۳۴۵۶۷۸۹'));
assert.equal(ask('مانچسٹر سے ۷ راتیں').cards[0].id, 'test');
assert.equal(ask('I need medical advice for Umrah').link[1], '/contact-us/#contact-message');
assert.match(localise(ask('Monday'), 'dates', 'ur-Latn').text, /confirm nahi/);
assert.equal(ask('How can I speak to a human?').link[1], '/contact-us/#contact-message');

const origin = 'https://preview.example.invalid';
const env = { ALLOWED_HOSTS: 'preview.example.invalid', OPENROUTER_API_KEY: 'private-example', TURNSTILE_SECRET: 'private-proof' };
let proof = { success: true, hostname: env.ALLOWED_HOSTS, action: 'travel_chat' };
let calls = 0;
let unavailable = false;
let extra = {};
globalThis.fetch = async (url, init) => {
    assert.equal(init.redirect, 'manual', 'Do not forward credentials across redirects');
    if (url === 'https://challenges.cloudflare.com/turnstile/v0/siteverify') return Response.json(proof);
    assert.equal(url, 'https://openrouter.ai/api/v1/chat/completions');
    assert.equal(init.headers.Authorization, 'Bearer ' + env.OPENROUTER_API_KEY);
    const { models, provider } = JSON.parse(init.body);
    assert(models.includes('openrouter/free'));
    assert(models.every(model => model.endsWith(':free') || model === 'openrouter/free'));
    assert.equal(provider.data_collection, 'deny');
    assert(!init.body.includes('private-example'));
    assert(!init.body.includes('proof-token'));
    calls++;
    if (unavailable) return new Response('private-example', { status: 429 });
    const content = JSON.stringify({ topic: 'packages', nights: 7, link: 'https://invalid.example', price: 1, airport: '<svg>', ...extra });
    return Response.json({ choices: [{ message: { content } }] });
};

const valid = { question: 'Umrah for seven nights', token: 'proof-token' };
async function submit(body, status, source = origin, settings = env, expected = {}) {
    const request = new Request(origin + '/api/chat', {
        method: 'POST', headers: { 'Content-Type': 'application/json', Origin: source }, body: JSON.stringify(body),
    });
    const result = await onRequest({ request, env: settings });
    assert.equal(result.status, status);
    assert.equal(result.headers.get('Cache-Control'), 'no-store');
    assert.deepEqual(await result.json(), status === 200 ? { topic: 'packages', nights: 7, ...expected } : {});
}
await submit(valid, 403, 'https://elsewhere.invalid');
await submit(valid, 503, origin, { ...env, OPENROUTER_API_KEY: '' });
await submit({ ...valid, model: 'anything' }, 422);
await submit({ ...valid, question: 'x'.repeat(5000) }, 422);
await submit({ ...valid, question: 'qa@example.invalid' }, 422);
proof.action = 'enquiry';
await submit(valid, 403);
assert.equal(calls, 0);
proof.action = 'travel_chat';
await submit(valid, 200);
const translation = {
    intro: 'Consultez les offres ci-dessous.', view: 'Voir les offres', more: 'Voir plus',
    missing: 'Aucune offre trouvée.', undated: 'Aucun départ confirmé.', quote: 'Demander un devis', enquiry: 'Nous contacter',
};
extra = { language: 'fr', ...translation };
await submit(valid, 200, origin, env, { language: 'fr', translation });
extra = { ...extra, intro: 'Visit https://invalid.example' };
await submit(valid, 200, origin, env, { language: 'fr' });
unavailable = true;
await submit(valid, 429);
assert.equal(calls, 4);
for (let i = 0; i < 4; i++) await submit(valid, 429);
assert.equal(calls, 7);
console.log('Chat dates, privacy checks, restricted provider responses, challenge and quota fallback passed.');
