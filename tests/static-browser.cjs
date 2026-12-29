const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const site = process.env.AXXIS_TEST_URL || 'http://127.0.0.1:18910';
(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_BIN || undefined });
    const errors = [];
    try {
        for (const width of [320, 390, 768, 1024, 1366, 1920]) {
            const p = await browser.newPage({ viewport: { width, height: 850 }, hasTouch: width < 1000, reducedMotion: 'reduce' });
            p.setDefaultTimeout(5000);
            p.on('pageerror', (e) => errors.push(e.message));
            p.on('response', (r) => {
                if (r.status() >= 400) errors.push(r.url());
            });
            await p.addInitScript(() => {
                localStorage.setItem('axxis-cookie-notice-v1', Date.now());
            });
            const check = async () => {
                await p.evaluate(() => document.fonts.ready);
                assert(
                    await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1),
                    width + ' overflow ' + p.url()
                );
            };
            await p.goto(site + '/');
            assert.equal(await p.getAttribute('html', 'data-motion'), 'on', 'Initial motion default');
            // Test reduced-motion interactions separately from the default-on check.
            await p.goto(site + '/?motion=system');
            assert.equal(await p.getAttribute('html', 'data-motion'), 'off');
            await check();
            if ([390, 1366].includes(width))
                await p
                    .locator('.header-inner')
                    .screenshot({ path: 'output/playwright/static-nav-' + width + '.png' });
            if (width === 390 || width === 1366) {
                const rows = p.locator('.featured');
                assert.equal(await rows.count(), 3);
                for (const [index, stars] of [3, 4, 5].entries()) {
                    const row = rows.nth(index);
                    const track = row.locator('.track');
                    const labels = await track.locator('.hotel-stars').allTextContents();
                    assert(labels.length && labels.every(text => text.includes(stars + '-star hotel')));
                    await row.scrollIntoViewIfNeeded();
                    await track.locator('.card-photo img').first().waitFor({state: 'visible'});
                    await track.locator('.card-photo img').first().evaluate(img => img.decode());
                    const before = await track.evaluate(el => el.style.transform);
                    await row.locator('.previous').click();
                    assert.notEqual(await track.evaluate(el => el.style.transform), before);
                    await row.locator('.next').click();
                    assert.equal(await track.evaluate(el => el.style.transform), before);
                }
                await p.evaluate(() => window.scrollTo(0, 0));
            }
            if (width === 390) {
                await p.locator('.menu-switch').tap();
                assert(await p.locator('.navigation').isVisible());
                await p.keyboard.press('Escape');
                await p.locator('[aria-controls=departure-picker]').tap();
                await p.locator('#departure-picker [data-value=Manchester]').tap();
                await p.locator('[aria-controls=destination-picker]').tap();
                await p.locator('#destination-picker [data-value=Madina]').tap();
                await p.locator('[aria-controls=travel-calendar]').tap();
                await p.locator('.calendar-next').tap();
                await p.locator('.calendar-days button').first().tap();
                await p.locator('[aria-controls=pilgrim-picker]').tap();
                await p.locator('#pilgrim-picker [data-value="3"]').tap();
                await p.locator('#search button[type=submit]').tap();
                await p.waitForURL('**/umrah-packages/**');
                await p.waitForSelector('.catalog-preferences');
                assert.match(await p.locator('.catalog-preferences').innerText(), /Madina.*3 pilgrims/);
                await p.locator('.package-card').first().click();
                await p.waitForFunction(() => {
                    const quote = document.querySelector('.package-detail-actions .raised-action');
                    return quote && new URL(quote.href).searchParams.get('adults') === '3';
                });
                await p.locator('.package-detail-actions .raised-action').click();
                await p.waitForFunction(() => document.querySelector('.quote')?.noValidate);
                for (const [key, value] of Object.entries({
                    adults: '3',
                    destination: 'Madina',
                    airport: 'Manchester',
                }))
                    assert.equal(await p.inputValue('.quote [name=' + key + ']'), value);
                assert(await p.inputValue('.quote [name=date]'));
            }
            await p.goto(site + '/umrah-packages/');
            await check();
            await p.waitForFunction(() => document.querySelector('.results')?.children.length === 8);
            assert.equal(await p.locator('.results .package-card').count(), 8);
            if (width === 390 || width === 1366) {
                const disclosure = p.locator('.results .package-disclosure').first();
                const facts = disclosure.locator('.package-facts');
                const summary = disclosure.locator('summary');
                assert(!(await facts.isVisible()));
                if (width === 390) await summary.tap();
                else await summary.press('Enter');
                assert.match(await facts.innerText(), /4 nights in Makkah.*3 nights in Madinah/);
                assert.match(await facts.innerText(), /3-star hotel category/);
                assert(await disclosure.getByRole('link', { name: 'Get a quote' }).isVisible());
                assert.equal(await disclosure.locator('a.package-call, a.whatsapp-action').count(), 0);
                await check();
                await summary.click();
                assert(!(await facts.isVisible()));
            }
            await p.locator('.catalog-pagination .next').click();
            assert.match(await p.locator('.catalog-count').innerText(), /9–16 of 77/);
            await p.goBack();
            await p.waitForFunction(() =>
                document.querySelector('.catalog-count').textContent.includes('1–8')
            );
            if (width < 1000) await p.locator('.catalog-dialog-trigger').tap();
            await p.fill('#package-name', 'Family Comfort');
            await p.selectOption('[name=sort]', 'price-desc');
            await p.locator('.catalog-search-actions button').click();
            const titles = await p.locator('.results .card-copy strong').allTextContents();
            assert(titles.length && titles.every((t) => t.includes('Family Comfort')));
            const prices = await p
                .locator('.results article')
                .evaluateAll((els) => els.map((e) => +e.dataset.price));
            assert.deepEqual(
                prices,
                [...prices].sort((a, b) => b - a)
            );
            await p.locator('.package-like').first().click();
            await p.locator('.results .package-card').first().click();
            await p.waitForSelector('.detail');
            await check();
            assert.equal(await p.locator('.detail .package-like').getAttribute('aria-pressed'), 'true');
            await p.locator('a.back').click();
            await p.waitForFunction(() => document.querySelector('#package-name')?.value === 'Family Comfort');
            await p.goto(site + '/umrah-packages/?stars=5&nights=7&party=2');
            await p.waitForFunction(() => document.querySelector('[name=stars]:checked')?.value === '5');
            assert.equal(
                await p
                    .locator('.results article:not([data-stars="5"][data-nights="7"][data-party="2"])')
                    .count(),
                0
            );
            await p.goto(site + '/umrah-packages/?min_price=800&budget=100');
            await p.waitForSelector('[data-no-results]');
            await p.locator('[data-no-results] [data-clear-filters]').click();
            assert.equal(await p.locator('.results article').count(), 8);
            for (const path of [
                'contact',
                'get-a-quote',
                'b2b-travel-agents',
                'get-a-quote/hotels',
                'get-a-quote/visa-assistance',
                'get-a-quote/international-tours',
            ]) {
                await p.goto(site + '/' + path + '/');
                await check();
                await p.waitForFunction(() => document.querySelector('.enquiry-feedback')?.closest('form').noValidate);
                assert.equal(await p.locator('form button[type=submit]').isEnabled(), true);
            }
            if (width === 390 || width === 1366) {
                await p.goto(site + '/');
                await p.locator('.hero-contact').click();
                await p.waitForURL('**/contact/#contact-message');
                await p.waitForFunction(() => document.querySelector('#contact-message')?.noValidate);
                assert(await p.evaluate(() => scrollY > 0));
                const submit = p.locator('.contact-send');
                const feedback = p.locator('.enquiry-feedback');
                await p.evaluate(() => {
                    Object.defineProperty(navigator, 'clipboard', {
                        value: { writeText: () => Promise.reject(new Error('Clipboard unavailable')) },
                    });
                });
                const activate = () => width === 390 ? submit.tap() : submit.click();
                const scrollPosition = () => p.evaluate(() => scrollY);
                await submit.scrollIntoViewIfNeeded();
                const invalidScroll = await scrollPosition();
                await activate();
                assert.match(await feedback.getByRole('status').innerText(), /full name/i);
                assert.equal(await scrollPosition(), invalidScroll);
                assert.equal(await p.locator('[name=name]').getAttribute('aria-invalid'), 'true');
                await feedback.getByRole('button', { name: 'Go to field' }).click();
                assert.equal(await p.evaluate(() => document.activeElement.name), 'name');
                await p.fill('[name=name]', 'QA');
                await p.fill('[name=email]', 'test@example.invalid');
                await p.fill('[name=message]', 'Test message');
                await p.check('[name=consent]');
                await submit.scrollIntoViewIfNeeded();
                await p.route('**/api/enquiry.php', route => route.fulfill({status:202, json:{status:'accepted'}}));
                const submitScroll = await scrollPosition();
                await activate();
                await p.locator('.enquiry-toast[open]').waitFor();
                assert.equal(await p.locator('.enquiry-toast strong').innerText(), 'Thank you, QA!');
                await p.keyboard.press('Escape');
                assert.equal(await scrollPosition(), submitScroll);
                assert.equal(p.url(), site + '/contact/#contact-message');
                await p.locator('.contact-quote-link').click();
                await p.waitForURL('**/get-a-quote/#quote-form');
                const quoteSubmit = p.locator('#quote-form button[type=submit]');
                await quoteSubmit.scrollIntoViewIfNeeded();
                const quoteScroll = await scrollPosition();
                await quoteSubmit.click();
                assert.match(await p.getByRole('status').innerText(), /name/i);
                assert.equal(await scrollPosition(), quoteScroll);
            }
            if (width === 390 || width === 1366) {
                // Exercise the real footer control on a reduced-motion device.
                await p.goto(site + '/?motion=off');
                const motion = p.getByRole('switch', { name: 'Motion' });
                assert.equal(await motion.getAttribute('aria-checked'), 'false');
                if (width === 390) await motion.tap();
                else await motion.click();
                assert.equal(await motion.getAttribute('aria-checked'), 'true');
                assert.equal(await p.getAttribute('html', 'data-motion'), 'on');
                assert.equal(new URL(p.url()).searchParams.has('motion'), false);
                assert.equal(await p.evaluate(() => localStorage.getItem('axxis-motion-switch-v1')), 'on');
                await p.goto(site + '/contact/');
                await motion.press('Space');
                assert.equal(await motion.getAttribute('aria-checked'), 'false');
                await p.reload();
                assert.equal(await p.getAttribute('html', 'data-motion'), 'off');
                await motion.press('Enter');
                await p.goto(site + '/');
                assert.equal(await p.getAttribute('html', 'data-motion'), 'on');
                assert(await p.evaluate(() => ScrollTrigger.getAll().length > 0));
                const arrow = p.locator('.hero-explore__arrow').first();
                if (width === 1366) await p.locator('.hero-explore').hover();
                else await p.locator('.hero-explore').focus();
                await p.waitForFunction(() => {
                    const el = document.querySelector('.hero-explore__arrow');
                    return new DOMMatrix(getComputedStyle(el).transform).m41 > 0;
                });
                assert.notEqual(await arrow.evaluate(el => getComputedStyle(el).transitionDuration), '0s');
                await p.reload();
                assert.equal(await p.locator('.dot-spinner__dot').first().evaluate(
                    el => getComputedStyle(el, '::before').animationName
                ), 'dot-spinner-pulse');
                await p.goto(site + '/?motion=system');
                assert.equal(await p.getAttribute('html', 'data-motion'), 'off');
                await p.goto(site + '/?motion=on');
                await p.goto(site + '/faqs/');
                const firstQuestion = p.locator('.faq-topic summary').first();
                if (width === 390) await firstQuestion.tap();
                else await firstQuestion.click();
                const word = p.locator('.faq-answer span').first();
                assert.equal(await word.evaluate(el => getComputedStyle(el).animationName), 'faq-word-in');
            }
            console.log('Static layout, package navigation, filters, likes and forms passed at', width);
            await p.close();
        }
        assert.deepEqual(errors, []);
    } finally {
        await browser.close();
    }
})().catch((e) => {
    console.error(e);
    process.exitCode = 1;
});
