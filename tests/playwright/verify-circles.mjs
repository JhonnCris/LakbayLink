import assert from 'node:assert/strict';
import { execFileSync, spawn } from 'node:child_process';
import { existsSync, mkdtempSync, writeFileSync, unlinkSync, rmdirSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { setTimeout as delay } from 'node:timers/promises';
import { chromium } from 'playwright';

const host = '127.0.0.1:8798';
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
    const errors = [];
    const users = ['Mia','Alex','Sam'].map(name => {
        const email = name.toLowerCase() + '@example.test';
        const password = artisan('lakbay:create-local-traveler',email,name).match(/source\): (\S+)/)?.[1];
        assert.ok(password);
        return {name,email,password};
    });
    server = spawn('php', ['-S', host, '-t', 'public'], { env, stdio: 'ignore' });
    for (let i=0;i<30;i++) {
        if (server.exitCode !== null) throw Error('Server exited');
        if (await fetch(baseURL + '/up').then(r=>r.ok).catch(()=>false)) break;
        await delay(200);
    }
    browser = await chromium.launch();
    const login = async ({email,password},width) => {
        const p = await browser.newPage({baseURL, viewport:{width,height:820}, permissions:['geolocation'],
            geolocation:{latitude:width===1280 ? 7.08345 : 7.07234,longitude:125.61234,accuracy:9}});
        await p.route('**/*', route => new URL(route.request().url()).host === host ? route.continue() : route.abort());
        await p.route('https://tile.openstreetmap.org/**', route => route.fulfill({
            contentType: 'image/png', path: 'public/favicon.png',
        }));
        p.on('pageerror',e=>{errors.push(e.message); console.error(e.message)});
        p.on('response',r=>{if (r.status()>=400 && r.url().startsWith(baseURL)) console.error(r.status(),r.url())});
        p.setDefaultTimeout(15000);
        await p.goto('/login');
        await p.locator('input[name=email]').fill(email);
        await p.locator('input[name=password]').fill(password);
        await p.locator('input[name=password]').press('Enter');
        await p.waitForURL('**/trips');
        await p.goto('/circles');
        return p;
    };
    const owner = await login(users[0],390);
    const click = (p,name) => p.getByText(name,{exact:true}).first().click();
    await click(owner,'Create circle');
    await owner.getByLabel('Circle name').fill('Samal walk');
    await click(owner,'Save');
    await owner.getByRole('heading',{name:'Samal walk'}).waitFor();
    await owner.locator('summary').filter({hasText:'Invite members'}).click();
    for (const [width,height] of [[320,560],[720,360],[1200,820],[390,820]]) {
        await owner.setViewportSize({width,height});
        const spacing = await owner.getByLabel('Registered email').evaluate(input => {
            const field = input.getBoundingClientRect();
            const action = input.form.querySelector('button').getBoundingClientRect();
            return {
                gap: action.top - field.bottom,
                height: action.height,
                overflow: document.documentElement.scrollWidth - innerWidth,
            };
        });
        assert.ok(spacing.gap >= 12 && spacing.height >= 44 && spacing.overflow <= 0, JSON.stringify(spacing));
    }
    await owner.getByLabel('Registered email').fill(users[1].email);
    await click(owner,'Create private invitation');
    await owner.getByLabel('Invitation link',{exact:true}).waitFor();
    const guest = await login(users[1],1280);
    await click(guest,'Accept');
    await guest.getByRole('heading',{name:'Samal walk'}).waitFor();
    await click(guest,'Share my location');
    const body = guest.waitForRequest(r=>r.url().endsWith('/locations/start'));
    await guest.getByRole('checkbox',{name:/18 or older/}).check();
    await guest.context().grantPermissions([], { origin: baseURL });
    await click(guest,'Confirm and share');
    await guest.getByText(/Location permission denied/).waitFor();
    await guest.context().grantPermissions(['geolocation'], { origin: baseURL });
    await click(guest,'Confirm and share');
    assert.equal((await body).postDataJSON().latitude,7.08);
    await guest.getByText(/min left/).first().waitFor();
    await owner.reload();
    await owner.getByText(/Recently updated.*Approximate/).first().waitFor();
    assert.equal(await owner.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false);
    const third = await login(users[2],360);
    await third.getByText(/Create a circle or accept/).waitFor();
    assert.deepEqual(await third.evaluate(async()=> (await fetch('/circles/locations')).json()),{locations:[]});
    console.log('Private membership, mobile layout, coarse transmission and isolation passed');
    await click(owner,'Share my location');
    await owner.locator('[name=precision]').selectOption('precise');
    await owner.locator('[name=minutes]').selectOption('30');
    await owner.getByRole('checkbox',{name:/18 or older/}).check();
    await click(owner,'Confirm and share');
    await owner.getByText(/30 min left/).first().waitFor();
    const read = p => p.evaluate(async()=> (await fetch('/circles/locations')).json().then(r=>r.locations));
    assert.equal((await read(guest)).length,2);
    const update = guest.waitForRequest(r=>r.url().endsWith('/locations/update'));
    await delay(5200);
    await guest.context().setGeolocation({latitude:7.07234,longitude:125.61456,accuracy:8});
    assert.equal((await update).postDataJSON().latitude,7.07);
    await owner.waitForResponse(r=>r.url().endsWith('/circles/locations'),{timeout:20000});
    await owner.getByText(/Recently updated.*Approximate/).first().waitFor();
    await click(owner,'Open map');
    const map = owner.locator('#destination-map');
    await map.locator('option').filter({hasText:'Alex'}).waitFor({state:'attached'});
    await map.locator('#place-panel').getByRole('button',{name:/Alex/}).click();
    await map.getByRole('heading',{name:'Alex'}).waitFor();
    await map.getByRole('button',{name:'Stop sharing my location'}).waitFor();
    assert.equal(await map.evaluate(el=>el.scrollWidth > el.clientWidth),false);
    await map.locator('.leaflet-container').waitFor();
    await map.locator('button[aria-describedby=location-privacy]').waitFor();
    await click(map,'Use my location');
    // Location acquisition can take 10 seconds before the 20-second route worker starts.
    const waitForRoute = () => map.getByText(/Route generated at/).waitFor({ timeout: 32000 });
    await waitForRoute();
    await map.getByLabel('Travel mode').selectOption('walking');
    await click(map,'Refresh route');
    await waitForRoute();
    assert.equal(await map.locator('a[href*="google"]').count(),0);
    console.log('Driving and walking passed');
    await owner.context().setOffline(true);
    await map.getByRole('heading',{name:'Alex'}).waitFor({state:'detached'});
    await owner.context().setOffline(false);
    await map.locator('option').filter({hasText:'Alex'}).waitFor({state:'attached'});
    await map.locator('#place-panel').getByRole('button',{name:/Alex/}).click();
    await click(map,'Use my location');
    await waitForRoute();
    console.log('Offline clearing and recovery passed');
    await guest.route('**/circles/locations/stop', async route => {
        await route.abort();
    }, {times:1});
    await click(guest,'Stop sharing');
    await guest.getByText(/Stop was not confirmed/).waitFor();
    assert.equal(await guest.getByText('Location sharing stopped.',{exact:true}).isVisible(),false);
    await guest.route('**/circles/locations/stop', async route => {
        await delay(800);
        await route.continue();
    });
    await click(guest,'Stop sharing');
    await guest.getByText('Stopping sharing…',{exact:true}).first().waitFor();
    assert.ok(await guest.getByText('Stop sharing',{exact:true}).first().isDisabled());
    await guest.getByText('Location sharing stopped.',{exact:true}).waitFor();
    await map.getByRole('heading',{name:'Alex'}).waitFor({state:'detached',timeout:25000});
    assert.equal(await map.locator('.leaflet-overlay-pane path').count(),0);
    await owner.keyboard.press('Escape');
    await owner.locator('summary').filter({hasText:'Invite members'}).click();
    await owner.getByLabel('Registered email').fill(users[2].email);
    await click(owner,'Create private invitation');
    await owner.getByLabel('Invitation link',{exact:true}).waitFor();
    await third.reload();
    await click(third,'Accept');
    await third.getByRole('heading',{name:'Samal walk'}).waitFor();
    assert.deepEqual(await read(third),[]);
    await click(third,'Share my location');
    await third.getByRole('checkbox',{name:/18 or older/}).check();
    await click(third,'Confirm and share');
    await third.getByText(/min left/).first().waitFor();
    assert.equal((await read(guest)).length,2);
    await owner.reload();
    const sam = owner.locator('li').filter({hasText:'Sam'}).filter({hasText:'Manage'}).last();
    await sam.locator('summary').click();
    owner.once('dialog',d=>d.accept());
    await click(sam,'Remove');
    await sam.waitFor({state:'detached'});
    assert.deepEqual(await read(third),[]);
    assert.equal((await read(owner)).length,1);
    await click(owner,'Stop all sharing');
    await owner.getByText(/min left/).first().waitFor({state:'hidden'});
    assert.deepEqual(await read(guest),[]);
    console.log('Two-way sharing, synthetic movement, new member isolation and removal passed');
    const cdp = await owner.context().newCDPSession(owner);
    const heap = await cdp.send('Runtime.getHeapUsage');
    console.log('End of scenario JS heap MiB', (heap.usedSize / 1048576).toFixed(1));
    assert.deepEqual(errors,[]);
    console.log('Member map and revocation passed');
} finally {

    if (browser) await browser.close();
    if (server && server.exitCode === null) {
        await new Promise(resolve => { server.once('exit', resolve); server.kill(); });
    }
    unlinkSync(database);
    for (const suffix of ['-journal','-shm','-wal']) if (existsSync(database+suffix)) unlinkSync(database+suffix);
    rmdirSync(folder);
}
