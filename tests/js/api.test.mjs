import test from 'node:test';
import assert from 'node:assert/strict';
import { ApiError, requestJson } from '../../public/js/api.js';

const path = '/api/reservation';

test('GET 200', async t => {
    const fetch = t.mock.method(globalThis, 'fetch', async () => Response.json({ data: [] }));
    assert.deepEqual(await requestJson(path), { status: 200, data: [] });
    const [url, options] = fetch.mock.calls[0].arguments;
    assert.equal(url, path);
    assert.equal(options.credentials, 'same-origin');
    assert.equal(options.method, 'GET');
    assert.deepEqual(options.headers, { Accept: 'application/json' });
});

for (const [method, status] of [['POST', 201], ['PATCH', 200], ['DELETE', 204]]) {
    test(method + ' ' + status, async t => {
        const data = status === 204 ? null : { id: '1' };
        const response = data ? Response.json({ data }, { status }) : new Response(null, { status });
        const read = t.mock.method(response, 'json');
        const fetch = t.mock.method(globalThis, 'fetch', async () => response);
        const body = data ?? undefined;
        assert.deepEqual(await requestJson(path, { method, body, csrfToken: 'test' }), { status, data });
        const options = fetch.mock.calls[0].arguments[1];
        assert.equal(options.method, method);
        assert.equal(options.headers['X-CSRF-Token'], 'test');
        assert.equal(options.headers['Content-Type'], data ? 'application/json' : undefined);
        assert.equal(options.body, JSON.stringify(body));
        assert.equal(read.mock.callCount(), data ? 1 : 0);
    });
}

for (const status of [422, 503]) {
    test('Błąd HTTP ' + status, async t => {
        const errors = status === 422 ? { time: 'Wybierz godzinę.' } : {};
        t.mock.method(globalThis, 'fetch', async () => Response.json({ message: 'Błąd', errors }, { status }));
        await assert.rejects(requestJson(path), { status, errors, message: 'Błąd' });
    });
}

for (const [label, response] of [
    ['HTML', new Response('<html>')],
    ['urwany JSON', new Response('{', { headers: { 'Content-Type': 'application/json' } })],
    ['brak data', Response.json({})],
]) {
    test(label, async t => {
        t.mock.method(globalThis, 'fetch', async () => response);
        await assert.rejects(requestJson(path), ApiError);
    });
}

test('Brak sieci', async t => {
    t.mock.method(globalThis, 'fetch', async () => { throw new TypeError(); });
    await assert.rejects(requestJson(path), { status: 0 });
});

test('Anulowanie', async t => {
    t.mock.method(globalThis, 'fetch', async (_, options) => options.signal.throwIfAborted());
    await assert.rejects(requestJson(path, { signal: AbortSignal.abort() }), { name: 'AbortError' });
});

test('Tylko lokalne API', async t => {
    const fetch = t.mock.method(globalThis, 'fetch', async () => Response.json({}));
    for (const url of ['//example.org/api/x', '/api/../login', '/api/%2e%2e/login', '/login']) {
        await assert.rejects(requestJson(url));
    }
    assert.equal(fetch.mock.callCount(), 0);
});

test('Rezerwacja przesyła sześć pól i osobny nagłówek CSRF', async t => {
    const body = {
        serviceId: '4', carId: '1', day: '2030-01-07', time: '09:00',
        description: 'Hałas przy hamowaniu', termsAccepted: '1',
    };
    const data = { orderId: '2501', number: 'MS-2501' };
    const fetch = t.mock.method(globalThis, 'fetch', async () => Response.json({ data }, { status: 201 }));
    const result = await requestJson(path, { method: 'POST', body, csrfToken: 'test' });
    assert.deepEqual(result, { status: 201, data });
    const [url, options] = fetch.mock.calls[0].arguments;
    assert.equal(url, path);
    assert.equal(options.headers['X-CSRF-Token'], 'test');
    assert.deepEqual(JSON.parse(options.body), body);
    assert.equal(fetch.mock.callCount(), 1);
});

test('Konflikt terminu zachowuje błąd godziny bez ponawiania POST', async t => {
    const errors = { time: 'Wybierz inną godzinę.' };
    const fetch = t.mock.method(globalThis, 'fetch', async () =>
        Response.json({ message: 'Konflikt', errors }, { status: 409 }));
    await assert.rejects(requestJson(path, { method: 'POST', csrfToken: 'test', body: {} }),
        { status: 409, errors });
    assert.equal(fetch.mock.callCount(), 1);
});
