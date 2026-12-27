// Exercise the generated markup without touching the working preview or contacting a provider.
const { chromium } = require('playwright');
const { execFileSync } = require('node:child_process');
const { mkdtempSync, readFileSync, cpSync, rmSync, existsSync } = require('node:fs');
const { tmpdir } = require('node:os');
const { join } = require('node:path');
const assert = require('node:assert/strict');
const tmp = mkdtempSync(join(tmpdir(), 'axxis-static-'));
const origin = 'https://preview.example.invalid';
const settings = { PUBLIC_EMAIL: 'inbox@example.invalid', PUBLIC_WHATSAPP: '447700900123' };
function build(env) {
    execFileSync('php', ['build.php'], { cwd: tmp, env: { PATH: process.env.PATH, ...settings, ...env } });
}
(async () => {
    let browser;
    try {
        for (const name of [
            'build.php',
            'content',
            'deploy/headers',
            'axxis-travel/assets',
            'axxis-travel/views',
            'axxis-travel/app',
        ]) {
            cpSync(name, join(tmp, name), { recursive: true });
        }
        build({ SHOW_SAMPLES: '0' });
        assert(!existsSync(join(tmp, 'dist/package/sample-airport-1')));
        assert(!existsSync(join(tmp, 'dist/assets/images/package-covers')));
        const emptyHome = readFileSync(join(tmp, 'dist/index.html'), 'utf8');
        assert.match(emptyHome, /Tailor-made itinerary/);
        assert.doesNotMatch(emptyHome, /sample-airport-1/);
        build({});
        browser = await chromium.launch({ executablePath: process.env.CHROMIUM_BIN || undefined });
        const page = await browser.newPage({ viewport: { width: 390, height: 844 }, hasTouch: true });
        await page.addInitScript(() => localStorage.setItem('axxis-cookie-notice-v1', Date.now()));
        page.setDefaultTimeout(5000);
        let sent = 0;
        await page.route('**/*', async (route) => {
            const url = new URL(route.request().url());
            if (url.host === 'challenges.cloudflare.com')
                return route.fulfill({
                    contentType: 'application/javascript',
                    body: `const proof=document.createElement('input');proof.name='cf-turnstile-response';proof.type='hidden';proof.value='fixture';document.querySelector('.cf-turnstile').append(proof);`,
                });
            if (url.origin !== origin) return route.abort();
            if (url.pathname === '/api/enquiry') {
                const payload = route.request().postDataJSON();
                assert.equal(payload.email, 'qa@example.invalid');
                assert.equal(payload.topic, 'Contact Us');
                sent++;
                return route.fulfill({ status: sent === 1 ? 502 : 202, json: { accepted: sent > 1 } });
            }
            const file = join(tmp, 'dist', url.pathname, url.pathname.endsWith('/') ? 'index.html' : '');
            if (!existsSync(file)) return route.fulfill({ status: 404, body: 'Missing' });
            return route.fulfill({ path: file });
        });
        await page.goto(origin + '/umrah-packages/');
        const chat = new URL(await page.locator('a.package-whatsapp').first().getAttribute('href'));
        assert.equal(chat.origin, 'https://wa.me');
        assert.equal(chat.pathname, '/' + settings.PUBLIC_WHATSAPP);
        assert.match(chat.searchParams.get('text'), /sample-airport-1.*7 nights/);
        await page.goto(origin + '/get-a-quote/hotels/');
        assert.match(
            new URL(await page.locator('.delivery-options a').getAttribute('href')).searchParams.get('text'),
            /Hotels/
        );
        assert.equal(await page.locator('.enquiry-send__label').textContent(), 'Open email app');
        assert.equal(
            await page.locator('footer a[href^="mailto:"]').getAttribute('href'),
            'mailto:' + settings.PUBLIC_EMAIL
        );
        build({ PUBLIC_TURNSTILE_SITE_KEY: 'fixture' });
        await page.goto(origin + '/contact-us/');
        await page.fill('[name=name]', 'QA');
        await page.fill('[name=email]', 'qa@example.invalid');
        await page.fill('[name=message]', 'Test message');
        await page.check('[name=consent]');
        await page.locator('.contact-send').tap();
        await page.getByText(/could not confirm delivery/).waitFor();
        assert.equal(await page.locator('[data-sent]').count(), 0);
        await page.locator('.contact-send').tap();
        await page.locator('.contact-send[data-sent]').waitFor();
        assert.equal(sent, 2);
        console.log(
            'Static sample suppression, WhatsApp, email link, mocked delivery failure and retry passed.'
        );
    } finally {
        await browser?.close();
        rmSync(tmp, { recursive: true, force: true });
    }
})().catch((e) => {
    console.error(e);
    process.exitCode = 1;
});
