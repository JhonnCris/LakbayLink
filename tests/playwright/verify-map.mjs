import assert from 'node:assert/strict';
import { execFileSync, spawn } from 'node:child_process';
import { existsSync, mkdtempSync, writeFileSync, unlinkSync, rmdirSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { setTimeout as delay } from 'node:timers/promises';
import { chromium } from 'playwright';

const host = '127.0.0.1:8797';
const baseURL = 'http://' + host;
assert.ok(!existsSync('bootstrap/cache/config.php'), 'Clear cached configuration before browser tests');
const folder = mkdtempSync(join(tmpdir(), 'lakbay-browser-'));
const database = join(folder, 'isolated.sqlite');
writeFileSync(database, '');
const env = { ...process.env, APP_ENV: 'testing', APP_URL: baseURL, DB_CONNECTION: 'sqlite',
    DB_DATABASE: database, DB_URL: '', MAIL_MAILER: 'array', SESSION_DRIVER: 'database',
    CACHE_STORE: 'array', QUEUE_CONNECTION: 'sync', APP_DEBUG: 'false' };
const artisan = (...args) => execFileSync('php', ['artisan', ...args, '--no-interaction'], { env, encoding: 'utf8' });
let browser, server;

try {
    artisan('migrate', '--seed');
    const email = 'guest-import@example.test';
    const credential = artisan('lakbay:create-local-traveler', email).match(/source\): (\S+)/)?.[1];
    assert.ok(credential, 'Failed to create isolated traveler');
    server = spawn('php', ['-S', host, '-t', 'public'], { env, stdio: 'ignore' });
    for (let i = 0; i < 30; i++) {
        if (server.exitCode !== null) throw Error('Local server failed to start');
        if (await fetch(baseURL + '/up').then(r => r.ok).catch(() => false)) break;
        await delay(200);
    }
    browser = await chromium.launch({ headless: true });
    const page = await browser.newPage({ baseURL, serviceWorkers: 'block' });
    page.setDefaultTimeout(7000);
    const errors = [];
    page.on('pageerror', error => errors.push(error.message.slice(0, 140)));
    let leafletRequests = 0;
    await page.route('**/*', route => {
        const url = new URL(route.request().url());
        if (url.hostname === 'unpkg.com') leafletRequests++;
        return url.host === host ? route.continue() : route.abort();
    });

    for (const width of [360, 768, 1440]) {
        await page.setViewportSize({ width, height: 900 });
        for (const path of ['/', '/explore', '/my-trips']) {
            const response = await page.goto(path);
            assert.equal(response.status(), 200, path);
            await page.locator('h1').first().waitFor();
            assert.equal(await page.locator('h1').count(), 1, path);
            assert.equal(await page.locator('img:not([alt])').count(), 0, path);
            assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), path + ' overflow at ' + width);
        }
    }

    await page.goto('/explore');
    const toggle = page.locator('button[aria-pressed]').filter({ hasText: /map/i }).first();
    await toggle.click();
    await page.getByText(/map could not load/i).waitFor();
    const attempts = leafletRequests;
    assert.ok(attempts > 0);
    await toggle.click();
    await toggle.click();
    await page.getByText(/map could not load/i).waitFor();
    assert.ok(leafletRequests > attempts);
    await page.locator('a[href*="/destinations/"]').first().click();
    await page.waitForURL('**/destinations/**');
    assert.equal(await page.locator('h1').count(), 1);
    await page.goto('/explore?q=zzzznotadestinationzzzz');
    const before = leafletRequests;
    await toggle.click();
    await page.getByText(/coordinates yet/).waitFor();
    assert.equal(leafletRequests, before);
    const key = 'lakbay_guest_trips_v1';
    const drafts = [
        { title: 'Two travelers', travelers_count: 2, days: [{ day_number: 1, items: [
            { slug: 'kapewenos-roastery-demo', title: 'Coffee', estimated_cost_php: 0 },
            { title: 'Fare', estimated_cost_php: 12.25 },
        ] }] },
        { title: 'Leave on device', days: [{ day_number: 1, items: [{ title: 'Unknown', estimated_cost_php: null }] }] },
    ];
    await page.evaluate(([key, drafts]) => localStorage.setItem(key, JSON.stringify(drafts)), [key, drafts]);
    await page.goto('/my-trips');
    await page.getByText('₱372.25–₱772.25', { exact: true }).first().waitFor();
    let merges = 0;
    page.on('request', request => { if (request.url().endsWith('/api/trips/merge-guest')) merges++; });
    await page.goto('/login');
    await page.locator('input[name=email]').fill(email);
    await page.locator('input[name=password]').fill(credential);
    await page.locator('input[name=password]').press('Enter');
    await page.waitForURL('**/trips');
    const save = page.getByRole('button', { name: /Save to my account.*Two travelers/ });
    await save.waitFor();
    assert.equal(merges, 0);
    await save.click();
    await page.getByText('Trip saved to your account.', { exact: true }).waitFor();
    assert.equal(merges, 1);
    assert.deepEqual(await page.evaluate(key => JSON.parse(localStorage.getItem(key)), key), drafts.slice(1));
    assert.deepEqual(errors, []);
    console.log('Layouts, map fallback, details, guest pricing and confirmed single-draft import passed.');
} finally {
    if (browser) await browser.close();
    if (server && server.exitCode === null) {
        await new Promise(resolve => { server.once('exit', resolve); server.kill(); });
    }
    unlinkSync(database);
    rmdirSync(folder);
}
