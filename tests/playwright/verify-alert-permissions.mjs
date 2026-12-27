import assert from 'node:assert/strict';
import { chromium } from 'playwright';

const browser = await chromium.launch();
try {
    const context = await browser.newContext();
    const origin = 'https://lakbay.test';
    const page = await context.newPage();
    await page.route(origin + '/', route => route.fulfill({
        contentType: 'text/html',
        body: '<a data-notification-bell="1"><span></span></a><button data-alert-setting></button><p data-alert-status></p>',
    }));
    await page.goto(origin);
    const permission = value => page.evaluate(state => {
        Object.defineProperty(Notification, 'permission', {configurable: true, value: state});
    }, value);
    await permission('denied');
    await page.addScriptTag({ path: 'resources/js/notifications.js' });
    const button = page.locator('[data-alert-setting]');
    assert.ok(await button.isHidden());

    await permission('granted');
    await page.evaluate(() => window.dispatchEvent(new Event('focus')));
    assert.equal(await button.isVisible(), true);
    assert.equal(await button.innerText(), 'Enable device alerts');

    await permission('denied');
    await page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));
    assert.ok(await button.isHidden());
} finally {
    await browser.close();
}
