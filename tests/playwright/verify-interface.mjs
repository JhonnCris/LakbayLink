import assert from 'node:assert/strict';
import { execFileSync, spawn } from 'node:child_process';
import { existsSync, mkdtempSync, writeFileSync, unlinkSync, rmdirSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { setTimeout as delay } from 'node:timers/promises';
import { chromium } from 'playwright';

const host = '127.0.0.1:8892';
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
    const users = ['Mia','Alex','Sam','Kai'].map(name => {
        const email = name.toLowerCase() + '@example.test';
        const password = artisan('lakbay:create-local-traveler',email,name).match(/source\): (\S+)/)?.[1];
        assert.ok(password);
        return {name,email,password};
    });
    execFileSync('php',['-r',`$pdo=new PDO('sqlite:'.getenv('DB_DATABASE'));foreach(['alex'=>'business_owner','sam'=>'admin','kai'=>'verifier'] as $name=>$role){
        $stmt=$pdo->prepare('insert into role_user (user_id,role_id,assigned_at) select users.id,roles.id,CURRENT_TIMESTAMP from users,roles where users.email=? and roles.name=?');
        $stmt->execute([$name.'@example.test',$role]);
    }$pdo->exec("update users set founder_portrait=1 where email='mia@example.test'");`],{env});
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
        p.on('pageerror',e=>errors.push(e.message));
        p.on('response',r=>{if(r.status()>=500)errors.push([r.url(),r.status()])});
        p.setDefaultTimeout(15000);
        await p.goto('/login');
        await p.locator('input[name=email]').fill(email);
        await p.locator('input[name=password]').fill(password);
        await p.locator('input[name=password]').press('Enter');
        await p.waitForURL('**/trips');
        return p;
    };
    const p=await login(users[0],1280);
    const check=async (p,label)=>{
        const size=await p.evaluate(()=>[innerWidth,document.documentElement.scrollWidth]);
        if(size[0]<size[1])errors.push([label,...size]);
    };
    const snap=async (p,name)=>{if(process.env.SHOTS)await p.screenshot({path:process.env.SHOTS+'/'+name+'.png'})};
    const menu=p.locator('[aria-controls="profile-menu"]'),bell=p.locator('[data-notification-bell]');
    for(const [width,height] of [[320,600],[360,700],[390,844],[768,1024],[1024,768],[1280,820],[1440,900],[740,360]]){
        await p.setViewportSize({width,height});
        await p.goto('/about');
        await check(p,'about');
        for(const [control,selector] of [[menu,'#profile-menu'],[bell,'#notice-panel']]){
            await control.click();
            const panel=p.locator(selector);
            await panel.waitFor();
            if(control===bell)await panel.locator('[data-inbox]').waitFor();
            const rect=await panel.boundingBox();
            if(rect.x<0||rect.x+rect.width>width+1||rect.y+rect.height>height+1)errors.push([selector,width,rect]);
            if(width===390||width===1280)await snap(p,selector.slice(1)+'-'+width);
            await p.keyboard.press('Escape');
            assert.ok(await control.evaluate(el=>el===document.activeElement));
            assert.equal(new URL(p.url()).pathname,'/about');
        }
    }
    console.log('Flyouts checked',errors);
    await p.goto('/notifications');
    await p.locator('#notice-panel [data-inbox]').waitFor();
    assert.equal(new URL(p.url()).pathname,'/');
    await p.locator('#notice-panel summary').click();
    await p.locator('#notice-panel [data-alert-status]').waitFor();
    await p.keyboard.press('Escape');
    await p.goto('/about');
    const panel=p.locator('#notice-panel');
    await p.emulateMedia({reducedMotion:'reduce'});
    await p.route('**/notifications?panel=1',route=>route.abort(),{times:1});
    await bell.click();
    await panel.locator('[data-retry]').focus();
    await p.keyboard.press('Enter');
    await panel.locator('[data-inbox]').waitFor();
    assert.ok(await panel.locator('[data-dismiss]').evaluate(el=>el===document.activeElement && getComputedStyle(el).outlineStyle!=='none'));
    await p.keyboard.press('Escape');
    assert.ok(await panel.isHidden());
    await p.keyboard.press('Enter');
    await panel.locator('[data-inbox]').waitFor();
    await p.locator('main').click({position:{x:2,y:5}});
    assert.ok(await panel.isHidden());
    await bell.click();
    await panel.locator('[data-filter=unread]').click();
    await panel.locator('[data-unread="1"] button').first().click();
    await panel.getByText('Marked as read.').waitFor();
    await p.keyboard.press('Escape');
    await p.goto('/profile/edit');
    await p.locator('input[name=name]').fill('Mia Cruz');
    await p.getByText('Save changes',{exact:true}).click();
    await p.waitForURL('**/profile');
    assert.ok(await p.locator('.ll-card').innerText().then(t=>t.includes('Mia Cruz')));
    console.log('Profile and receipts passed');
    await p.goto('/explore');
    const url=await p.locator('main a[href*="/destinations/"]').first().getAttribute('href');
    await p.goto(url);
    const slug=url.split('/').pop();
    const result=await p.request.post('/api/saved/'+slug+'/toggle',{headers:{'X-CSRF-TOKEN':await p.locator('meta[name=csrf-token]').getAttribute('content'),Accept:'application/json'}});
    assert.ok(result.ok());
    await p.goto('/saved');
    await p.getByLabel('Search places').fill('nomatchxyz');
    await p.getByText('Clear filters').click();
    await p.getByRole('button',{name:'Remove',exact:true}).first().click();
    await p.getByText('No saved places yet',{exact:true}).waitFor();
    await p.goto('/recent');
    await p.locator('.ll-results article').first().waitFor();
    await p.getByRole('button',{name:'Remove',exact:true}).first().click();
    await p.getByText('No recently viewed places',{exact:true}).waitFor();
    console.log('Recent places passed');
    for(const [i,user] of users.entries()){
        const page=i===0?p:await login(user,390);
        const paths=i===0?['/','/explore',url,'/profile','/account','/account/security','/saved','/recent','/trips','/circles']:i===1?['/business']:['/admin','/admin/queue'];
        for(const path of paths){
            const res=await page.goto(path);
            if(!res.ok())errors.push([path,res.status()]);
            for(const width of [320,360,390,768,1024,1280,1440]){
                await page.setViewportSize({width,height:800});
                await check(page,path);
                if(path==='/admin'){
                    await page.locator('[aria-controls="profile-menu"]').click();
                    const box=await page.locator('#profile-menu').boundingBox();
                    assert.ok(box && box.x>=0 && box.x+box.width<=width && box.y+box.height<=801);
                    await page.keyboard.press('Escape');
                }
            }
        }
        for(const [path,ok] of [['/admin',i>=2],['/admin/accounts',i===2],['/business',i===1]]){
            const response=await page.request.get(path);
            assert.equal(response.status(),ok?200:403,path+' '+i)
        }
        console.log('Role',i,'passed');
    }
    console.log('Issues',errors.slice(0,20));
    assert.equal(errors.length,0);
} finally {

    if (browser) await browser.close();
    if (server && server.exitCode === null) {
        await new Promise(resolve => { server.once('exit', resolve); server.kill(); });
    }
    unlinkSync(database);
    for (const suffix of ['-journal','-shm','-wal']) if (existsSync(database+suffix)) unlinkSync(database+suffix);
    rmdirSync(folder);
}
