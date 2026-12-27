const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const site = process.env.AXXIS_TEST_URL || 'http://127.0.0.1:18910';

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_BIN || undefined });
    try {
        for (const width of [320, 390, 768, 1366]) {
            const page = await browser.newPage({ viewport: { width, height: 760 }, hasTouch: width < 1000, reducedMotion: width === 390 ? 'no-preference' : 'reduce' });
            page.setDefaultTimeout(6000);
            const errors = [];
            page.on('pageerror', e => errors.push(e.message));
            let guideRequests = 0;
            page.on('request', req => {
                if (req.url().includes('/assets/travel-guide.json')) guideRequests++;
            });
            await page.goto(site);
            await page.locator('.cookie-notice-dismiss').click();
            assert.equal(guideRequests, 0);
            const launch = page.locator('.travel-launch');
            const chat = page.locator('.travel-chat');
            const input = chat.getByRole('textbox');
            const replies = chat.locator('.travel-reply');
            async function ask(question) {
                const before = await replies.count();
                await input.fill(question);
                await input.press('Enter');
                await replies.nth(before).waitFor();
            }
            if (width < 1000) await launch.tap();
            else await launch.click();
            await chat.getByText('Which airports can I fly from?').click();
            await replies.first().waitFor();
            assert.match(await replies.first().innerText(), /Manchester/);
            await ask('London 7 nights under £850');
            assert.equal(await replies.last().locator('.travel-result').count(), 2);
            await ask('4 stars');
            const result = replies.last().locator('.travel-result');
            assert.match(await result.innerText(), /£815 per person/);
            assert.equal(await result.getAttribute('href'), site + '/package/airport-london-4star-7n/');
            assert(await chat.evaluate(el => el.scrollWidth <= el.clientWidth && el.getBoundingClientRect().bottom <= innerHeight));
            await chat.locator('.travel-clear').click();
            await ask('Dubai stopover');
            assert.equal(await replies.last().locator('.travel-result').count(), 3);
            await ask('Is there a departure on 2027-02-03?');
            assert.match(await replies.last().innerText(), /no confirmed departure/);
            await page.keyboard.press('Escape');
            assert(await launch.evaluate(el => el === document.activeElement));
            await page.goto(site + '/package/airport-london-4star-7n/');
            await launch.click();
            await chat.locator('[data-topic=inclusions]').click();
            await replies.first().waitFor();
            assert.match(await replies.first().innerText(), /return flights/);
            assert.equal(await replies.first().locator('.travel-result').count(), 1);
            assert.deepEqual(errors, []);
            await page.close();
            console.log('Chat FAQ, follow-up search, offer link, dates and package context passed at', width);
        }
        const voice = await browser.newPage({ viewport: { width: 360, height: 680 }, hasTouch: true });
        voice.setDefaultTimeout(6000);
        await voice.addInitScript(() => {
            window.SpeechRecognition = class {
                start() { window.speech = this; }
                stop() { this.onend(); }
                abort() { this.aborted = true; }
            };
        });
        await voice.goto(site);
        await voice.locator('.cookie-notice-dismiss').click();
        await voice.locator('.travel-launch').tap();
        const mic = voice.locator('.travel-mic');
        const draft = voice.locator('.travel-entry input');
        await voice.locator('.travel-language').selectOption('ur-PK');
        await mic.tap();
        assert.equal(await mic.getAttribute('aria-pressed'), 'true');
        await voice.evaluate(() => {
            const result = [{ transcript: 'لندن سے ۷ راتیں' }];
            result.isFinal = true;
            window.speech.onresult({ results: [result] });
        });
        assert.equal(await voice.evaluate(() => window.speech.lang), 'ur-PK');
        assert.equal(await draft.inputValue(), '');
        await mic.tap();
        await voice.getByText('Check your question, then press Send.').waitFor();
        assert.equal(await draft.inputValue(), 'لندن سے ۷ راتیں');
        assert.equal(await voice.locator('.travel-question').count(), 0);
        await voice.locator('.travel-send').tap();
        await voice.locator('.travel-writing').waitFor();
        await voice.locator('.travel-result').first().waitFor();
        assert.equal(await voice.locator('.travel-reply p').getAttribute('lang'), 'ur');
        assert.match(await voice.locator('.travel-result').first().innerText(), /7-night.*London/);
        await mic.tap();
        await voice.evaluate(() => window.speech.onerror({ error: 'not-allowed' }));
        await voice.getByText(/Microphone access is off/).waitFor();
        assert(await draft.isEditable());
        await mic.tap();
        await voice.locator('.travel-close').tap();
        await voice.waitForFunction(() => window.speech.aborted);
        await voice.emulateMedia({ reducedMotion: 'reduce' });
        await voice.evaluate(() => {
            window.SpeechRecognition = window.webkitSpeechRecognition = undefined;
            window.animated = false;
            new MutationObserver(records => {
                if (records.some(r => Array.from(r.addedNodes).some(node => node.matches?.('.travel-writing') && node.isConnected)))
                    window.animated = true;
            }).observe(document.querySelector('.travel-scroll'), { childList: true, subtree: true });
        });
        await voice.locator('.travel-launch').tap();
        await mic.tap();
        await voice.getByText(/Voice input is unavailable/).waitFor();
        await draft.fill('Mujhe special assistance chahiye');
        await draft.press('Enter');
        await voice.locator('.travel-reply p[lang="ur-Latn"]').waitFor();
        assert.equal(await voice.locator('.travel-reply > a').last().getAttribute('href'), site + '/contact-us/#contact-message');
        assert.equal(await voice.evaluate(() => window.animated), false);
        await voice.goto(site + '/contact-us/');
        await voice.locator('.travel-launch').tap();
        await voice.locator('.travel-tools a').tap();
        await voice.locator('#travel-chat').waitFor({ state: 'hidden' });
        await voice.waitForURL('**/contact-us/#contact-message');
        await voice.close();
        console.log('Simulated speech, transcript review, Urdu replies, mic errors, cancellation and handoff passed.');
        const page = await browser.newPage();
        page.setDefaultTimeout(6000);
        let calls = 0;
        await page.route('**/api/chat', async route => {
            calls++;
            const request = route.request().postDataJSON();
            assert.deepEqual(Object.keys(request).sort(), ['question', 'token']);
            assert.equal(request.token, 'fixture');
            if (calls > 1) return route.fulfill({ status: 429, json: {} });
            return route.fulfill({ json: { topic: 'packages', airport: 'Manchester', stars: 5 } });
        });
        await page.goto(site);
        await page.locator('.cookie-notice-dismiss').click();
        await page.evaluate(() => {
            document.querySelector('#travel-chat').dataset.sitekey = 'fixture';
            window.turnstile = {
                render(el, config) {
                    this.config = config;
                    config.callback('fixture');
                    return 'chat-only';
                },
                reset() { this.config.callback('fixture'); },
            };
        });
        await page.locator('.travel-launch').click();
        const input = page.locator('.travel-entry input');
        await input.fill('Can you recommend something?');
        await input.press('Enter');
        await page.locator('.travel-result').first().waitFor();
        assert.match(await page.locator('.travel-result').first().innerText(), /5-star.*Manchester/);
        await page.locator('.travel-clear').click();
        await input.fill('London 7 nights');
        await input.press('Enter');
        await page.locator('.travel-result').first().waitFor();
        assert.match(await page.locator('.travel-result').first().innerText(), /London/);
        await input.fill('qa@example.invalid');
        await input.press('Enter');
        await page.getByText(/Please leave contact/).waitFor();
        assert.equal(calls, 2);
        console.log('Simulated AI search, quota fallback and private input checks passed.');
    } finally {
        await browser.close();
    }
})().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
