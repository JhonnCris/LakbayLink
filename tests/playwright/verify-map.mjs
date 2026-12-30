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
    // A regular user agent exercises the opt-in path despite the headless bot filter.
    const privacy = await browser.newPage({ baseURL, userAgent: 'Mozilla/5.0 Chrome/130.0' });
    privacy.setDefaultTimeout(10000);
    const external = new Set();
    await privacy.route('**/*', route => {
        const url = new URL(route.request().url());
        if (url.host === host) return route.continue();
        external.add(url.hostname);
        return route.abort();
    });
    const cookie = async name => (await privacy.context().cookies()).find(c => c.name === name);
    const choose = async value => {
        const saved = privacy.waitForResponse(r => r.url().endsWith('/privacy/analytics') && r.ok());
        await privacy.locator('#analytics-choice [value=' + value + ']').press('Enter');
        await saved;
        if (value === 'reject') assert.ok(!await cookie('ll_vid'));
        await privacy.locator('#analytics-choice [role=status]').filter({ hasText: value === 'accept' ? 'Analytics on' : 'Analytics off' }).waitFor();
        await privacy.reload();
    };
    await privacy.goto('/');
    assert.ok(!await cookie('ll_vid'));
    assert.ok(await privacy.evaluate(async () => {
        await document.fonts.ready;
        return ['Newsreader', 'Plus Jakarta Sans'].every(name =>
            [...document.fonts].some(font => font.family.includes(name) && font.status === 'loaded'));
    }));
    await choose('reject');
    assert.ok(await cookie('ll_analytics'));
    assert.ok(!await cookie('ll_vid'));
    await choose('accept');
    const identifier = await cookie('ll_vid');
    assert.ok(identifier?.httpOnly);
    await privacy.reload();
    assert.equal((await cookie('ll_vid')).value, identifier.value);
    await choose('reject');
    assert.ok(!await cookie('ll_vid'));
    assert.equal(external.size, 0);
    await privacy.goto('/privacy');
    await privacy.getByRole('link', { name: /Submit a privacy request/ }).click();
    const report = privacy.locator('#private-report');
    await report.getByLabel('Topic').selectOption('photo');
    await report.getByLabel('Report details').fill('Synthetic photo claim <b>Samal</b>');
    await report.getByLabel('Reply email').fill('claim@example.test');
    await report.getByRole('button', { name: 'Submit private report' }).click();
    await privacy.getByText(/Private report #\d+ received/).waitFor();
    assert.equal(await report.getByLabel('Report details').inputValue(), '');
    assert.equal(external.size, 0);
    await privacy.goto('/my-trips');
    const draftKey = 'lakbay_guest_trips_v1';
    await privacy.locator('#guest-trip-title').fill('Synthetic trip');
    await privacy.waitForFunction(key => localStorage.getItem(key)?.includes('Synthetic trip'), draftKey);
    await privacy.getByRole('button', { name: 'Delete draft', exact: true }).click();
    assert.equal(await privacy.evaluate(key => localStorage.getItem(key), draftKey), null);
    await privacy.locator('#guest-trip-title').fill('Expiring trip');
    await privacy.waitForFunction(key => localStorage.getItem(key)?.includes('Expiring trip'), draftKey);
    await privacy.evaluate(key => localStorage.setItem(key + '_expires', '1'), draftKey);
    await privacy.reload();
    assert.equal(await privacy.evaluate(key => localStorage.getItem(key), draftKey), null);
    await privacy.goto('/explore');
    await privacy.getByRole('button', { name: 'Map view', exact: true }).click();
    await privacy.locator('.leaflet-tile').first().waitFor({ state: 'attached' });
    assert.deepEqual([...external], ['tile.openstreetmap.org']);
    await privacy.close();
    console.log('Local fonts, consent lifecycle, draft expiry and isolated OSM tile requests passed');
    const page = await browser.newPage({ baseURL, serviceWorkers: 'block' });
    page.setDefaultTimeout(7000);
    const errors = [];
    const cdp = await page.context().newCDPSession(page);
    await cdp.send('Accessibility.enable');
    const contrast = new Set();
    async function checkContrast(path, target = page) {
        const findings = await target.evaluate(() => {
            const ctx = document.createElement('canvas').getContext('2d');
            const luminance = color => {
                ctx.clearRect(0, 0, 1, 1);
                ctx.fillStyle = color;
                ctx.fillRect(0, 0, 1, 1);
                const [r,g,b,a] = ctx.getImageData(0, 0, 1, 1).data;
                if (a < 255) return null;
                const linear = x => x <= 10 ? x / 3294.6 : ((x / 255 + .055) / 1.055) ** 2.4;
                return .2126 * linear(r) + .7152 * linear(g) + .0722 * linear(b);
            };
            const failures = new Set();
            for (const el of document.querySelectorAll('body *')) {
                if (!el.checkVisibility({opacityProperty:true,visibilityProperty:true}) || el.offsetWidth < 2
                    || ![...el.childNodes].some(n => n.nodeType === 3 && n.textContent.trim())) continue;
                const style = getComputedStyle(el);
                const fg = luminance(style.color);
                if (fg === null) continue;
                let bg = null;
                for (let parent = el; parent; parent = parent.parentElement) {
                    const layer = getComputedStyle(parent);
                    if (layer.backgroundImage !== 'none' || layer.opacity !== '1') break;
                    if (layer.backgroundColor === 'rgba(0, 0, 0, 0)') continue;
                    bg = luminance(layer.backgroundColor);
                    break;
                }
                if (bg === null) continue;
                const ratio = (Math.max(fg,bg)+.05)/(Math.min(fg,bg)+.05);
                const large = parseFloat(style.fontSize) >= (Number(style.fontWeight) >= 700 ? 18.667 : 24);
                if (ratio < (large ? 3 : 4.5)) failures.add([el.tagName, style.color, ratio.toFixed(2), el.textContent.trim().slice(0,22)].join(' '));
            }
            return [...failures];
        });
        for (const finding of findings) contrast.add(path + ' ' + finding);
    }
    async function checkAxe(target, path) {
        if (!process.env.LAKBAY_AXE_PATH) return;
        await target.addScriptTag({path:process.env.LAKBAY_AXE_PATH});
        const issues = await target.evaluate(async () => {
            const result = await window.axe.run(document, {
                runOnly: ['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']
            });
            return result.violations.map(rule => [rule.id, rule.nodes.length, rule.nodes[0].target]);
        });
        if (issues.length) errors.push([path, target.viewportSize().width, issues]);
    }
    async function checkViewport(path, width) {
        if (width === 1440) await checkAxe(page, path);
        if (width === 360) await checkControlNames(path);
        if (width === 1440) {
            await checkContrast(path);
            console.log(path, await page.evaluate(() => {
                const nav = performance.getEntriesByType('navigation')[0];
                return { responseMs: Math.round(nav.responseStart), loadMs: Math.round(nav.loadEventEnd), htmlBytes: nav.decodedBodySize };
            }));
        }
    }
    async function checkControlNames(path, target = page, session = cdp) {
        await checkAxe(target, path);
        await checkContrast(path, target);
        const { nodes } = await session.send('Accessibility.getFullAXTree');
        const missing = nodes.filter(n => !n.ignored && ['button', 'link', 'textbox', 'combobox', 'checkbox', 'radio', 'searchbox'].includes(n.role?.value) && !n.name?.value?.trim());
        if (missing.length) {
            const descriptions = [];
            for (const n of missing.slice(0, 4)) {
                const { node } = await session.send('DOM.describeNode', { backendNodeId: n.backendDOMNodeId });
                const attrs = node.attributes || [];
                descriptions.push([n.role.value, node.nodeName, attrs.includes('name') ? attrs[attrs.indexOf('name') + 1] : '', attrs.includes('class') ? attrs[attrs.indexOf('class') + 1].slice(0, 45) : '']);
            }
            errors.push([path, descriptions]);
        }
    }
    page.on('pageerror', error => errors.push(error.message.slice(0, 140)));
    let leafletRequests = 0;
    await page.route('**/*', route => {
        const url = new URL(route.request().url());
        if (url.pathname.startsWith('/leaflet/')) {
            leafletRequests++;
            return route.abort();
        }
        return url.host === host ? route.continue() : route.abort();
    });

    for (const width of [360, 768, 1440]) {
        await page.setViewportSize({ width, height: 900 });
        for (const path of ['/', '/explore', '/my-trips']) {
            const response = await page.goto(path);
            assert.equal(response.status(), 200, path);
            await page.locator('h1').first().waitFor();
            assert.equal(await page.locator('h1').count(), 1, path);
            await checkViewport(path, width);
            assert.equal(await page.locator('img:not([alt])').count(), 0, path);
            if (path === '/') {
                const color = await page.locator('.text-terracotta-ink').first().evaluate(el => getComputedStyle(el).color);
                assert.equal(color, 'rgb(145, 76, 46)');
            }
            assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), path + ' overflow at ' + width);
            if (path === '/explore') {
                await page.locator('[aria-controls="contextual-filters"]').click();
                await page.locator('#filter-area').selectOption('samal-island');
                await page.locator('#contextual-filters button[type="submit"]').click();
                await page.waitForURL(url => url.pathname === '/explore' && url.searchParams.get('area') === 'samal-island');
                assert.equal(await page.locator('#filter-area').inputValue(), 'samal-island');
            }
        }
    }

    const search = page.locator('input[name="q"][role="combobox"]');
    for (const path of ['/', '/explore']) {
        await page.goto(path);
        await search.fill('unli wings');
        const maps = page.locator('#place-previews a[href*="maps/search"]');
        await maps.first().waitFor();
        assert.equal(new URL(await maps.first().getAttribute('href')).searchParams.get('query'), 'unli wings Davao City, Philippines');
        await search.fill('Kapeweños');
        const option = page.getByRole('option', { name: /Kapeweños/ });
        await option.waitFor();
        await search.press('ArrowDown');
        assert.equal(await search.getAttribute('aria-activedescendant'), await option.getAttribute('id'));
        await search.press('Enter');
        await page.waitForURL('**/destinations/kapewenos-roastery-demo');
        const reviews = page.locator('a[href*="maps/search"]').first();
        assert.match(new URL(await reviews.getAttribute('href')).searchParams.get('query'), /Kapeweños Roastery/);
        const directions = page.locator('a[href*="maps/dir/"]').first();
        assert.equal(new URL(await directions.getAttribute('href')).searchParams.get('destination'), '7.0842,125.6131');
        await directions.click({ trial: true });
    }
    await page.goto('/explore');
    await search.fill('Sample');
    await page.locator('#place-previews [role="option"]').first().waitFor();
    await search.press('Escape');
    const next = page.locator('nav[aria-label="Pagination"] a[rel="next"]');
    const pageTwo = new URL(await next.getAttribute('href'));
    assert.equal(pageTwo.searchParams.get('q'), 'Sample');
    assert.equal(pageTwo.searchParams.has('partial'), false);
    await next.click();
    await page.waitForURL(pageTwo.href);
    await page.locator('article').first().waitFor();
    await page.locator('nav[aria-label="Pagination"] a[rel="prev"]').click();
    await page.waitForURL(url => url.searchParams.get('page') === '1');
    await page.locator('article').first().waitFor();

    await page.goto('/explore');
    const toggle = page.getByRole('button', { name: 'Map view', exact: true });
    const dialog = page.locator('#destination-map');
    const backToList = dialog.getByRole('button', { name: 'Back to LakbayLink', exact: true });
    await toggle.click();
    await page.getByText(/map could not load/i).waitFor();
    const attempts = leafletRequests;
    assert.ok(attempts > 0);
    await dialog.locator('select').last().selectOption({ index: 1 });
    await dialog.locator('h2').waitFor();
    await checkAxe(page, 'Map with unavailable tiles');
    assert.equal(await dialog.locator('a[href*="maps/dir/"]').getAttribute('target'), '_blank');
    await page.goBack();
    await dialog.waitFor({ state: 'hidden' });
    await toggle.click();
    await page.getByText(/map could not load/i).waitFor();
    assert.ok(leafletRequests > attempts);
    await backToList.click();
    await dialog.waitFor({ state: 'hidden' });
    await page.locator('a[href*="/destinations/"]').first().click();
    await page.waitForURL('**/destinations/**');
    assert.equal(await page.locator('h1').count(), 1);
    await page.goto('/explore?q=zzzznotadestinationzzzz');
    const before = leafletRequests;
    await toggle.click();
    await page.getByText(/coordinates yet/).waitFor();
    assert.equal(leafletRequests, before);
    await page.keyboard.press('Escape');
    await dialog.waitFor({ state: 'hidden' });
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
    await checkControlNames('/login');
    await page.locator('input[name=email]').fill(email);
    await page.locator('input[name=password]').fill(credential);
    await page.locator('input[name=password]').press('Enter');
    await page.waitForURL('**/trips');
    const save = page.getByRole('button', { name: /Save to my account.*Two travelers/ });
    await save.waitFor();
    assert.equal(merges, 0);
    await page.route('**/api/trips/merge-guest', route => route.abort(), { times: 1 });
    await save.click();
    await page.getByText(/Draft kept on this device/).waitFor();
    assert.deepEqual(await page.evaluate(key => JSON.parse(localStorage.getItem(key)), key), drafts);
    assert.equal(merges, 1);
    await save.click();
    await page.getByText('Trip saved to your account.', { exact: true }).waitFor();
    assert.equal(merges, 2);
    assert.deepEqual(await page.evaluate(key => JSON.parse(localStorage.getItem(key)), key), drafts.slice(1));
    // Lose the response after the server commits, then retry the same local draft.
    const retry = page.getByRole('button', { name: /Save to my account.*Leave on device/ });
    let committed;
    await page.route('**/api/trips/merge-guest', async route => {
        const response = await route.fetch({ maxRedirects: 0 });
        committed = await response.json();
        await route.abort();
    }, { times: 1 });
    await retry.click();
    await page.getByText(/Draft kept on this device/).waitFor();
    assert.equal(committed.merged, 1);
    const duplicate = page.waitForResponse(r => r.url().endsWith('/api/trips/merge-guest'));
    await retry.click();
    assert.equal((await (await duplicate).json()).merged, 0);
    await page.reload();
    await retry.waitFor();
    assert.equal(await page.getByRole('link', { name: 'Leave on device', exact: true }).count(), 1);
    assert.deepEqual(await page.evaluate(key => JSON.parse(localStorage.getItem(key)), key), drafts.slice(1));
    const coffee = 'kapewenos-roastery-demo';
    await page.goto('/explore?q=Kapewe%C3%B1os&cat=cafes');
    await page.locator('a[href$="/destinations/' + coffee + '"]').first().click();
    const gallery = page.locator('[x-data^="photoGallery"]').first();
    const nextPhoto = gallery.getByRole('button', {name:'Next photo'});
    const initialPhoto = await gallery.locator('img').getAttribute('src');
    assert.equal(await nextPhoto.evaluate(el => getComputedStyle(el).opacity), '1');
    await nextPhoto.click();
    assert.notEqual(await gallery.locator('img').getAttribute('src'), initialPhoto);
    await nextPhoto.press('ArrowLeft');
    assert.equal(await gallery.locator('img').getAttribute('src'), initialPhoto);
    const photoCredits = page.locator('#credits summary');
    await photoCredits.press('Enter');
    assert.equal(await page.locator('#credits details').evaluate(node => node.open), false);
    await photoCredits.press('Enter');
    await page.getByText(/Unsplash \(Illustrative sample photo/).first().waitFor();
    const bookmark = page.locator('button[x-data^="savePlace"]');
    await bookmark.press('Enter');
    await page.locator('button[x-data^="savePlace"][aria-pressed="true"]').waitFor();
    await page.reload();
    await page.locator('button[x-data^="savePlace"][aria-pressed="true"]').waitFor();
    await page.goto('/saved');
    await page.getByText(/Kapeweños Roastery/).first().waitFor();
    await page.goto('/compare?items=' + coffee + ',tolas-backyard-cafe-demo');
    await page.getByText(/Kapeweños Roastery/).first().waitFor();
    await page.getByText(/Backyard Café/).first().waitFor();
    await page.setViewportSize({ width: 360, height: 800 });
    for (const [index, locale] of [[1, 'fil'], [2, 'ceb'], [0, 'en']]) {
        await page.locator('[aria-controls="currency-language-popover"]').press('Enter');
        const preferences = page.locator('form[action$="/preferences"]');
        await preferences.getByRole('radio').nth(index).press('Space');
        await preferences.locator('button[type=submit]').press('Enter');
        await page.locator('html[lang="' + locale + '"]').waitFor();
        for (const path of ['/compare?items=' + coffee + ',tolas-backyard-cafe-demo', '/explore', '/trips', '/saved', '/privacy', '/terms', '/report-issue', '/destinations/' + coffee]) {
            const response = await page.goto(path);
            assert.equal(response.status(), 200);
            assert.equal(await page.locator('html').getAttribute('lang'), locale);
            if (locale === 'en') await checkControlNames(path);
            assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), locale + ' overflow on ' + path);
        }
    }
    assert.equal((await page.goto('/admin/queue')).status(), 403);
    execFileSync('php', ['-r', `
        $db = new PDO('sqlite:'.$argv[1]);
        $db->exec("UPDATE destination_media SET file_path = 'images/destinations/national-museum-davao-1.jpg'
            WHERE destination_id = (SELECT id FROM destinations WHERE slug = 'davao-heritage-museum-demo')");
    `, database]);
    const photoRequests = [];
    page.on('request', request => {
        if (request.url().includes('/images/destinations/national-museum-davao-1.')) photoRequests.push(request.url());
    });
    await page.goto('/explore?q=Museo+Dabawenyo');
    await page.locator('img[src$=".cards.webp"]').first().scrollIntoViewIfNeeded();
    await page.waitForFunction(() => document.querySelector('img[src$=".cards.webp"]')?.naturalWidth > 0);
    await page.goto('/destinations/davao-heritage-museum-demo');
    await page.waitForFunction(() => document.querySelector('img[src$=".details.webp"]')?.naturalWidth > 0);
    assert.ok(photoRequests.some(url => url.endsWith('.cards.webp')));
    assert.ok(photoRequests.some(url => url.endsWith('.details.webp')));
    assert.ok(!photoRequests.some(url => url.endsWith('.jpg')));
    await page.route('**/national-museum-davao-1.details.webp', route => route.abort());
    await page.reload();
    await page.getByText('Photo could not load.', { exact: true }).first().waitFor();
    // Grant the isolated fixture a review role only after testing the traveler boundary.
    execFileSync('php', ['-r', `
        $db = new PDO('sqlite:'.$argv[1]);
        $grant = $db->prepare("INSERT INTO role_user (user_id, role_id, assigned_at)
            SELECT users.id, roles.id, CURRENT_TIMESTAMP FROM users CROSS JOIN roles
            WHERE users.email = ? AND roles.name = 'verifier'");
        $grant->execute([$argv[2]]);
        if ($grant->rowCount() !== 1) exit(1);
    `, database, email]);
    for (const width of [360, 1440]) {
        await page.setViewportSize({ width, height: 900 });
        for (const path of ['/admin/queue', '/admin/research', '/admin/research/photos', '/admin/sources', '/admin/updates']) {
            assert.equal((await page.goto(path)).status(), 200, path);
            await page.locator('h1').first().waitFor();
            await checkViewport(path, width);
            if (await page.evaluate(() => document.documentElement.scrollWidth > innerWidth + 1)) {
                console.log(await page.evaluate(() => Array.from(document.querySelectorAll('main *'))
                    .filter(el => el.getBoundingClientRect().right > innerWidth && !el.closest('.overflow-x-auto'))
                    .slice(0, 6).map(el => [el.tagName, el.className, el.offsetWidth])));
            }
            assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), path + ' overflow at ' + width);
        }
    }
    const draftPath = '/destinations/unpublished-draft-cafe';
    await page.setViewportSize({ width: 360, height: 820 });
    await page.goto('/admin/research/photos');
    const candidate = page.getByRole('article').first();
    await candidate.getByLabel('Reason for decision').fill('Browser fixture for review only');
    await candidate.getByRole('button', {name: 'Reject'}).click();
    await page.getByText(/Rejected on .*Browser fixture/).waitFor();
    await page.goto('/admin/research/import');
    await page.getByLabel('Dataset').setInputFiles({
        name: 'places.json', mimeType: 'application/json',
        buffer: Buffer.from(JSON.stringify({schema_version: '2.0', records: [{
            name: 'Browser intake fixture', address: 'Davao City', category: 'cafes',
            sources: ['https://example.org/place'], publication_recommendation: 'publish'
        }]}))
    });
    await page.getByRole('button', { name: 'Preview drafts' }).click();
    await page.getByText('Preview only. Nothing saved.').waitFor();
    await checkControlNames('/admin/research/import');
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'preview overflow');
    await page.getByLabel('I reviewed these entries').check();
    await page.getByRole('button', { name: 'Create new drafts' }).click();
    await page.getByText('New drafts created: 1.', { exact: false }).waitFor();
    await page.goto('/admin/catalog');
    await page.getByRole('link', { name: 'New destination' }).click();
    await checkControlNames('/admin/catalog/draft');
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'draft form overflow');
    await page.getByLabel('Official name and branch').fill('Catalog editor fixture');
    await page.getByLabel('Address including').fill('Lanang, Davao City');
    await page.getByLabel('Primary category').selectOption({ index: 1 });
    await page.getByLabel('Source, date').fill('Isolated fixture awaiting review');
    await page.getByRole('button', { name: 'Save draft' }).click();
    await page.getByRole('heading', { name: 'Catalog editor fixture' }).waitFor();
    await page.goto('/admin/catalog?q=Catalog+editor+fixture');
    await page.getByRole('link', { name: 'Edit', exact: true }).click();
    await page.getByLabel('Summary (optional)').fill('Edited in the browser');
    await page.getByLabel('Source, date').fill('Updated fixture with no real visitor access');
    await page.getByRole('button', { name: 'Save draft' }).click();
    await page.getByText('Edited in the browser', { exact: true }).waitFor();
    await page.setViewportSize({ width: 1440, height: 900 });
    assert.equal((await page.goto(draftPath)).status(), 404);
    await page.goto('/admin/queue');
    const review = page.locator('[id^="review-"]').filter({ hasText: 'Unpublished Draft Roaster' });
    await review.getByText(/₱150–₱300/).waitFor();
    await review.locator('textarea[name=reason]').fill('Isolated demo fixture reviewed for browser testing.');
    await review.getByRole('checkbox').check();
    page.on('dialog', async dialog => {
        if (dialog.type() === 'confirm' && /publication change|notify the applicant|account or listing change/.test(dialog.message())) {
            await dialog.accept();
        } else {
            await dialog.dismiss();
        }
    });
    await review.getByRole('button', { name: /Approve & publish/ }).click();
    await page.getByRole('status').filter({ hasText: 'published' }).waitFor();
    assert.equal((await page.goto(draftPath)).status(), 200);
    await page.goto('/admin/catalog?q=Unpublished');
    await page.getByRole('button', { name: 'Unpublish', exact: true }).click();
    await page.getByRole('link', { name: 'Review', exact: true }).waitFor();
    assert.equal((await page.goto(draftPath)).status(), 404);
    assert.equal((await page.goto('/admin/business')).status(), 403);
    assert.equal((await page.goto('/admin/complaints')).status(), 403);
    const ownerPage = await browser.newPage({ baseURL, viewport: {width: 360, height: 840}, serviceWorkers: 'block' });
    await ownerPage.route('**/*', route => new URL(route.request().url()).host === host ? route.continue() : route.abort());
    ownerPage.setDefaultTimeout(7000);
    const ownerEmail = 'business-owner@example.test';
    await ownerPage.goto('/register');
    const ownerSession = await ownerPage.context().newCDPSession(ownerPage);
    await ownerSession.send('Accessibility.enable');
    await checkControlNames('/register', ownerPage, ownerSession);
    for (const [key, value] of Object.entries({name: 'Browser Owner', email: ownerEmail, password: credential, password_confirmation: credential})) {
        await ownerPage.locator('input[name='+key+']').fill(value);
    }
    await ownerPage.getByLabel('Manage a tourism business for free').check();
    const adult = ownerPage.locator('input[name=adult]');
    assert.equal(await adult.isChecked(), false);
    await ownerPage.locator('form[action$="/register"] button[type="submit"]').click();
    assert.ok(await adult.evaluate(input => input.validity.valueMissing));
    await adult.check();
    await ownerPage.locator('form[action$="/register"] button[type="submit"]').click();
    await ownerPage.waitForURL('**/login');
    await ownerPage.locator('input[name=email]').fill(ownerEmail);
    await ownerPage.locator('input[name=password]').fill(credential);
    await ownerPage.locator('input[name=password]').press('Enter');
    await ownerPage.waitForURL('**/account');
    await ownerPage.goto('/business');
    await ownerPage.waitForURL('**/account');
    execFileSync('php', ['-r', `
        $db = new PDO('sqlite:'.$argv[1]);
        $db->prepare('UPDATE users SET email_verified_at=CURRENT_TIMESTAMP WHERE email=?')->execute([$argv[2]]);
        $db->prepare("INSERT INTO role_user(user_id,role_id,assigned_at) SELECT users.id,roles.id,CURRENT_TIMESTAMP FROM users CROSS JOIN roles WHERE users.email=? AND roles.name='admin'")->execute([$argv[3]]);
    `, database, ownerEmail, email]);
    for (const width of [1440,360]) {
        await ownerPage.setViewportSize({width,height:900});
        for(const path of ['/business','/business/listing']){
            assert.equal((await ownerPage.goto(path)).status(),200);
            await checkControlNames(path, ownerPage, ownerSession);
            assert.ok(await ownerPage.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),path+' overflow');
            assert.equal(await ownerPage.locator('input:visible:not([type=hidden]),select:visible,textarea:visible').evaluateAll(els=>els.filter(e=>!e.labels.length&&!e.getAttribute('aria-label')).length),0);
        }
    }
    await ownerPage.getByLabel('Establishment and branch name').fill('Browser owner tours');
    await ownerPage.locator('[name=primary_category_id]').selectOption({label:'Tourism services'});
    await ownerPage.locator('[name=description]').fill('Guided tours fixture');
    await ownerPage.getByLabel('Address including city').fill('Davao City');
    const photo = ownerPage.locator('[name=photo]');
    await photo.setInputFiles({name:'broken.png',mimeType:'image/png',buffer:Buffer.from('invalid')});
    await ownerPage.locator('#upload-help[role=alert]').waitFor();
    assert.ok(await photo.evaluate(input => !input.files.length && input.validity.valid), 'Optional photo can be omitted after an error');
    const jpeg = await ownerPage.evaluate(() => {
        const canvas = document.createElement('canvas');
        canvas.width = 3024;
        canvas.height = 4032;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = 'white';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = 'black';
        ctx.font = '96px sans-serif';
        ctx.fillText('Synthetic ownership fixture', 100, 200);
        return canvas.toDataURL('image/jpeg').split(',')[1];
    });
    await ownerPage.locator('[name=proof]').setInputFiles({name:'fixture.jpg', mimeType:'image/jpeg', buffer:Buffer.from(jpeg,'base64')});
    await ownerPage.getByLabel('I am authorized').check();
    await ownerPage.getByRole('button',{name:'Submit for review'}).click();
    await ownerPage.getByText('Submitted for administrative review.').waitFor();
    await ownerPage.goto('/notifications');
    await ownerPage.getByText('Submission received',{exact:true}).waitFor();
    await checkAxe(ownerPage, 'business notifications');
    await page.goto('/notifications');
    await page.getByText('Business review needed',{exact:true}).first().waitFor();
    for (const width of [360,1440]){
        await page.setViewportSize({width,height:900});
        for (const path of ['/admin','/admin/accounts','/admin/operations']) {
            assert.equal((await page.goto(path)).status(),200);
            await checkViewport(path,width);
            if (width !== 1440) await checkAxe(page,path);
            if (width===360) {
                const menu = page.getByRole('button',{name:'Admin menu'});
                await menu.click();
                await page.getByRole('navigation',{name:'Admin Navigation'}).waitFor();
                await menu.click();
            }
        }
        assert.equal((await page.goto('/admin/business')).status(),200);
        await checkViewport('/admin/business',width);
        assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'review overflow');
    }
    const complaintQueue = await page.goto('/admin/complaints');
    assert.match(complaintQueue.headers()['cache-control'], /no-store/);
    await page.getByText('Synthetic photo claim <b>Samal</b>', { exact: true }).waitFor();
    await page.getByLabel('Review outcome').selectOption('no_action');
    await page.getByLabel(/Review complete/).check();
    await page.getByRole('button', { name: /Close report/ }).click();
    await page.getByText('No open reports.').waitFor();
    await page.reload();
    assert.equal(await page.getByText(/claim@example.test/).count(), 0);
    console.log('Private complaint submission, restricted review and closure passed');
    await page.goto('/admin/business');
    const ownerReview=page.locator('article').filter({hasText:'Browser owner tours'});
    const proofUrl = await ownerReview.getByText('Private ownership evidence').getAttribute('href');
    const readProof = url => fetch(url).then(response => response.status);
    assert.equal(await ownerPage.evaluate(readProof, proofUrl), 403);
    await page.evaluate(async url => {
        const response = await fetch(url);
        const image = await createImageBitmap(await response.blob());
        if (!response.headers.get('cache-control')?.includes('no-store') ||
            response.headers.get('content-type') !== 'image/png' ||
            image.width !== 1313 || image.height !== 1750) throw Error('Unexpected evidence response');
        image.close();
    }, proofUrl);
    await ownerReview.getByLabel('Feedback for applicant').fill('Approved fixture');
    await ownerReview.getByRole('checkbox').check();
    await ownerReview.locator('select').selectOption('approve');
    await ownerReview.getByRole('button',{name:'Record decision'}).click();
    await page.getByText('Review recorded.').waitFor();
    assert.equal(await page.evaluate(readProof, proofUrl), 404);
    const visitor = await browser.newPage({ baseURL, viewport: {width:360,height:800}, serviceWorkers:'block' });
    await visitor.route('**/*', route => new URL(route.request().url()).host === host ? route.continue() : route.abort());
    visitor.setDefaultTimeout(7000);
    await visitor.goto('/explore?q=Browser+owner+tours');
    await visitor.locator('a[href*="/destinations/"]').filter({hasText:'Browser owner tours'}).first().click();
    await visitor.getByText('Guided tours fixture', {exact:true}).first().waitFor();
    await checkAxe(visitor, 'published business');
    await ownerPage.goto('/notifications');
    await ownerPage.getByText('Submission approved',{exact:true}).waitFor();
    await ownerPage.goto('/business');
    await ownerPage.getByRole('link',{name:'Propose changes'}).click();
    await ownerPage.locator('[name=description]').fill('Owner revision fixture');
    await ownerPage.getByLabel('I am authorized').check();
    await ownerPage.getByRole('button',{name:'Submit for review'}).click();
    await ownerPage.getByText('Submitted for administrative review.').waitFor();
    async function decideRevision(decision) {
        await page.goto('/admin/business');
        const pending = page.locator('article').filter({has:page.locator('textarea[name=feedback]')}).filter({hasText:'Browser owner tours'});
        await pending.getByLabel('Feedback for applicant').fill('Review fixture ' + decision);
        await pending.getByRole('checkbox').check();
        await pending.locator('select').selectOption(decision);
        await pending.getByRole('button',{name:'Record decision'}).click();
        await page.getByText('Review recorded.').waitFor();
    }
    await decideRevision('revise');
    await ownerPage.goto('/notifications');
    await ownerPage.getByText('Revision requested',{exact:true}).waitFor();
    await visitor.reload();
    assert.ok(!(await visitor.locator('body').innerText()).includes('Owner revision fixture'));
    await ownerPage.goto('/business');
    await ownerPage.getByText('Review fixture revise').waitFor();
    await ownerPage.getByRole('link',{name:'Revise and resubmit'}).click();
    assert.equal(await ownerPage.locator('[name=description]').inputValue(),'Owner revision fixture');
    await ownerPage.locator('[name=description]').fill('Corrected tour description');
    await ownerPage.getByLabel('I am authorized').check();
    await ownerPage.getByRole('button',{name:'Submit for review'}).click();
    await ownerPage.getByText('Submitted for administrative review.').waitFor();
    await decideRevision('approve');
    await visitor.reload();
    await visitor.getByText('Corrected tour description',{exact:true}).first().waitFor();
    await visitor.close();
    await ownerPage.close();
    assert.deepEqual(errors, []);
    assert.deepEqual([...contrast].slice(0, 12), [], 'Low contrast');
    console.log('Layouts, map fallback, guest pricing, explicit import, search, bookmarks, comparison and language switching passed.');
} finally {
    if (browser) await browser.close();
    if (server && server.exitCode === null) {
        await new Promise(resolve => { server.once('exit', resolve); server.kill(); });
    }
    unlinkSync(database);
    rmdirSync(folder);
}
