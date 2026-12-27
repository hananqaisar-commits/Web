const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const inventory = require('../content/packages.json');

const site = process.env.AXXIS_TEST_URL || 'http://127.0.0.1:18910';
const active = inventory.filter((offer) => !offer.sample);
const register = 'https://find-and-update.company-information.service.gov.uk/company/17582867';

async function run() {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_BIN || undefined });
    try {
        for (const width of [320, 390, 768, 1366, 1920]) {
            const mobile = width < 1000;
            const page = await browser.newPage({ viewport: { width, height: 820 }, hasTouch: mobile, reducedMotion: 'reduce' });
            const errors = [];
            page.on('pageerror', (error) => errors.push(error.message));
            await page.route('https://embed.tawk.to/6b30e8df41942e44491ba426/1kargrahu', (route) =>
                route.fulfill({
                    contentType: 'application/javascript',
                    headers: { 'Access-Control-Allow-Origin': '*' },
                    body: 'window.Tawk_API.loadedInTest = Boolean(window.Tawk_API.customStyle);',
                })
            );
            await page.addInitScript(() => {
                localStorage.setItem('axxis-cookie-notice-v1', Date.now());
                Object.defineProperty(navigator, 'clipboard', {
                    value: { writeText: () => Promise.reject(new Error('Clipboard unavailable')) },
                });
            });
            await page.goto(site);
            await page.waitForFunction(() => window.Tawk_API?.loadedInTest);
            assert.equal(await page.locator('#tawk-chat-widget').count(), 1);
            const trust = page.locator('.hero-registration');
            assert.equal(await trust.getAttribute('href'), register);
            const box = await trust.boundingBox();
            assert(box && box.y >= 0 && box.y + box.height < 820);
            await page.locator('.footer-company').evaluate((company) => company.scrollIntoView({
                block: 'center', behavior: 'instant',
            }));
            await page.waitForFunction(() => /17582867.*Woodford Green.*IG8 9DX/.test(
                document.querySelector('.footer-company').innerText
            ));
            assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));

            await page.goto(site + '/umrah-packages/');
            await page.waitForFunction((count) =>
                document.querySelector('.catalog-count')?.textContent.includes('1–8 of ' + count), active.length);
            if (mobile) await page.getByRole('button', { name: 'Search & filters' }).tap();
            await page.locator('#package-name').fill('October 14-night');
            await page.locator('.package-search-form [name=month]').selectOption('October');
            await page.locator('.package-search-form [name=budget]').fill('740');
            await page.locator('.catalog-search-actions button').click();
            const results = page.locator('.results article');
            assert.equal(await results.count(), 1);
            assert.equal(await results.first().getAttribute('data-price'), '735');
            const details = results.first().locator('details');
            await details.locator('summary').click();
            assert.match(await details.innerText(), /7 nights in Makkah.*7 nights in Madinah/);
            assert.match(await details.innerText(), /Return flights included/);

            await page.goto(site + '/umrah-and-holiday/?stopover=Cairo&stars=3&nights=14');
            await page.waitForFunction(() => document.querySelector('.catalog-count')?.textContent.includes('1–1 of 1'));
            assert.equal(await results.first().getAttribute('data-price'), '1060');
            const holidayDetails = results.first().locator('details');
            await holidayDetails.locator('summary').click();
            assert.match(await holidayDetails.innerText(), /4 nights in Cairo/);

            await page.goto(site + '/umrah-by-airport/?airport=Manchester');
            await page.waitForFunction(() => document.querySelector('.catalog-count')?.textContent.includes('1–6 of 6'));
            await page.getByRole('link', { name: 'Get a free quote', exact: true }).click();
            const form = page.locator('.airport-quote-form');
            assert.equal(await form.locator('[name=airport]').inputValue(), 'Manchester');
            await form.getByLabel('Month').selectOption('October');
            await form.getByLabel('Days').selectOption('7');
            await form.getByLabel('Persons').selectOption('3');
            await form.getByLabel('Full name').fill('Test Traveller');
            await form.getByLabel('Contact number').fill('+44 (0)7700 900000');
            await form.getByLabel('Email').fill('traveller@example.invalid');
            await form.locator('[name=consent]').check();
            const email = await form.locator('.delivery-options').getAttribute('data-email');
            const direct = await form.locator('.delivery-options').getAttribute('data-direct') === '1';
            if (email) {
                assert.equal(email, process.env.PUBLIC_EMAIL || require('../content/site.json').email);
                // Exercise the copy fallback without launching the runner's external mail client.
                await form.getByLabel('Message (optional)').fill('Long enquiry '.repeat(150));
            }
            if (direct) {
                await page.route('**/api/enquiry.php', route => route.fulfill({ status: 503, json: { accepted: false } }));
            }
            const submit = form.getByRole('button', { name: direct ? 'Send message' : email ? 'Open email app' : 'Copy enquiry' });
            await submit.scrollIntoViewIfNeeded();
            let y = await page.evaluate(() => scrollY);
            await submit.click();
            if (direct) {
                const fallback = form.getByRole('button', { name: 'Open email app' });
                await fallback.waitFor();
                assert.equal(await page.evaluate(() => scrollY), y);
                await fallback.scrollIntoViewIfNeeded();
                y = await page.evaluate(() => scrollY);
                await fallback.click();
            }
            const draft = form.getByRole('textbox', { name: 'Enquiry draft' });
            await draft.waitFor();
            assert.match(await draft.inputValue(), /Manchester[\s\S]+October/);
            assert.equal(await page.evaluate(() => scrollY), y);
            assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
            assert.deepEqual(errors, []);
            await page.close();
            console.log('Approved catalogue, filters, registration and airport quote passed at', width);
        }
    } finally {
        await browser.close();
    }
}

run().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
