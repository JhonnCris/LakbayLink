import { chromium } from '@playwright/test';
import { spawn } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

const PORT = 8772;
const BASE_URL = `http://127.0.0.1:${PORT}`;
const OUT_DIR = path.resolve('tests/playwright/screenshots');
fs.mkdirSync(OUT_DIR, { recursive: true });

const phpServer = spawn('php', ['artisan', 'serve', '--host=127.0.0.1', `--port=${PORT}`], {
    stdio: 'ignore',
});

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

async function waitForServer() {
    for (let i = 0; i < 30; i++) {
        try {
            const res = await fetch(`${BASE_URL}/up`, { signal: AbortSignal.timeout(1000) });
            if (res.ok) return;
        } catch {}
        await sleep(300);
    }
    throw new Error('Laravel server did not start.');
}

const VIEWPORTS = [320, 360, 390, 430, 768, 1024, 1280, 1440, 1920];
const ROUTES = [
    '/',
    '/explore?q=Kanang%20barato%20lang%20sa%20Samal',
    '/destinations/pearl-farm-cove-demo',
    '/compare?items=kapewenos-roastery-demo,bluejaz-beach-resort-demo,villa-amparo-samal-demo',
];

let browser;
try {
    await waitForServer();
    browser = await chromium.launch({ headless: true });

    const report = [];
    for (const route of ROUTES) {
        const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
        const page = await context.newPage();
        page.setDefaultTimeout(10000);
        await page.route('**/*fonts.googleapis.com*', (r) => r.abort());
        await page.route('**/*fonts.gstatic.com*', (r) => r.abort());

        await page.goto(`${BASE_URL}${route}`, { waitUntil: 'domcontentloaded' });

        for (const width of VIEWPORTS) {
            await page.setViewportSize({ width, height: 844 });
            await sleep(70);
            const metrics = await page.evaluate(() => ({
                innerWidth: window.innerWidth,
                scrollWidth: document.documentElement.scrollWidth,
                overflow: document.documentElement.scrollWidth > window.innerWidth,
            }));
            report.push({ route, width, ...metrics });
        }

        if (route === '/') {
            await page.setViewportSize({ width: 1440, height: 900 });
            await page.screenshot({ path: path.join(OUT_DIR, 'batch2-home-desktop.png') });
        } else if (route.startsWith('/explore')) {
            await page.setViewportSize({ width: 1440, height: 900 });
            await page.screenshot({ path: path.join(OUT_DIR, 'batch2-explore-desktop.png') });

            // Test Quick Preview dialog
            await page.locator('button:has-text("Quick preview")').first().click();
            await page.waitForSelector('a:has-text("View full details")', { state: 'visible' });
            await page.screenshot({ path: path.join(OUT_DIR, 'batch2-quick-preview-desktop.png') });
            await page.keyboard.press('Escape');
            await sleep(150);

            // Capture true 390px mobile screenshot
            await page.setViewportSize({ width: 390, height: 844 });
            await page.screenshot({ path: path.join(OUT_DIR, 'batch2-explore-mobile.png') });
        } else if (route.startsWith('/destinations/')) {
            await page.setViewportSize({ width: 1440, height: 900 });
            await page.screenshot({ path: path.join(OUT_DIR, 'batch2-detail-desktop.png') });
            await page.setViewportSize({ width: 390, height: 844 });
            await page.screenshot({ path: path.join(OUT_DIR, 'batch2-detail-mobile.png') });
        } else if (route.startsWith('/compare')) {
            await page.setViewportSize({ width: 1440, height: 900 });
            await page.screenshot({ path: path.join(OUT_DIR, 'batch2-compare-desktop.png') });
        }

        await context.close();
    }

    fs.writeFileSync(path.resolve('tests/playwright/viewport-report-batch2.json'), JSON.stringify(report, null, 2));
    const failures = report.filter((r) => r.overflow);
    console.log(`Batch 2 Playwright verified ${report.length} route/viewport checks. Overflow failures: ${failures.length}`);
    if (failures.length > 0) {
        console.log(JSON.stringify(failures, null, 2));
        process.exitCode = 1;
    }
} finally {
    if (browser) await browser.close();
    phpServer.kill();
}
