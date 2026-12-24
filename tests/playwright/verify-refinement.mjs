import { chromium } from '@playwright/test';
import { spawn } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

const PORT = 8792;
const BASE_URL = `http://127.0.0.1:${PORT}`;
const OUT_DIR = path.resolve('tests/playwright/screenshots');
fs.mkdirSync(OUT_DIR, { recursive: true });

const phpServer = spawn('php', ['artisan', 'serve', '--host=127.0.0.1', `--port=${PORT}`], { stdio: 'ignore' });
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

async function runA11yChecks(page, route) {
    return page.evaluate((r) => {
        const issues = [];
        if (!document.querySelector('html')?.getAttribute('lang')) issues.push('Missing html[lang]');
        if (!document.querySelector('main')) issues.push('Missing <main> landmark');
        const h1Count = document.querySelectorAll('h1').length;
        if (h1Count !== 1) issues.push(`Expected 1 <h1>, found ${h1Count}`);
        document.querySelectorAll('img').forEach((img, idx) => {
            if (!img.hasAttribute('alt')) issues.push(`img[${idx}] missing alt`);
        });
        document.querySelectorAll('button').forEach((btn, idx) => {
            const label = (btn.textContent.trim() || btn.getAttribute('aria-label') || '').trim();
            if (!label) issues.push(`button[${idx}] missing accessible name`);
        });
        return { route: r, h1Count, issueCount: issues.length, issues };
    }, route);
}

const VIEWPORTS = [320, 375, 390, 768, 1024, 1280, 1440, 1920];
let browser;

try {
    await waitForServer();
    browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    page.setDefaultTimeout(12000);
    await page.route('**/*fonts.googleapis.com*', (r) => r.abort());
    await page.route('**/*fonts.gstatic.com*', (r) => r.abort());

    const a11yResults = [];
    const overflowResults = [];
    const interactionChecks = {};

    // 1. English Homepage + Logo NaturalWidth + Redesigned Inspiration Cards + Preferences Panel
    await page.goto(`${BASE_URL}/`, { waitUntil: 'load' });
    a11yResults.push(await runA11yChecks(page, '/'));
    interactionChecks.logoRendered = await page.evaluate(() => {
        const img = document.querySelector('header img[alt="LakbayLink"]');
        return Boolean(img && img.complete && img.naturalWidth > 100);
    });
    await page.screenshot({ path: path.join(OUT_DIR, 'after-home-desktop.png'), fullPage: false });

    await page.click('button[aria-controls="currency-language-popover"]');
    await page.waitForSelector('#currency-language-popover', { state: 'visible' });
    interactionChecks.currencyPopoverVisible = await page.isVisible('#currency-language-popover');
    await page.screenshot({ path: path.join(OUT_DIR, 'after-preferences-panel.png'), fullPage: false });

    // Switch to Filipino via the radio button + Submit
    await page.click('#currency-language-popover button[role="radio"]:has-text("Filipino")');
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'load' }),
        page.click('#currency-language-popover button[type="submit"]'),
    ]);
    interactionChecks.filipinoLangAttr = await page.getAttribute('html', 'lang');
    await page.screenshot({ path: path.join(OUT_DIR, 'after-home-fil.png'), fullPage: false });

    await page.goto(`${BASE_URL}/explore`, { waitUntil: 'load' });
    await page.screenshot({ path: path.join(OUT_DIR, 'after-explore-fil.png'), fullPage: false });

    // Switch to Bisaya (Cebuano)
    await page.click('button[aria-controls="currency-language-popover"]');
    await page.waitForSelector('#currency-language-popover', { state: 'visible' });
    await page.click('#currency-language-popover button[role="radio"]:has-text("Bisaya")');
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'load' }),
        page.click('#currency-language-popover button[type="submit"]'),
    ]);
    interactionChecks.bisayaLangAttr = await page.getAttribute('html', 'lang');

    await page.goto(`${BASE_URL}/`, { waitUntil: 'load' });
    await page.screenshot({ path: path.join(OUT_DIR, 'after-home-ceb.png'), fullPage: false });

    await page.goto(`${BASE_URL}/my-trips`, { waitUntil: 'load' });
    await page.screenshot({ path: path.join(OUT_DIR, 'after-mytrips-ceb.png'), fullPage: false });

    // Switch back to English for mobile + explore auto-search checks
    await page.click('button[aria-controls="currency-language-popover"]');
    await page.waitForSelector('#currency-language-popover', { state: 'visible' });
    await page.click('#currency-language-popover button[role="radio"]:has-text("English")');
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'load' }),
        page.click('#currency-language-popover button[type="submit"]'),
    ]);

    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto(`${BASE_URL}/`, { waitUntil: 'load' });
    await page.screenshot({ path: path.join(OUT_DIR, 'after-home-mobile.png'), fullPage: false });

    // 2. Explore + Automatic Search + No Quick Preview + Numbered Pagination
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto(`${BASE_URL}/explore`, { waitUntil: 'load' });
    a11yResults.push(await runA11yChecks(page, '/explore'));
    interactionChecks.quickPreviewRemoved = (await page.locator('button:has-text("Quick preview")').count()) === 0;
    interactionChecks.paginationHasNumbers = (await page.locator('nav[aria-label="Pagination"] a[aria-label="Go to page 2"]').count()) > 0;

    await page.fill('input[name="q"]', 'Samal');
    await page.waitForFunction(() => document.body.innerText.includes('Samal Island'), { timeout: 5000 });
    interactionChecks.autoSearchUpdatedHeading = await page.locator('h1').innerText();

    // 3. 8-Viewport Overflow Check across key routes
    for (const r of ['/', '/explore', '/compare?items=kapewenos-roastery-demo,bluejaz-beach-resort-demo', '/my-trips']) {
        await page.goto(`${BASE_URL}${r}`, { waitUntil: 'domcontentloaded' });
        for (const w of VIEWPORTS) {
            await page.setViewportSize({ width: w, height: 844 });
            await sleep(40);
            const ov = await page.evaluate(() => ({
                width: window.innerWidth,
                scrollWidth: document.documentElement.scrollWidth,
                overflow: document.documentElement.scrollWidth > window.innerWidth,
            }));
            overflowResults.push({ route: r, ...ov });
        }
    }

    fs.writeFileSync(path.resolve('tests/playwright/refinement-audit.json'), JSON.stringify({ interactionChecks, a11yResults, overflowResults }, null, 2));
    const ovFails = overflowResults.filter((x) => x.overflow);
    const a11yFails = a11yResults.filter((x) => x.issueCount > 0);
    console.log(`Visual Acceptance Playwright: ${overflowResults.length} viewport checks (${ovFails.length} overflow), ${a11yResults.length} A11y audits (${a11yFails.length} issues).`);
    console.log('Interactions:', JSON.stringify(interactionChecks));
    if (a11yFails.length > 0) console.log(JSON.stringify(a11yFails, null, 2));
    if (ovFails.length > 0) {
        console.log(JSON.stringify(ovFails, null, 2));
        process.exitCode = 1;
    }

    await context.close();
} finally {
    if (browser) await browser.close();
    phpServer.kill();
}
