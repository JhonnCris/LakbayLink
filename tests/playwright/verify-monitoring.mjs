import { chromium } from '@playwright/test';
import { spawn, execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

const PORT = 8785;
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
        document.querySelectorAll('button').forEach((btn, idx) => {
            const label = (btn.innerText || btn.getAttribute('aria-label') || '').trim();
            if (!label) issues.push(`button[${idx}] missing accessible name`);
        });
        document.querySelectorAll('input:not([type="hidden"])').forEach((inp, idx) => {
            const hasLabel = inp.closest('label') || (inp.id && document.querySelector(`label[for="${inp.id}"]`)) || inp.getAttribute('aria-label');
            if (!hasLabel) issues.push(`input[${idx}] (${inp.name || inp.type}) missing accessible label`);
        });
        return { route: r, h1Count, issueCount: issues.length, issues };
    }, route);
}

const VIEWPORTS = [320, 360, 390, 430, 768, 1024, 1280, 1440, 1920];
const email = `pw_mon_admin_${Date.now()}@example.com`;
let browser;

try {
    await waitForServer();

    const phpSeed = `<?php require 'vendor/autoload.php'; $app=require 'bootstrap/app.php'; $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); $u=App\\Models\\User::create(['name'=>'PW Monitor','email'=>'${email}','password'=>bcrypt('MonitorPass12345!')]); $r=Illuminate\\Support\\Facades\\DB::table('roles')->where('name','admin')->value('id'); Illuminate\\Support\\Facades\\DB::table('role_user')->insert(['role_id'=>$r,'user_id'=>$u->id,'assigned_at'=>now()]);`;
    fs.writeFileSync('storage/app/_pw_mon_seed.php', phpSeed);
    execFileSync('php', ['storage/app/_pw_mon_seed.php'], { stdio: 'ignore' });
    fs.unlinkSync('storage/app/_pw_mon_seed.php');

    browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    page.setDefaultTimeout(12000);

    await page.goto(`${BASE_URL}/login`, { waitUntil: 'domcontentloaded' });
    await page.fill('input[name="email"]', email);
    await page.fill('input[name="password"]', 'MonitorPass12345!');
    await page.click('button[type="submit"]');
    await page.waitForURL('**/trips');

    const routes = [
        { path: '/admin', name: 'admin-overview' },
        { path: '/admin/analytics', name: 'admin-analytics' },
        { path: '/admin/resources', name: 'admin-resources' },
    ];

    const a11yResults = [];
    const overflowResults = [];

    for (const r of routes) {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto(`${BASE_URL}${r.path}`, { waitUntil: 'domcontentloaded' });
        a11yResults.push(await runA11yChecks(page, r.path));
        await page.screenshot({ path: path.join(OUT_DIR, `monitoring-${r.name}-desktop.png`), fullPage: true });

        await page.setViewportSize({ width: 390, height: 844 });
        await sleep(50);
        await page.screenshot({ path: path.join(OUT_DIR, `monitoring-${r.name}-mobile.png`), fullPage: true });

        for (const w of VIEWPORTS) {
            await page.setViewportSize({ width: w, height: 844 });
            await sleep(40);
            const ov = await page.evaluate(() => ({
                width: window.innerWidth,
                scrollWidth: document.documentElement.scrollWidth,
                overflow: document.documentElement.scrollWidth > window.innerWidth,
            }));
            overflowResults.push({ route: r.path, ...ov });
        }
    }

    fs.writeFileSync(path.resolve('tests/playwright/monitoring-audit.json'), JSON.stringify({ a11yResults, overflowResults }, null, 2));
    const ovFails = overflowResults.filter((x) => x.overflow);
    const a11yFails = a11yResults.filter((x) => x.issueCount > 0);
    console.log(`Monitoring Playwright: ${overflowResults.length} viewport checks (${ovFails.length} overflow), ${a11yResults.length} A11y audits (${a11yFails.length} with issues).`);
    if (a11yFails.length > 0) console.log(JSON.stringify(a11yFails, null, 2));
    if (ovFails.length > 0) {
        console.log(JSON.stringify(ovFails, null, 2));
        process.exitCode = 1;
    }

    await context.close();
} finally {
    if (browser) await browser.close();
    phpServer.kill();
    try {
        const phpClean = `<?php require 'vendor/autoload.php'; $app=require 'bootstrap/app.php'; $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); App\\Models\\User::where('email','${email}')->delete();`;
        fs.writeFileSync('storage/app/_pw_mon_clean.php', phpClean);
        execFileSync('php', ['storage/app/_pw_mon_clean.php'], { stdio: 'ignore' });
        fs.unlinkSync('storage/app/_pw_mon_clean.php');
    } catch {}
}
