const assert = require('node:assert/strict');
const { chromium, devices } = require('playwright');
const inventory = require('../content/packages.json');

const site = process.env.AXXIS_TEST_URL || 'http://127.0.0.1:18910';
const active = inventory.filter((offer) => !offer.sample);
const register = 'https://find-and-update.company-information.service.gov.uk/company/17582867';

async function run() {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_BIN || undefined });
    try {
        for (const width of [320, 390, 768, 1366, 1920]) {
            const mobile = width < 1000;
            const page = await browser.newPage({
                viewport: { width, height: 820 }, hasTouch: mobile, isMobile: mobile, reducedMotion: 'reduce',
                userAgent: mobile ? devices['iPhone 13'].userAgent : undefined,
            });
            page.setDefaultTimeout(7000);
            const context = page.context();
            await context.route('https://wa.me/**', route => route.fulfill({ contentType: 'text/html', body: 'WhatsApp handoff' }));
            async function handoff(action) {
                const before = page.url();
                const [destination] = await Promise.all([
                    mobile ? page.waitForURL('https://wa.me/**').then(() => page) : page.waitForEvent('popup'),
                    mobile ? action.tap() : action.click(),
                ]);
                await destination.waitForURL('https://wa.me/**');
                const url = new URL(destination.url());
                if (!mobile) {
                    assert.equal(page.url(), before);
                    assert(await destination.evaluate(() => !window.opener));
                    await destination.close();
                }
                assert.equal(context.pages().length, 1);
                return url;
            }
            const errors = [];
            page.on('pageerror', (error) => errors.push(error.message));
            await page.route('https://embed.tawk.to/6b30e8df41942e44491ba426/1kargrahu', (route) =>
                route.fulfill({
                    contentType: 'application/javascript',
                    headers: { 'Access-Control-Allow-Origin': '*' },
                    body: `Object.assign(window.Tawk_API, {
                        loadedInTest: Boolean(window.Tawk_API.customStyle),
                        hidden: false, expanded: false,
                        isChatHidden() { return this.hidden; },
                        isChatMaximized() { return this.expanded; },
                        hideWidget() { this.hidden = true; },
                        showWidget() { this.hidden = false; },
                    });
                    window.Tawk_API.onLoad();`,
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
                document.querySelector('.footer-company').innerText.replace(/\s+/g, ' ')
            ));
            assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));

            await page.waitForFunction(() => {
                const logos = [...document.querySelectorAll('.footer-marks img')];
                return logos.length === 11 && logos.every(image => image.complete && image.naturalWidth > 0);
            });
            assert(await page.locator('.footer-marks-row').evaluate(row => row.scrollWidth <= row.clientWidth + 1));
            assert.equal(await page.locator('#animation-settings, #animation-preference').count(), 0);
            await page.waitForFunction(() => Tawk_API.hidden);
            await page.evaluate(() => window.scrollTo(0, 0));
            await page.waitForFunction(() => !Tawk_API.hidden);
            await page.evaluate(() => {
                Tawk_API.expanded = true;
                document.querySelector('footer').scrollIntoView();
            });
            await page.waitForFunction(() => document.querySelector('footer').getBoundingClientRect().top < innerHeight);
            assert.equal(await page.evaluate(() => Tawk_API.hidden), false);
            await page.evaluate(() => {
                Tawk_API.expanded = false;
                Tawk_API.onChatMinimized();
            });
            await page.waitForFunction(() => Tawk_API.hidden);
            const social = page.locator('.footer-social-whatsapp');
            if (await social.count()) {
                const url = await handoff(social);
                assert.equal(url.pathname, '/' + (process.env.PUBLIC_WHATSAPP || require('../content/site.json').whatsapp));
            }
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
            const actions = results.first().locator('.package-card-actions');
            const likeBounds = await actions.locator('.package-like').boundingBox();
            const whatsappBounds = await actions.locator('.package-whatsapp-icon').boundingBox();
            assert(likeBounds && whatsappBounds && likeBounds.x + likeBounds.width <= whatsappBounds.x);
            assert(Math.abs(likeBounds.y + likeBounds.height / 2 - whatsappBounds.y - whatsappBounds.height / 2) < 1);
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
            const formEmail = form.locator('[name=email]');
            if (await formEmail.count()) await formEmail.fill('traveller@example.invalid');
            await form.locator('[name=consent]').check();
            const whatsapp = await form.locator('.delivery-options').getAttribute('data-whatsapp');
            if (whatsapp) {
                assert.equal(whatsapp, 'https://wa.me/' + (process.env.PUBLIC_WHATSAPP || require('../content/site.json').whatsapp));
                const dual = await form.locator('.delivery-options').getAttribute('data-direct') === '1';
                assert.equal(await formEmail.count(), dual ? 1 : 0);
                if (dual) {
                    let submissions = 0;
                    await page.route('**/api/enquiry.php', route => {
                        const data = route.request().postDataJSON();
                        assert.equal(data.topic, 'Airport Quote');
                        assert.equal(data.email, 'traveller@example.invalid');
                        assert.equal(data.airport, 'Manchester');
                        submissions++;
                        return route.fulfill({ status: submissions === 1 ? 503 : 202, json: { accepted: submissions === 2 } });
                    });
                    const send = form.getByRole('button', { name: 'Send by email' });
                    await formEmail.fill('');
                    await send.click();
                    assert.equal(await formEmail.getAttribute('aria-invalid'), 'true');
                    await formEmail.fill('traveller@example.invalid');
                    await send.click();
                    await form.getByText(/could not confirm/).waitFor();
                    assert.equal(await formEmail.inputValue(), 'traveller@example.invalid');
                    await send.click();
                    await form.getByText(/submitted successfully/).waitFor();
                    assert.equal(submissions, 2);
                    assert(await send.isDisabled());
                    assert.equal(await page.locator('a[href^="mailto:"]').count(), 0);
                }
                await form.getByLabel('Message (optional)').fill('A room for 3 & breakfast, please.');
                const destination = await handoff(form.getByRole('button', { name: 'Continue on WhatsApp' }));
                assert.equal(destination.origin + destination.pathname, whatsapp);
                assert.match(destination.searchParams.get('text'), /Manchester[\s\S]+October[\s\S]+A room for 3 & breakfast/);
                assert.match(destination.searchParams.get('text'), /\*Travel details\*\n\*Departure airport:\* Manchester/);
                assert.doesNotMatch(destination.searchParams.get('text'), /example.invalid|company_website|consent/);
                if (dual) {
                    await page.goto(site + '/contact/?channel=support#contact-message');
                    assert.equal(await page.locator('[name=topic]').inputValue(), 'Booking Support');
                    await page.locator('[name=name]').fill('Test Traveller');
                    await page.locator('[name=email]').fill('traveller@example.invalid');
                    await page.locator('[name=message]').fill('Test only');
                    await page.locator('[name=consent]').check();
                    await page.route('**/api/enquiry.php', route => {
                        assert.equal(route.request().postDataJSON().topic, 'Booking Support');
                        return route.fulfill({status: 202, json: {accepted: true}});
                    });
                    await page.locator('.email-submit').click();
                    await page.locator('.enquiry-status').filter({hasText: 'submitted successfully'}).waitFor();
                    assert.equal(new URL(page.url()).pathname, '/contact/');
                }
                assert.deepEqual(errors, []);
                await context.close();
                console.log('Approved catalogue, package controls and WhatsApp airport quote passed at', width);
                continue;
            }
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
