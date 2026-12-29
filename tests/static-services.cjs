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
                await page.getByRole('heading', { name: 'Your Trusted Travel Partner for Umrah and Beyond' }).waitFor();
                assert.equal(await page.locator('.about-principles h3').count(), 6);
                assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                const plan = page.getByRole('link', { name: 'Plan your journey', exact: true });
                const contact = page.getByRole('link', { name: 'Get in touch', exact: true });
                const registration = page.getByRole('link', { name: 'View Companies House record' });
                assert.equal(
                    await registration.getAttribute('href'),
                    'https://find-and-update.company-information.service.gov.uk/company/17582867'
                );
                assert.equal(await plan.getAttribute('href'), '/get-a-quote/#quote-form');
                assert.equal(await contact.getAttribute('href'), '/contact/#contact-message');
                if (width === 390) {
                    await contact.tap();
                    await page.waitForURL('**/contact/#contact-message');
                } else {
                    await plan.click();
                    await page.waitForURL('**/get-a-quote/#quote-form');
                }
            }
        }
        for (const width of [320, 390, 768, 1366, 1920]) {
            await page.setViewportSize({width, height: 820});
            await page.goto(site + '/#faqs');
            const preview = page.locator('#journey + #faqs:has(+ #reviews)');
            const questions = preview.locator('summary');
            assert.equal(await questions.count(), 6);
            const featured = await questions.allTextContents();
            assert.equal(new Set(featured).size, 6);
            if (width < 800) await questions.first().tap();
            else await questions.first().press('Enter');
            await preview.locator('.faq-answer span').first().waitFor();
            await questions.nth(1).click();
            assert.equal(await preview.locator('details[open]').count(), 1);
            assert(await preview.locator('details').nth(1).locator('.faq-answer').isVisible());
            assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
            await preview.getByRole('link', {name: 'View all FAQs', exact: true}).click();
            await page.waitForURL('**/faqs/');
            const search = page.getByRole('searchbox', {name: 'Search FAQs'});
            const rows = page.locator('.faq-topic details');
            assert.equal(await rows.count(), 40);
            const all = await rows.locator('summary').allTextContents();
            assert(featured.every(question => all.includes(question)));
            assert.equal(await page.locator('.faq-topic').count(), 7);
            assert.equal(await page.getAttribute('html', 'data-motion'), 'on');
            const motion = page.getByRole('switch', { name: 'Motion' });
            assert.equal(await motion.getAttribute('aria-checked'), 'true');
            assert((await motion.boundingBox()).height >= 44);
            assert.equal(await page.locator('.footer-marks-group li').count(), 11);
            const marks = await page.locator('.footer-marks-group li').evaluateAll(items => items.map(item => {
                const { top, width, height } = item.getBoundingClientRect();
                return [top, width, height];
            }));
            assert(marks.every(box => box.every((value, i) => (i === 0 && width <= 1080) || Math.abs(value - marks[0][i]) < 1)));
            assert(await page.locator('.footer-marks-row').evaluate(row => row.scrollWidth <= row.clientWidth + 1));
            assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
            const first = rows.first().locator('summary');
            await first.focus();
            await page.keyboard.press('Enter');
            await rows.first().locator('.faq-answer span').first().waitFor();
            await rows.nth(1).locator('summary').click();
            assert.equal(await page.locator('.faq-topic details[open]').count(), 1);
            await search.fill('Ramadan');
            assert.equal(await page.locator('.faq-topic details:visible').count(), 1);
            assert.equal(await page.locator('.faq-topic details[open]').count(), 0);
            await search.fill('no such question');
            await page.getByRole('button', {name: 'clear the search'}).click();
            assert.equal(await page.locator('.faq-topic details:visible').count(), 40);
            await page.goto(site + '/faqs/?motion=system');
            await page.emulateMedia({ reducedMotion: 'reduce' });
            await page.waitForFunction(() => window.siteMotion.matches);
            await search.fill('17582867');
            await page.locator('.faq-topic details:visible summary').tap();
            const answer = page.locator('.faq-topic details[open] .faq-answer');
            assert.match(await answer.innerText(), /AXXIS TRAVEL LTD/);
            assert.equal(await answer.locator('span').count(), 0);
            await page.emulateMedia({ reducedMotion: 'no-preference' });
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
        await basic.locator('#faqs summary').first().tap();
        assert(await basic.locator('#faqs .faq-answer').first().isVisible());
        await basic.evaluate(() => window.scrollTo(0, 0));
        for (const item of services) {
            await basic.locator('.menu-switch').tap();
            await basic.locator('.navigation > a[href="/' + item[0] + '/"]').tap();
            await basic.waitForURL('**/' + item[0] + '/');
            await checkLayout(basic, item);
        }
        await basic.locator('.service-action').last().tap();
        await basic.waitForURL('**/get-a-quote/visa-assistance/#personal-enquiry');
        await basic.goto(site + '/faqs/');
        assert.equal(await basic.locator('.faq-topic details').count(), 40);
        await basic.locator('.faq-topic summary').first().tap();
        assert(await basic.locator('.faq-answer').first().isVisible());
        assert(!await basic.locator('.faq-search').isVisible());
        assert.deepEqual(errors, []);
        console.log('Services, About Us, FAQs, logo alignment, quotation links, image recovery and no-script browsing passed.');
    } finally {
        await browser.close();
    }
})().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
