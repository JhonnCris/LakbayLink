import assert from 'node:assert/strict';
import test from 'node:test';
import worker from '../scripts/circle-expiry.mjs';

const env = {EXPIRY_DATABASE_URL:'postgresql://lakbay_expiry:dummy@test.neon.tech/neondb'};

test('expiry uses one transaction, retries transient failures and never follows redirects', async t => {
    const request = t.mock.method(globalThis, 'fetch', async (url, options) => {
        assert.equal(url, 'https://test.neon.tech/sql');
        assert.equal(options.redirect, 'manual');
        const {queries} = JSON.parse(options.body);
        assert.deepEqual(queries.map(item => item.query), ['locations','invites','notices'].map(
            kind => 'DELETE FROM lakbay_scheduler.expired_circle_' + kind
        ));
        return Response.json({results:queries.map(() => ({command:'DELETE'}))});
    });
    request.mock.mockImplementationOnce(async () => new Response(null, {status:503}));
    await worker.scheduled({},env);
    assert.equal(request.mock.callCount(),2);
    assert.equal(worker.fetch,undefined);
});

test('expiry rejects unexpected credentials and fails closed on redirect', async t => {
    const request = t.mock.method(globalThis, 'fetch', async () => new Response(null, {status:302}));
    await assert.rejects(worker.scheduled({}, {EXPIRY_DATABASE_URL:'postgresql://owner@example.test/neondb'}), /configuration/);
    assert.equal(request.mock.callCount(),0);
    await assert.rejects(worker.scheduled({},env), /HTTP 302/);
    assert.equal(request.mock.callCount(),1);
});
