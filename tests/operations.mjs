import assert from 'node:assert/strict';
import { onRequest } from '../functions/api/_middleware.js';

const errors = [];
const original = console.error;
console.error = line => errors.push(JSON.parse(line));
try {
    for (const code of [500, 503]) {
        for (const accept of ['text/html', 'application/json']) {
            const request = new Request('https://example.invalid/api/enquiry?private=test', {
                headers: { Accept: accept, Authorization: 'secret' },
            });
            const result = await onRequest({
                request, env: { ASSETS: { fetch: url => new Response('Error page ' + url.pathname) } },
                next() {
                    if (code === 500) throw new Error('confidential');
                    return Response.json({ accepted: false }, { status: code });
                },
            });
            assert.equal(result.status, code);
            assert.equal(await result.text(), accept === 'text/html' ? 'Error page /' + code : '{"accepted":false}');
        }
    }
} finally {
    console.error = original;
}
assert.equal(errors.length, 4);
for (const event of errors) {
    assert.deepEqual(Object.keys(event).sort(), ['elapsedMs', 'route', 'status']);
    assert.equal(event.route, 'enquiry');
}
console.log('API error pages, JSON fallbacks and redacted logging passed.');
