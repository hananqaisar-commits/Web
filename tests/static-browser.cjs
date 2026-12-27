const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const site = 'http://127.0.0.1:18910';
(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_BIN || undefined });
    const errors = [];
    try {
        for (const width of [320, 390, 768, 1024, 1366, 1920]) {
            const p = await browser.newPage({ viewport: { width, height: 850 }, hasTouch: width < 1000 });
            p.setDefaultTimeout(5000);
            p.on('pageerror', (e) => errors.push(e.message));
            p.on('response', (r) => {
                if (r.status() >= 400) errors.push(r.url());
            });
            await p.addInitScript(() => {
                localStorage.setItem('axxis-animation-preference', 'off');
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
            await check();
            if ([390, 1366].includes(width))
                await p
                    .locator('.header-inner')
                    .screenshot({ path: 'output/playwright/static-nav-' + width + '.png' });
            if (width === 390 || width === 1366) {
                const track = p.locator('.carousel .track');
                const before = await track.evaluate((el) => el.style.transform);
                await p.locator('.carousel .next').click();
                assert.notEqual(await track.evaluate((el) => el.style.transform), before);
                await p.locator('.carousel .previous').click();
                assert.equal(await track.evaluate((el) => el.style.transform), before);
                await p.evaluate(() => window.scrollTo(0, 0));
            }
            if (width === 390) {
                await p.locator('.menu-switch').tap();
                assert(await p.locator('.navigation').isVisible());
                await p.keyboard.press('Escape');
                await p.locator('[aria-controls=departure-picker]').tap();
                await p.locator('#departure-picker [data-value=Manchester]').tap();
                await p.locator('[aria-controls=destination-picker]').tap();
                await p.locator('#destination-picker [data-value=Madinah]').tap();
                await p.locator('[aria-controls=travel-calendar]').tap();
                await p.locator('.calendar-next').tap();
                await p.locator('.calendar-days button').first().tap();
                await p.locator('[aria-controls=pilgrim-picker]').tap();
                await p.locator('#pilgrim-picker [data-value="3"]').tap();
                await p.locator('#search button[type=submit]').tap();
                await p.waitForURL('**/umrah-packages/**');
                await p.waitForSelector('.catalog-preferences');
                assert.match(await p.locator('.catalog-preferences').innerText(), /Madinah.*3 pilgrims/);
                await p.locator('.package-card').first().click();
                await p.locator('.package-detail-actions .raised-action').click();
                await p.waitForSelector('.quote');
                for (const [key, value] of Object.entries({
                    adults: '3',
                    destination: 'Madinah',
                    airport: 'Manchester',
                }))
                    assert.equal(await p.inputValue('.quote [name=' + key + ']'), value);
                assert(await p.inputValue('.quote [name=date]'));
            }
            await p.goto(site + '/umrah-packages/');
            await check();
            assert.equal(await p.locator('.results .package-card').count(), 8);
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
            const titles = await p.locator('.results strong').allTextContents();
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
            await p.waitForSelector('#package-results');
            assert.equal(await p.inputValue('#package-name'), 'Family Comfort');
            await p.goto(site + '/umrah-packages/?stars=5&nights=7&party=2');
            assert(await p.locator('.results article').count());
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
                'contact-us',
                'get-a-quote',
                'b2b-travel-agents',
                'get-a-quote/hotels',
                'get-a-quote/visa-assistance',
                'get-a-quote/international-tours',
            ]) {
                await p.goto(site + '/' + path + '/');
                await check();
                assert.equal(await p.locator('form button[type=submit]').isEnabled(), true);
            }
            if (width === 390) {
                await p.goto(site + '/contact-us/');
                await p.fill('[name=name]', 'QA');
                await p.fill('[name=email]', 'test@example.invalid');
                await p.fill('[name=message]', 'Test message');
                await p.check('[name=consent]');
                await p.locator('.contact-send').tap();
                await p.waitForFunction(
                    () => document.querySelector('.delivery-options [role=status]').textContent.length
                );
                assert.match(await p.locator('.delivery-options [role=status]').innerText(), /copied|draft/i);
                assert.equal(p.url(), site + '/contact-us/');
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
