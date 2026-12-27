// Run against the local static build. No enquiries or third-party requests are sent.
const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const site = process.env.AXXIS_TEST_URL || 'http://127.0.0.1:18910';
const services = [
    ['international-tours', 'International Tours', 5],
    ['hotels', 'Hotels', 3],
    ['visa-assistance', 'Visa Assistance', 3],
];

async function checkLayout(page, expected) {
    await page.evaluate(() => document.fonts.ready);
    const layout = await page.evaluate(() => {
        const cards = [...document.querySelectorAll('.service-card')];
        const actions = [...document.querySelectorAll('.service-action')];
        return {
            count: cards.length,
            overflow: document.documentElement.scrollWidth > innerWidth + 1,
            clipped: cards.some(c => c.scrollWidth > c.clientWidth + 1 || c.scrollHeight > c.clientHeight + 1),
            actions: actions.map(a => [a.getAttribute('href'), a.getBoundingClientRect().height >= 44]),
            columns: new Set(cards.map(c => Math.round(c.getBoundingClientRect().left))).size,
        };
    });
    const [slug, service, count] = expected;
    const width = page.viewportSize().width;
    const label = service + ' at ' + width;
    assert.equal(layout.count, count, label);
    assert(!layout.overflow && !layout.clipped, label);
    const url = '/get-a-quote/' + slug + '/#personal-enquiry';
    assert.deepEqual(layout.actions, [[url, true], [url, true]], label);
    assert.equal(await page.locator('.service-action.raised-action > .raised-action__top').count(), 2, label);
    assert.equal(await page.locator('.booking-link.raised-action > .raised-action__top').count(), 1, label);
    if (width >= 940) assert.equal(layout.columns, 3, label);
    if (width < 600) assert.equal(layout.columns, 1, label);
    assert.equal(await page.locator('h1').innerText(), service, label);
}

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_BIN || undefined });
    const errors = [];
    try {
        const page = await browser.newPage({ hasTouch: true });
        page.setDefaultTimeout(6000);
        page.on('pageerror', error => errors.push(error.message));
        await page.addInitScript(() => localStorage.setItem('axxis-cookie-notice-v1', Date.now()));
        for (const width of [320, 390, 600, 768, 940, 1024, 1366, 1920, 2560]) {
            await page.setViewportSize({width, height: 850});
            for (const item of services) {
                const [slug, service] = item;
                await page.goto(site + '/' + slug + '/');
                await checkLayout(page, item);
                await page.evaluate(async () => {
                    await Promise.all([...document.querySelectorAll('.travel-service img')].map(img => {
                        img.loading = 'eager';
                        return img.decode();
                    }));
                });
                if (width === 390 || width === 1366) {
                    const action = page.locator('.service-action');
                    if (width === 390) await action.first().tap();
                    else await action.last().click();
                    await page.waitForURL('**/get-a-quote/' + slug + '/#personal-enquiry');
                    assert.equal(await page.inputValue('[name=services]'), service);
                    assert.equal(await page.inputValue('[name=topic]'), service);
                    assert(await page.locator('#personal-enquiry').isVisible());
                }
            }
            if (width === 390 || width === 1366) {
                await page.goto(site + '/about-us/');
                await page.getByRole('heading', { name: 'Travel with purpose.' }).waitFor();
                assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                const plan = page.getByRole('link', { name: 'Plan your journey', exact: true });
                const contact = page.getByRole('link', { name: 'Get in touch', exact: true });
                const registration = page.getByRole('link', { name: 'View Companies House record' });
                assert.equal(
                    await registration.getAttribute('href'),
                    'https://find-and-update.company-information.service.gov.uk/company/17582867'
                );
                assert.equal(await plan.getAttribute('href'), '/get-a-quote/#quote-form');
                assert.equal(await contact.getAttribute('href'), '/contact-us/#contact-message');
                if (width === 390) {
                    await contact.tap();
                    await page.waitForURL('**/contact-us/#contact-message');
                } else {
                    await plan.click();
                    await page.waitForURL('**/get-a-quote/#quote-form');
                }
            }
        }
        // The image CDN loses one export, then all images and scripts become unavailable.
        await page.setViewportSize({width: 1366, height: 800});
        await page.route('**/hotels-1080.webp*', route => route.abort());
        await page.goto(site + '/hotels/');
        await page.waitForFunction(() => {
            const img = document.querySelector('.service-hero img');
            return img.naturalWidth && img.currentSrc.includes('hotels-720.webp');
        });
        const basic = await browser.newPage({
            javaScriptEnabled: false, hasTouch: true, viewport: {width: 360, height: 740},
        });
        basic.setDefaultTimeout(5000);
        await basic.route('**/*.webp*', route => route.abort());
        await basic.goto(site + '/');
        for (const item of services) {
            await basic.locator('.menu-switch').tap();
            await basic.locator('.navigation > a[href="/' + item[0] + '/"]').tap();
            await basic.waitForURL('**/' + item[0] + '/');
            await checkLayout(basic, item);
        }
        await basic.locator('.service-action').last().tap();
        await basic.waitForURL('**/get-a-quote/visa-assistance/#personal-enquiry');
        assert.deepEqual(errors, []);
        console.log('Service pages, About Us, quotation links, image recovery and no-script browsing passed.');
    } finally {
        await browser.close();
    }
})().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
