import { chromium } from '@playwright/test';
import { spawn } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

const PORT = 8774;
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
const email = `pw_b4_${Date.now()}@example.com`;

let browser;
try {
    await waitForServer();
    browser = await chromium.launch({ headless: true });

    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    page.setDefaultTimeout(12000);
    await page.route('**/*fonts.googleapis.com*', (r) => r.abort());
    await page.route('**/*fonts.gstatic.com*', (r) => r.abort());

    // 1. Register tourist account
    await page.goto(`${BASE_URL}/register`, { waitUntil: 'domcontentloaded' });
    await page.fill('input[name="name"]', 'Maria Santos');
    await page.fill('input[name="email"]', email);
    await page.fill('input[name="password"]', 'SecretPass123!');
    await page.fill('input[name="password_confirmation"]', 'SecretPass123!');
    await page.click('button[type="submit"]');
    await page.waitForURL('**/trips');

    // 2. Create trip
    await page.click('button:has-text("New trip")');
    await page.fill('#trip-title', 'Samal Weekend Getaway');
    await page.fill('#trip-travelers', '2');
    await page.fill('#trip-budget', '5000');
    await page.click('button:has-text("Create trip")');
    await page.waitForURL('**/trips/*');

    // 3. Add destination via Destination Picker
    await page.click('button:has-text("Add place")');
    await page.waitForSelector('text=Add a place', { state: 'visible' });
    await page.locator('div[role="dialog"] button:has-text("Add")').first().click();
    await page.waitForLoadState('domcontentloaded');

    // 4. Add custom transport activity
    await page.click('button:has-text("Custom entry")');
    await page.fill('#c-title', 'Ferry & tricycle transfer');
    await page.fill('#c-cost', '500');
    await page.click('button:has-text("Add entry")');
    await page.waitForLoadState('domcontentloaded');

    // 5. Capture Desktop & Mobile screenshots + 9-viewport overflow audit on Trip workspace
    const report = [];
    for (const width of VIEWPORTS) {
        await page.setViewportSize({ width, height: 844 });
        await sleep(70);
        const metrics = await page.evaluate(() => ({
            innerWidth: window.innerWidth,
            scrollWidth: document.documentElement.scrollWidth,
            overflow: document.documentElement.scrollWidth > window.innerWidth,
        }));
        report.push({ route: '/trips/{id}', width, ...metrics });
    }

    await page.setViewportSize({ width: 1440, height: 900 });
    await page.screenshot({ path: path.join(OUT_DIR, 'batch4-trip-desktop.png'), fullPage: true });
    await page.setViewportSize({ width: 390, height: 844 });
    await page.screenshot({ path: path.join(OUT_DIR, 'batch4-trip-mobile.png'), fullPage: true });

    await context.close();

    fs.writeFileSync(path.resolve('tests/playwright/viewport-report-batch4.json'), JSON.stringify(report, null, 2));
    const failures = report.filter((r) => r.overflow);
    console.log(`Batch 4 Playwright E2E + ${report.length} viewport checks passed. Overflow failures: ${failures.length}`);
    if (failures.length > 0) {
        console.log(JSON.stringify(failures, null, 2));
        process.exitCode = 1;
    }
} finally {
    if (browser) await browser.close();
    phpServer.kill();
}
