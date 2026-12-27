// CDP lab measurements, including interactions, on the local staging copy only.
const { chromium } = require('playwright');
(async () => {
 const browser = await chromium.launch();
 try {
    for (const width of [390, 1366]) {
        const page = await browser.newPage({ viewport: { width, height: 844 }, isMobile: width < 500, hasTouch: width < 500 });
        const cdp = await page.context().newCDPSession(page);
        await cdp.send('Performance.enable');
        await cdp.send('Network.enable');
        await cdp.send('Network.setCacheDisabled', { cacheDisabled: true });
        await page.addInitScript(() => {
            window.timings = { lcp: 0, shifts: 0, maxEvent: 0 };
            for (const type of ['largest-contentful-paint','layout-shift','event']) {
                new PerformanceObserver(list => {
                    for(const e of list.getEntries()) {
                        if (type === 'largest-contentful-paint') timings.lcp = e.startTime;
                        if (type === 'layout-shift' && !e.hadRecentInput) timings.shifts += e.value;
                        if (type === 'event' && e.interactionId) timings.maxEvent = Math.max(timings.maxEvent, e.duration);
                    }
                }).observe({type, buffered: true, durationThreshold:16});
            }
        });
        await page.goto('http://127.0.0.1:18931/');
        await page.waitForTimeout(1500);
        await page.locator('.cookie-notice-dismiss').click();
        await page.locator('.travel-launch').click();
        await page.locator('.travel-suggestions [data-topic="airports"]').click();
        await page.locator('.travel-reply').waitFor();
        await page.locator('.travel-close').click();
        await page.waitForTimeout(250);
        const m = await cdp.send('Performance.getMetrics');
        console.log(width, Object.fromEntries(m.metrics.filter(i=>['LayoutDuration','RecalcStyleDuration','ScriptDuration','Nodes'].includes(i.name)).map(i=>[i.name,i.value])),
          await page.evaluate(()=>({...timings,load:performance.getEntriesByType('navigation')[0].loadEventEnd,
            fcp:performance.getEntriesByName('first-contentful-paint')[0].startTime})));
        await page.close();
    }
 } finally { await browser.close(); }
})();
