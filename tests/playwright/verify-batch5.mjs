import { chromium } from '@playwright/test';
import { spawn } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

const PORT = 8778;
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
const email = `pw_b5_admin_${Date.now()}@example.com`;

let browser;
try {
    await waitForServer();
    // Provision temporary test admin via artisan tinker (never hardcoded!)
    const { execFileSync } = await import('node:child_process');
    execFileSync('php', ['artisan', 'tinker', '--execute',
        `$u = App\\Models\\User::create(['name'=>'Admin Reviewer','email'=>'${email}','password'=>bcrypt('AdminPass123!')]); ` +
        `$r = Illuminate\\Support\\Facades\\DB::table('roles')->where('name','admin')->value('id'); ` +
        `Illuminate\\Support\\Facades\\DB::table('role_user')->insert(['role_id'=>$r,'user_id'=>$u->id,'assigned_at'=>now()]);`
    ], { stdio: 'ignore' });

    browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    page.setDefaultTimeout(12000);
    await page.route('**/*fonts.googleapis.com*', (r) => r.abort());
    await page.route('**/*fonts.gstatic.com*', (r) => r.abort());

    // Login as admin
    await page.goto(`${BASE_URL}/login`, { waitUntil: 'domcontentloaded' });
    await page.fill('input[name="email"]', email);
    await page.fill('input[name="password"]', 'AdminPass123!');
    await page.click('button[type="submit"]');
    await page.waitForURL('**/trips');

    // Verify patched Batch 4 320px header fix on /trips
    const tripChecks = [];
    for (const width of [320, 360, 390]) {
        await page.setViewportSize({ width, height: 844 });
        await sleep(60);
        const m = await page.evaluate(() => ({
            width: window.innerWidth,
            scrollWidth: document.documentElement.scrollWidth,
            overflow: document.documentElement.scrollWidth > window.innerWidth,
        }));
        tripChecks.push({ route: '/trips', ...m });
    }

    // Visit Admin Overview & capture screenshots
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto(`${BASE_URL}/admin`, { waitUntil: 'domcontentloaded' });
    await page.screenshot({ path: path.join(OUT_DIR, 'batch5-admin-overview-desktop.png') });

    await page.goto(`${BASE_URL}/admin/queue`, { waitUntil: 'domcontentloaded' });
    await page.screenshot({ path: path.join(OUT_DIR, 'batch5-admin-queue-desktop.png') });

    await page.goto(`${BASE_URL}/admin/sources`, { waitUntil: 'domcontentloaded' });
    await page.screenshot({ path: path.join(OUT_DIR, 'batch5-admin-sources-desktop.png') });

    // 9-viewport audit on /admin
    const adminChecks = [];
    for (const width of VIEWPORTS) {
        await page.setViewportSize({ width, height: 844 });
        await sleep(60);
        const m = await page.evaluate(() => ({
            width: window.innerWidth,
            scrollWidth: document.documentElement.scrollWidth,
            overflow: document.documentElement.scrollWidth > window.innerWidth,
        }));
        adminChecks.push({ route: '/admin', ...m });
    }

    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto(`${BASE_URL}/admin`, { waitUntil: 'domcontentloaded' });
    await page.screenshot({ path: path.join(OUT_DIR, 'batch5-admin-mobile.png') });

    const all = [...tripChecks, ...adminChecks];
    const failures = all.filter((r) => r.overflow);
    fs.writeFileSync(path.resolve('tests/playwright/viewport-report-batch5.json'), JSON.stringify(all, null, 2));
    console.log(`Batch 5 Playwright verified ${all.length} checks. Overflow failures: ${failures.length}`);
    if (failures.length > 0) {
        console.log(JSON.stringify(failures, null, 2));
        process.exitCode = 1;
    }

    await context.close();
} finally {
    if (browser) await browser.close();
    phpServer.kill();
}
