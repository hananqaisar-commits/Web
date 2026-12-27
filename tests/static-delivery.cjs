// Exercise the generated markup without touching the working preview or contacting a provider.
const { chromium } = require('playwright');
const { execFileSync } = require('node:child_process');
const { mkdtempSync, readFileSync, writeFileSync, cpSync, rmSync, existsSync } = require('node:fs');
const { tmpdir } = require('node:os');
const { join } = require('node:path');
const assert = require('node:assert/strict');
const tmp = mkdtempSync(join(tmpdir(), 'axxis-static-'));
const origin = 'https://preview.example.invalid';
const settings = { PUBLIC_EMAIL: 'inbox@example.invalid', PUBLIC_WHATSAPP: '447700900123' };
function gate() {
    let release;
    const ready = new Promise((resolve) => { release = resolve; });
    return { ready, release };
}

function build(env) {
    execFileSync('php', ['build.php'], {
        cwd: tmp,
        env: { PATH: process.env.PATH, SHOW_SAMPLES: '1', ...settings, ...env },
    });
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
        cpSync('tests/fixtures/demo-packages.json', join(tmp, 'content/packages.json'));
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
        let delayedScript;
        let delayedResponse;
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
                if (delayedResponse) await delayedResponse.ready;
                return route.fulfill({ status: sent === 1 ? 502 : 202, json: { accepted: sent > 1 } });
            }
            if (delayedScript && url.pathname === '/assets/site.js') await delayedScript.ready;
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
        // Hold a real page resource to exercise the loader during refresh.
        for (const width of [390, 1366]) {
            await page.setViewportSize({ width, height: 844 });
            await page.emulateMedia({ reducedMotion: width === 390 ? 'reduce' : 'no-preference' });
            delayedScript = gate();
            await page.reload({ waitUntil: 'commit' });
            const loader = page.locator('.page-loading');
            try {
                await loader.waitFor({ state: 'visible' });
                assert.equal(await loader.locator('.dot-spinner__dot').count(), 8);
                const animation = await loader.locator('.dot-spinner__dot').first().evaluate(
                    (dot) => getComputedStyle(dot, '::before').animationName
                );
                assert.equal(animation, width === 390 ? 'none' : 'dot-spinner-pulse');
                assert(await page.getByRole('heading', { name: 'Your personalised enquiry' }).isVisible());
            } finally {
                delayedScript.release();
                delayedScript = null;
            }
            await page.waitForLoadState('load');
            await loader.waitFor({ state: 'hidden' });

            // A cached or otherwise fast refresh must still show feedback without blocking the page.
            await page.reload();
            assert.equal(await loader.isVisible(), true);
            assert.equal(await loader.evaluate((el) => getComputedStyle(el).pointerEvents), 'none');
            await loader.waitFor({ state: 'hidden' });
            assert.equal(await loader.isVisible(), false);
        }
        build({ PUBLIC_TURNSTILE_SITE_KEY: 'fixture' });
        await page.goto(origin + '/contact-us/');
        await page.fill('[name=name]', 'QA');
        await page.fill('[name=email]', 'qa@example.invalid');
        await page.fill('[name=message]', 'Test message');
        await page.check('[name=consent]');
        await page.context().setOffline(true);
        await page.locator('.contact-send').tap();
        await page.getByText(/You’re offline/).waitFor();
        assert.equal(await page.inputValue('[name=message]'), 'Test message');
        assert.equal(sent, 0);
        await page.context().setOffline(false);
        delayedResponse = gate();
        await page.locator('.contact-send').tap();
        const sending = page.locator('.enquiry-loader');
        try {
            await sending.waitFor({ state: 'visible' });
            assert.equal(await sending.locator('.dot-spinner__dot').count(), 8);
            await page.locator('form').evaluate(form => form.requestSubmit());
            assert.equal(sent, 1);
        } finally {
            delayedResponse.release();
            delayedResponse = null;
        }
        await page.getByText(/could not confirm delivery/).waitFor();
        assert.equal(await sending.isVisible(), false);
        assert.equal(await page.locator('[data-sent]').count(), 0);
        const toast = page.locator('.enquiry-toast');
        assert.equal(await toast.isVisible(), false);
        await page.locator('.contact-send').tap();
        await page.locator('.contact-send[data-sent]').waitFor();
        await toast.waitFor({ state: 'visible' });
        assert.match(await toast.innerText(), /Thank you!\s+Your enquiry has been submitted successfully\./);
        assert.equal(await toast.locator('.enquiry-toast__burst').evaluate(
            (el) => getComputedStyle(el).animationName
        ), 'enquiry-toast-burst');
        assert.equal(await toast.locator('strong').evaluate(
            (el) => getComputedStyle(el).animationName
        ), 'enquiry-toast-title');
        await page.emulateMedia({ reducedMotion: 'reduce' });
        assert.equal(await toast.locator('.enquiry-toast__burst').evaluate(
            (el) => getComputedStyle(el).animationName
        ), 'none');
        assert.equal(await sending.isVisible(), false);
        assert.equal(sent, 2);
        await toast.waitFor({ state: 'hidden', timeout: 6500 });
        assert.match(await page.locator('.enquiry-status').innerText(), /submitted successfully/);
        await page.fill('[name=message]', 'Revised message');
        delayedResponse = gate();
        await page.locator('.contact-send').tap();
        try {
            await sending.waitFor({ state: 'visible' });
            await page.fill('[name=message]', 'New details while sending');
        } finally {
            delayedResponse.release();
        }
        await page.locator('.enquiry-status').filter({hasText: /later edits/}).waitFor();
        assert.equal(await page.inputValue('[name=message]'), 'New details while sending');
        assert(await page.locator('.contact-send').isEnabled());
        assert.equal(sent, 3);
        console.log('Delivery tests passed including offline, duplicate taps, edits in flight and success feedback.');

        const catalogue = join(tmp, 'content/packages.json');
        const [demo] = JSON.parse(readFileSync(catalogue, 'utf8'));
        const offer = {
            ...demo,
            id: 'qa-itinerary',
            title: 'QA itinerary',
            details: 'Fixture for testing approved offer data.',
            sample: false,
            price: 901.55,
            price_basis: 'per_person',
            nights: 14,
            makkah: 7,
            madinah: 7,
            hotels: { makkah: { stars: 3 }, madinah: { stars: 4, name: 'QA hotel' } },
            inclusions: ['document_guide', 'return_flights'],
        };
        writeFileSync(catalogue, JSON.stringify([offer]));
        const siteConfig = join(tmp, 'content/site.json');
        const settingsFixture = JSON.parse(readFileSync(siteConfig, 'utf8'));
        writeFileSync(siteConfig, JSON.stringify({ ...settingsFixture, phone: '+44 7700 900123' }));
        build({ SHOW_SAMPLES: '0' });
        await page.goto(origin + '/umrah-packages/?destination=Madinah&adults=3&budget=1000');
        const expanded = page.locator('.results .package-disclosure');
        await expanded.locator('summary').tap();
        assert.deepEqual(await expanded.locator('li').allTextContents(), [
            '7 nights in Makkah · 7 nights in Madinah',
            'Makkah · 3-star hotel',
            'Madinah · 4-star hotel · QA hotel',
            'Document guidance',
            'Return flights included',
        ]);
        assert.match(await expanded.locator('.package-disclosure__price').innerText(), /£901\.55 per person/);
        assert.equal(await page.locator('.sample-badge').count(), 0);
        assert.equal(await expanded.getByRole('link', { name: 'Call' }).getAttribute('href'), 'tel:+447700900123');
        const offerChat = new URL(await expanded.getByRole('link', { name: 'Chat on WhatsApp' }).getAttribute('href'));
        assert.match(offerChat.searchParams.get('text'), /QA itinerary \(qa-itinerary, 14 nights, 3-star hotel\)/);
        await expanded.getByRole('link', { name: 'Get a quote' }).tap();
        await page.waitForURL('**/package/qa-itinerary/quote/**');
        assert.equal(await page.inputValue('[name=adults]'), '3');
        assert.equal(await page.inputValue('[name=budget]'), '1000');
        assert.equal(await page.inputValue('[name=destination]'), 'Madinah');
        assert.equal(sent, 3);
        console.log('Approved package details, inclusions, contact actions and quote preferences passed.');
    } finally {
        await browser?.close();
        rmSync(tmp, { recursive: true, force: true });
    }
})().catch((e) => {
    console.error(e);
    process.exitCode = 1;
});
