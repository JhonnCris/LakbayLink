import { chromium } from '@playwright/test';
import { spawn } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

const PORT = 8770;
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
    throw new Error('Laravel dev server did not start in time.');
}

const VIEWPORTS = [320, 360, 390, 430, 768, 1024, 1280, 1440, 1920];
const ROUTES = ['/', '/explore?q=Kanang%20barato%20lang%20sa%20Samal'];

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
            await sleep(80);
            const metrics = await page.evaluate(() => ({
                innerWidth: window.innerWidth,
                scrollWidth: document.documentElement.scrollWidth,
                overflow: document.documentElement.scrollWidth > window.innerWidth,
            }));
            report.push({ route, width, ...metrics });
        }

        // Capture desktop & mobile screenshots for homepage and explore
        if (route === '/') {
            await page.setViewportSize({ width: 1440, height: 900 });
            await page.screenshot({ path: path.join(OUT_DIR, 'batch1-home-desktop.png') });

            // Open Discovery Composer and verify progressive 1-decision-at-a-time guide
            await page.click('input[name="q"]');
            await page.waitForSelector('text=Start quick guide', { state: 'visible' });
            await sleep(250);
            await page.screenshot({ path: path.join(OUT_DIR, 'batch1-composer-desktop.png') });

            await page.click('text=Start quick guide');
            await page.waitForSelector('text=Step 1 of 3', { state: 'visible' });
            await sleep(200);
            await page.screenshot({ path: path.join(OUT_DIR, 'batch1-guide-step1-desktop.png') });

            // Close composer, capture true 390px mobile screenshot
            await page.keyboard.press('Escape');
            await sleep(250);
            await page.setViewportSize({ width: 390, height: 844 });
            await sleep(150);
            await page.screenshot({ path: path.join(OUT_DIR, 'batch1-home-mobile.png') });
        } else {
            await page.setViewportSize({ width: 1440, height: 900 });
            await page.screenshot({ path: path.join(OUT_DIR, 'batch1-explore-desktop.png') });
            await page.setViewportSize({ width: 390, height: 844 });
            await page.screenshot({ path: path.join(OUT_DIR, 'batch1-explore-mobile.png') });
        }

        await context.close();
    }

    const reportPath = path.resolve('tests/playwright/viewport-report.json');
    fs.writeFileSync(reportPath, JSON.stringify(report, null, 2));

    const failures = report.filter((r) => r.overflow);
    console.log(`Playwright verified ${report.length} route/viewport checks. Overflow failures: ${failures.length}`);
    if (failures.length > 0) {
        console.log(JSON.stringify(failures, null, 2));
        process.exitCode = 1;
    }
} finally {
    if (browser) await browser.close();
    phpServer.kill();
}
