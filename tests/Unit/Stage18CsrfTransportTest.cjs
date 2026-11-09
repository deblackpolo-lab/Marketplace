'use strict';

// Node built-ins and mock objects only. No browser, server, application or DB.
// Native delivery/cookie behavior requires the coordinator's separate receipts.
const { test, after } = require('node:test');
const assert = require('node:assert/strict');
const { createHash } = require('node:crypto');
const { BASE, createCsrfTransport, safeTransportError } = require('../Support/Stage18CsrfTransport.cjs');

let assertions = 0;
const eq = (actual, expected) => { assertions++; assert.deepEqual(actual, expected); };
const ok = value => { assertions++; assert.ok(value); };
const throws = (fn, message) => { assertions++; assert.throws(fn, { message }); };
const copy = value => JSON.parse(JSON.stringify(value));
const hash = value => createHash('sha256').update(value).digest('hex');
const deferred = () => { let resolve, reject; const promise = new Promise((yes, no) => { resolve = yes; reject = no; }); return { promise, resolve, reject }; };
const FORM = Object.freeze({ store_name: 'validation-only', status: 'approved' });
const DECISION = Object.freeze({ decision: 'rejected', reason: '' });
const URL = BASE + '/seller/application';
const PRIVATE = 'fictional-private-cookie-header-password-sentinel';
const cookie = (changes = {}) => ({ name: 'synthetic_session', value: PRIVATE, domain: '127.0.0.1',
    path: '/', expires: -1, httpOnly: true, secure: false, sameSite: 'Lax', ...changes });
const id = row => JSON.stringify([row.name, row.domain, row.path]);
after(() => process.stdout.write('Stage18 pure CSRF transport assertions: ' + assertions + '\n'));

function fixture(options = {}) {
    const events = [], receipts = [], calls = [];
    const fx = { events, receipts, calls, jar: copy(options.before || [cookie()]), cookieReads: 0 };
    const context = {
        cookies: async () => {
            events.push('browser.cookies'); fx.cookieReads++;
            if (options.cookies) return options.cookies(fx);
            return copy(fx.jar);
        },
        clearCookies: async filter => {
            events.push(['browser.clearCookies', copy(filter)]);
            if (options.clearCookies) await options.clearCookies(filter, fx);
            fx.jar = fx.jar.filter(row => !['name', 'domain', 'path'].every(key => row[key] === filter[key]));
        },
        addCookies: async rows => {
            events.push(['browser.addCookies', copy(rows)]);
            if (options.addCookies) await options.addCookies(rows, fx);
            const ids = new Set(rows.map(id));
            fx.jar = [...fx.jar.filter(row => !ids.has(id(row))), ...copy(rows)];
        },
        request: { post: () => { throw new Error('Browser-associated API must not be called.'); } },
    };
    const response = {
        url: () => { events.push('response.url'); return Object.hasOwn(options, 'url') ? options.url : fx.target; },
        status: () => { events.push('response.status'); return Object.hasOwn(options, 'status') ? options.status : 419; },
        dispose: async () => { events.push('response.dispose'); if (options.responseDispose) await options.responseDispose(fx); },
    };
    const api = {
        post: async (url, settings) => {
            events.push('api.post'); calls.push({ url, settings }); fx.target = url;
            if (options.post) return options.post(url, settings, fx);
            return response;
        },
        storageState: async () => {
            events.push('api.storageState');
            if (options.storageState) return options.storageState(fx);
            return { cookies: copy(Object.hasOwn(options, 'after') ? options.after : fx.created.storageState.cookies), origins: [] };
        },
        dispose: async () => { events.push('api.dispose'); if (options.apiDispose) await options.apiDispose(fx); },
    };
    const request = { newContext: async settings => {
        events.push('request.newContext'); fx.created = settings;
        if (options.newContext) return options.newContext(settings, fx);
        return api;
    } };
    const sink = evidence => {
        events.push('sink'); receipts.push(evidence);
        if (options.sink) options.sink(evidence, fx);
    };
    Object.assign(fx, { context, response, api, request, sink });
    fx.transport = createCsrfTransport({ request, sink, ...(options.timeoutMs ? { timeoutMs: options.timeoutMs } : {}) });
    return fx;
}

async function stop(fn, inspect = () => {}) {
    assertions++;
    await assert.rejects(fn, error => {
        eq(error.message, 'CSRF_TRANSPORT_STOP'); eq(error.evidence.status, 'STOP');
        ok(Object.isFrozen(error.evidence)); ok(Object.isFrozen(error.evidence.error));
        ok(Object.isFrozen(error.evidence.cleanup_errors));
        eq(JSON.stringify(error.evidence).includes(PRIVATE), false);
        inspect(error.evidence); return true;
    });
}
const noSync = fx => eq(fx.events.some(event => Array.isArray(event) && /^browser\.(?:clear|add)Cookies$/.test(event[0])), false);

for (const prefix of ['', '/fr']) for (const [path, data] of [
    ['/seller/application', FORM], ['/seller/profile', FORM], ['/admin/seller/applications/1/decision', DECISION],
]) test('only an exact allowed ' + prefix + path + ' sends one fixed negative POST', async () => {
    const fx = fixture(), url = BASE + prefix + path;
    eq(await fx.transport.post(fx.context, url, data), 419);
    eq(fx.calls, [{ url, settings: { form: data, headers: { Accept: 'application/json',
        'Sec-Fetch-Site': 'cross-site', Origin: 'https://outside.invalid' }, timeout: 5000,
        failOnStatusCode: false, maxRedirects: 0, maxRetries: 0 } }]);
    eq(fx.created, { proxy: { server: 'http://127.0.0.1:9', bypass: '127.0.0.1' },
        storageState: { cookies: [cookie()], origins: [] }, timeout: 5000,
        failOnStatusCode: false, ignoreHTTPSErrors: false, maxRedirects: 0 });
    ok(fx.calls[0].settings.form !== data);
    eq(fx.events.filter(event => event === 'api.post').length, 1);
    eq(fx.events.filter(event => event === 'response.dispose').length, 1);
    eq(fx.events.filter(event => event === 'api.dispose').length, 1);
    eq(fx.receipts, [{ status: 'PASS', http_status: 419, attempts: 1, redirects_followed: 0,
        cookie_snapshot_count: 1, cookie_result_count: 1, timeout_ms: 5000 }]);
    ok(Object.isFrozen(fx.receipts[0]));
    eq(JSON.stringify(fx.receipts).includes(PRIVATE), false);
});

for (const [label, url] of [
    ['foreign origin', 'https://outside.invalid/seller/application'], ['alternate port', 'http://127.0.0.1:8047/seller/application'],
    ['localhost alias', 'http://localhost:8046/seller/application'], ['IPv6 alias', 'http://[::1]:8046/seller/application'],
    ['numeric host alias', 'http://2130706433:8046/seller/application'], ['HTTPS', 'https://127.0.0.1:8046/seller/application'],
    ['query', URL + '?secret=' + PRIVATE], ['fragment', URL + '#' + PRIVATE],
    ['credentials', 'http://' + PRIVATE + '@127.0.0.1:8046/seller/application'],
    ['English redirect alias', BASE + '/en/seller/application'], ['trailing slash', URL + '/'],
    ['dot segment', BASE + '/x/../seller/application'], ['encoded path', BASE + '/seller/%61pplication'],
    ['unapproved admin identity', BASE + '/admin/seller/applications/2/decision'], ['unapproved action', BASE + '/admin/seller/applications/1/suspend'],
    ['URL object', new globalThis.URL(URL)], ['missing target', undefined],
]) test('rejects ' + label + ' before cookies, context construction or delivery', async () => {
    const fx = fixture();
    await stop(() => fx.transport.post(fx.context, url, FORM), evidence => {
        eq(evidence.error.phase, 'construction'); eq(evidence.error.message, 'INVALID_TARGET');
    });
    eq(fx.events, ['sink']); eq(fx.calls.length, 0); noSync(fx);
    await stop(() => fx.transport.post(fx.context, URL, FORM), evidence => eq(evidence.error.message, 'TRANSPORT_STOPPED'));
    eq(fx.calls.length, 0);
});

const getterForm = Object.defineProperty({ status: 'approved' }, 'store_name', { enumerable: true,
    get() { throw new Error(PRIVATE); } });
for (const [label, data] of [
    ['missing data', undefined], ['empty object', {}], ['array', []], ['null prototype', Object.assign(Object.create(null), FORM)],
    ['extra forged identity', { ...FORM, client_id: '1' }], ['wrong token outside scope', { ...FORM, _token: PRIVATE }],
    ['authorization-like extra', { ...FORM, Authorization: PRIVATE }], ['changed store', { ...FORM, store_name: PRIVATE }],
    ['changed state', { ...FORM, status: 'rejected' }], ['accessor instead of value', getterForm],
    ['symbol extra', { ...FORM, [Symbol('private')]: PRIVATE }], ['inherited values', Object.create(FORM)],
    ['wrong route form', DECISION],
]) test('rejects ' + label + ' before dispatch without reading an accessor', async () => {
    const fx = fixture();
    await stop(() => fx.transport.post(fx.context, URL, data), evidence => eq(evidence.error.message, 'INVALID_FORM'));
    eq(fx.events, ['sink']); eq(fx.calls.length, 0); noSync(fx);
});

test('copies the validated form before the first asynchronous boundary', async () => {
    const entered = deferred(), release = deferred(), data = { ...FORM };
    const fx = fixture({ cookies: async state => { if (state.cookieReads === 1) { entered.resolve(); await release.promise; } return copy(state.jar); } });
    const pending = fx.transport.post(fx.context, URL, data); await entered.promise;
    data.store_name = PRIVATE; data._token = PRIVATE;
    release.resolve(); eq(await pending, 419); eq(fx.calls[0].settings.form, FORM);
});

for (const value of [undefined, null, {}, { cookies() {} }, { cookies() {}, clearCookies() {} }]) {
    test('invalid browser context cannot allocate an API context: ' + String(value), async () => {
        const fx = fixture();
        await stop(() => fx.transport.post(value, URL, FORM), evidence => eq(evidence.error.message, 'INVALID_CONTEXT'));
        eq(fx.events, ['sink']); eq(fx.calls.length, 0);
    });
}

for (const timeoutMs of [25, 37, 5000, 240000]) test('uses explicit finite timeout ' + timeoutMs + ' at construction and dispatch', async () => {
    const fx = fixture({ timeoutMs }); eq(await fx.transport.post(fx.context, URL, FORM), 419);
    eq(fx.created.timeout, timeoutMs); eq(fx.calls[0].settings.timeout, timeoutMs); eq(fx.receipts[0].timeout_ms, timeoutMs);
});
for (const timeoutMs of [0, -1, 24, 240001, 1.5, Infinity, NaN, '5000', null]) test('invalid timeout cannot construct a transport: ' + String(timeoutMs), () => {
    throws(() => createCsrfTransport({ request: { newContext() {} }, timeoutMs }), 'Invalid CSRF transport configuration.');
});
for (const settings of [undefined, {}, { request: {} }, { request: { newContext: 1 } },
    { request: { newContext() {} }, sink: null }]) test('rejects malformed transport configuration', () => {
    throws(() => createCsrfTransport(settings), 'Invalid CSRF transport configuration.');
});

test('snapshot seeds all allowed-host cookie paths with all attributes and no local storage', async () => {
    const rows = [cookie({ name: 'same', path: '/fr', secure: true, sameSite: 'Strict', expires: 2000000000 }),
        cookie({ name: 'same', path: '/', httpOnly: false, sameSite: 'None' }), cookie({ name: 'second', path: '/seller/profile' })];
    const fx = fixture({ before: rows }); eq(await fx.transport.post(fx.context, URL, FORM), 419);
    eq(new Set(fx.created.storageState.cookies.map(id)), new Set(rows.map(id)));
    for (const row of rows) eq(fx.created.storageState.cookies.find(item => id(item) === id(row)), row);
    eq(fx.created.storageState.origins, []); ok(fx.created.storageState.cookies !== fx.jar);
    eq(JSON.stringify(fx.receipts).includes(PRIVATE), false);
});

test('successful 419 synchronizes scoped deletion, replacement and new cookies only after both disposals', async () => {
    const root = cookie({ name: 'same', path: '/' }), nested = cookie({ name: 'same', path: '/fr' });
    const replacement = cookie({ name: 'same', path: '/fr', value: 'fictional-replacement', httpOnly: false, sameSite: 'Strict' });
    const added = cookie({ name: 'new', path: '/seller', value: 'fictional-new' });
    const fx = fixture({ before: [root, nested], after: [replacement, added] });
    eq(await fx.transport.post(fx.context, URL, FORM), 419);
    eq(fx.events.filter(Array.isArray).map(event => event[0]), ['browser.clearCookies', 'browser.addCookies']);
    eq(fx.events.find(event => Array.isArray(event) && event[0] === 'browser.clearCookies')[1],
        { name: root.name, domain: root.domain, path: root.path });
    eq(new Set(fx.jar.map(id)), new Set([id(replacement), id(added)]));
    eq(fx.jar.find(row => id(row) === id(replacement)), replacement);
    const responseIndex = fx.events.indexOf('response.dispose'), apiIndex = fx.events.indexOf('api.dispose');
    const syncIndex = fx.events.findIndex(event => Array.isArray(event));
    ok(responseIndex < apiIndex && apiIndex < syncIndex);
    eq(fx.receipts[0].cookie_snapshot_count, 2); eq(fx.receipts[0].cookie_result_count, 2);
});

test('an empty final API jar clears exact cookie scopes without adding an empty jar', async () => {
    const fx = fixture({ before: [cookie(), cookie({ path: '/fr' })], after: [] });
    eq(await fx.transport.post(fx.context, URL, FORM), 419); eq(fx.jar, []);
    eq(fx.events.filter(Array.isArray).map(event => event[0]), ['browser.clearCookies', 'browser.clearCookies']);
});

test('an empty browser jar remains a valid explicit snapshot and receives newly issued allowed cookies', async () => {
    const fx = fixture({ before: [], after: [cookie()] });
    eq(await fx.transport.post(fx.context, URL, FORM), 419);
    eq(fx.created.storageState, { cookies: [], origins: [] }); eq(fx.jar, [cookie()]);
});

test('sequential calls snapshot their own browser contexts rather than reusing a cookie jar', async () => {
    const fx = fixture(), other = fixture({ before: [cookie({ value: 'fictional-isolated-second-context' })] });
    eq(await fx.transport.post(fx.context, URL, FORM), 419);
    eq(await fx.transport.post(other.context, BASE + '/fr/seller/profile', FORM), 419);
    eq(fx.calls.length, 2); eq(fx.calls[1].settings.form, FORM);
    eq(fx.created.storageState.cookies[0].value, 'fictional-isolated-second-context');
    eq(fx.jar[0].value, PRIVATE); eq(other.jar[0].value, 'fictional-isolated-second-context');
    eq(other.calls.length, 0); eq(JSON.stringify(fx.receipts).includes('fictional-isolated-second-context'), false);
});

test('API seed mutation cannot rewrite the original browser snapshot used for the concurrent-change check', async () => {
    const fx = fixture({ newContext: (settings, state) => {
        settings.storageState.cookies[0].value = 'fictional-api-normalized-cookie';
        return state.api;
    } });
    eq(await fx.transport.post(fx.context, URL, FORM), 419);
    eq(fx.jar[0].value, 'fictional-api-normalized-cookie');
    eq(fx.receipts[0].status, 'PASS');
});

for (const [label, rows] of [
    ['non-array jar', {}], ['foreign host', [cookie({ domain: 'outside.invalid' })]],
    ['host suffix', [cookie({ domain: '127.0.0.1.outside.invalid' })]], ['leading-dot host', [cookie({ domain: '.127.0.0.1' })]],
    ['duplicate exact scope', [cookie(), cookie()]], ['partition field', [cookie({ partitionKey: 'https://outside.invalid' })]],
    ['extra field', [cookie({ authorization: PRIVATE })]], ['missing name', [cookie({ name: '' })]],
    ['invalid value type', [cookie({ value: null })]], ['name newline', [cookie({ name: 'bad\nname' })]],
    ['value carriage return', [cookie({ value: 'bad\rvalue' })]], ['value nul', [cookie({ value: 'bad\0value' })]],
    ['value semicolon', [cookie({ value: 'bad;value' })]], ['nonabsolute path', [cookie({ path: 'fr' })]],
    ['invalid expiry', [cookie({ expires: -2 })]], ['invalid secure type', [cookie({ secure: 'false' })]],
    ['invalid httpOnly type', [cookie({ httpOnly: 1 })]], ['invalid sameSite', [cookie({ sameSite: 'lax' })]],
]) for (const phase of ['snapshot', 'result']) test('rejects ' + label + ' in cookie ' + phase + ' without browser synchronization', async () => {
    const fx = fixture(phase === 'snapshot' ? { cookies: () => rows } : { storageState: () => ({ cookies: rows, origins: [] }) });
    await stop(() => fx.transport.post(fx.context, URL, FORM), evidence => {
        eq(evidence.error.phase, phase === 'snapshot' ? 'cookie-snapshot' : 'cookie-result');
        eq(evidence.error.message, 'INVALID_COOKIE');
    });
    eq(fx.calls.length, phase === 'snapshot' ? 0 : 1); noSync(fx);
    eq(fx.events.includes('api.dispose'), phase === 'result');
});

test('cookie getter exceptions are redacted and prevent any API context', async () => {
    const bad = cookie(); Object.defineProperty(bad, 'value', { get() { throw new Error(PRIVATE); } });
    const fx = fixture({ cookies: () => [bad] });
    await stop(() => fx.transport.post(fx.context, URL, FORM), evidence => {
        eq(evidence.error.phase, 'cookie-snapshot'); eq(evidence.error.message, 'UNRECOGNIZED_MESSAGE_REDACTED');
        eq(evidence.error.message_sha256, hash(PRIVATE));
    });
    eq(fx.calls.length, 0); eq(fx.events.includes('request.newContext'), false); noSync(fx);
});

for (const storage of [{ cookies: [], origins: [{}] }, { cookies: [], origins: null }, {}, null]) test('invalid final storage state cannot synchronize browser cookies', async () => {
    const fx = fixture({ storageState: () => storage });
    await stop(() => fx.transport.post(fx.context, URL, FORM), evidence => eq(evidence.error.phase, 'cookie-result'));
    noSync(fx); eq(fx.events.filter(event => event === 'response.dispose').length, 1); eq(fx.events.filter(event => event === 'api.dispose').length, 1);
});

for (const status of [200, 302, 301, 303, 307, 308, 401, 403, 422, 429, 500, undefined]) test('HTTP ' + String(status) + ' is fatal and cannot be treated as the expected 419', async () => {
    const fx = fixture({ status });
    await stop(() => fx.transport.post(fx.context, URL, FORM), evidence => eq(evidence.error.message, 'UNEXPECTED_HTTP_STATUS'));
    eq(fx.calls.length, 1); noSync(fx); eq(fx.events.includes('api.storageState'), false);
    eq(fx.events.filter(event => event === 'response.dispose').length, 1); eq(fx.events.filter(event => event === 'api.dispose').length, 1);
    await stop(() => fx.transport.post(fx.context, URL, FORM)); eq(fx.calls.length, 1);
});

for (const url of ['https://outside.invalid/' + PRIVATE, BASE + '/client', URL + '?private=' + PRIVATE]) test('mismatching final URL rejects even a returned 419 without following a redirect', async () => {
    const fx = fixture({ url });
    await stop(() => fx.transport.post(fx.context, URL, FORM), evidence => eq(evidence.error.message, 'RESPONSE_URL_MISMATCH'));
    eq(fx.calls.length, 1); eq(fx.calls[0].settings.maxRedirects, 0); noSync(fx);
    eq(fx.events.includes('api.storageState'), false);
});

for (const [label, error, expectedMessage, expectedCode] of [
    ['dead proxy refused', new Error('apiRequestContext.post: connect ECONNREFUSED 127.0.0.1:9\nCall log:\nCookie: ' + PRIVATE), 'apiRequestContext.post: connect ECONNREFUSED 127.0.0.1:9', 'ECONNREFUSED'],
    ['endpoint refused', new Error('apiRequestContext.post: connect ECONNREFUSED 127.0.0.1:8046'), 'apiRequestContext.post: connect ECONNREFUSED 127.0.0.1:8046', 'ECONNREFUSED'],
    ['timeout', Object.assign(new Error('apiRequestContext.post: Timeout 5000ms exceeded.\n' + PRIVATE), { name: 'TimeoutError' }), 'apiRequestContext.post: Timeout 5000ms exceeded.', 'TIMEOUT'],
    ['connection reset', Object.assign(new Error(PRIVATE), { code: 'ECONNRESET' }), 'UNRECOGNIZED_MESSAGE_REDACTED', 'ECONNRESET'],
    ['unknown', new Error(PRIVATE), 'UNRECOGNIZED_MESSAGE_REDACTED', null],
]) test(label + ' stops after one dispatch, disposes context and blocks every later call', async () => {
    const fx = fixture({ post: () => { throw error; } });
    await stop(() => fx.transport.post(fx.context, URL, FORM), evidence => {
        eq(evidence.error.phase, 'request'); eq(evidence.error.message, expectedMessage); eq(evidence.error.code, expectedCode);
        eq(evidence.error.message_sha256, hash(error.message));
    });
    eq(fx.calls.length, 1); eq(fx.events.filter(event => event === 'api.dispose').length, 1); noSync(fx);
    await stop(() => fx.transport.post(fx.context, URL, FORM)); eq(fx.calls.length, 1);
});

test('API construction failure is distinguished from a dispatched transport failure', async () => {
    const fx = fixture({ newContext: () => { throw new Error(PRIVATE); } });
    await stop(() => fx.transport.post(fx.context, URL, FORM), evidence => eq(evidence.error.phase, 'context-create'));
    eq(fx.calls.length, 0); eq(fx.events.includes('api.dispose'), false); noSync(fx);
});

test('throwing browser method accessor is a safe predispatch construction failure', async () => {
    const fx = fixture(), context = Object.defineProperty({}, 'cookies', { get() { throw new Error(PRIVATE); } });
    await stop(() => fx.transport.post(context, URL, FORM), evidence => {
        eq(evidence.error.phase, 'construction'); eq(evidence.error.message_sha256, hash(PRIVATE));
    });
    eq(fx.calls.length, 0); eq(fx.events, ['sink']);
});

test('final API cookie snapshot failure still disposes both resources and never changes the browser jar', async () => {
    const fx = fixture({ storageState: () => { throw new Error(PRIVATE); } });
    await stop(() => fx.transport.post(fx.context, URL, FORM), evidence => eq(evidence.error.phase, 'cookie-result'));
    eq(fx.events.includes('response.dispose'), true); eq(fx.events.includes('api.dispose'), true);
    noSync(fx); eq(fx.jar, [cookie()]);
});

for (const returned of [null, {}, { status() { return 419; } }]) test('malformed API response is fatal without a retry', async () => {
    const fx = fixture({ post: () => returned });
    await stop(() => fx.transport.post(fx.context, URL, FORM), evidence => eq(evidence.error.phase, 'response'));
    eq(fx.calls.length, 1); noSync(fx); eq(fx.events.includes('api.dispose'), true);
});

for (const method of ['url', 'status']) test('throwing response ' + method + ' is redacted and both resources close', async () => {
    const fx = fixture(); fx.response[method] = () => { throw new Error(PRIVATE); };
    await stop(() => fx.transport.post(fx.context, URL, FORM), evidence => eq(evidence.error.message_sha256, hash(PRIVATE)));
    eq(fx.events.includes('response.dispose'), true); eq(fx.events.includes('api.dispose'), true); noSync(fx);
});

for (const failing of ['responseDispose', 'apiDispose']) test(failing + ' failure prevents browser sync and preserves cleanup phase', async () => {
    const fx = fixture({ [failing]: () => { throw new Error(PRIVATE); }, after: [] });
    await stop(() => fx.transport.post(fx.context, URL, FORM), evidence => {
        eq(evidence.error.phase, failing === 'responseDispose' ? 'response-dispose' : 'api-dispose');
        eq(evidence.cleanup_errors.length, 1);
    });
    noSync(fx); eq(fx.events.filter(event => event === 'response.dispose').length, 1); eq(fx.events.filter(event => event === 'api.dispose').length, 1);
});

test('primary validation failure survives two independent cleanup failures', async () => {
    const fx = fixture({ status: 302, responseDispose: () => { throw new Error(PRIVATE); }, apiDispose: () => { throw new Error(PRIVATE); } });
    await stop(() => fx.transport.post(fx.context, URL, FORM), evidence => {
        eq(evidence.error.message, 'UNEXPECTED_HTTP_STATUS');
        eq(evidence.cleanup_errors.map(error => error.phase), ['response-dispose', 'api-dispose']);
        ok(evidence.cleanup_errors.every(Object.isFrozen));
    });
    noSync(fx);
});

test('cleanup promises are awaited before synchronization without timing sleeps', async () => {
    const responseEntered = deferred(), responseRelease = deferred(), apiEntered = deferred(), apiRelease = deferred();
    const fx = fixture({ responseDispose: async () => { responseEntered.resolve(); await responseRelease.promise; },
        apiDispose: async () => { apiEntered.resolve(); await apiRelease.promise; } });
    const pending = fx.transport.post(fx.context, URL, FORM);
    await responseEntered.promise; noSync(fx); eq(fx.events.includes('api.dispose'), false); eq(fx.receipts.length, 0);
    responseRelease.resolve(); await apiEntered.promise; noSync(fx); eq(fx.receipts.length, 0);
    apiRelease.resolve(); eq(await pending, 419); eq(fx.receipts.length, 1);
});

test('concurrent browser-jar mutation prevents synchronization after API cleanup', async () => {
    const fx = fixture({ cookies: state => state.cookieReads === 1 ? copy(state.jar) : [cookie({ value: 'fictional-concurrent-new-value' })] });
    await stop(() => fx.transport.post(fx.context, URL, FORM), evidence => {
        eq(evidence.error.phase, 'cookie-sync'); eq(evidence.error.message, 'COOKIE_JAR_CHANGED');
    });
    noSync(fx); eq(fx.events.includes('api.dispose'), true);
});

test('cookie order changes alone do not look like a concurrent mutation', async () => {
    const rows = [cookie({ name: 'a' }), cookie({ name: 'z' })];
    const fx = fixture({ before: rows, cookies: state => state.cookieReads === 1 ? copy(rows) : copy(rows).reverse() });
    eq(await fx.transport.post(fx.context, URL, FORM), 419);
});

for (const operation of ['clearCookies', 'addCookies']) test('browser ' + operation + ' failure stops without retry or pretending atomic cookie sync', async () => {
    const fx = fixture({ after: [cookie({ name: 'replacement' })], [operation]: () => { throw new Error(PRIVATE); } });
    await stop(() => fx.transport.post(fx.context, URL, FORM), evidence => eq(evidence.error.phase, 'cookie-sync'));
    eq(fx.calls.length, 1); eq(fx.events.includes('api.dispose'), true);
    eq(fx.receipts.some(receipt => receipt.status === 'PASS'), false);
    if (operation === 'addCookies') eq(fx.jar, []); // Removal already succeeded; synchronization is not atomic.
});

test('overlapping calls latch fatal across contexts and prevent the first call from dispatching after allocation', async () => {
    const entered = deferred(), release = deferred();
    const fx = fixture({ newContext: async () => { entered.resolve(); await release.promise; return fx.api; } });
    const other = fixture();
    const first = fx.transport.post(fx.context, URL, FORM); const observedFirst = stop(() => first, evidence => eq(evidence.error.message, 'TRANSPORT_STOPPED'));
    await entered.promise;
    await stop(() => fx.transport.post(other.context, URL, FORM), evidence => eq(evidence.error.message, 'CONCURRENT_API'));
    await stop(() => fx.transport.post(other.context, URL, FORM), evidence => eq(evidence.error.message, 'TRANSPORT_STOPPED'));
    release.resolve(); await observedFirst;
    eq(fx.calls.length, 0); eq(other.calls.length, 0); noSync(fx); noSync(other);
    eq(fx.events.filter(event => event === 'api.dispose').length, 1);
});

test('concurrent rejection while a request is in flight prevents later successful response synchronization', async () => {
    const entered = deferred(), release = deferred();
    const fx = fixture({ post: async (url, settings, state) => { entered.resolve(); await release.promise; return state.response; }, after: [] });
    const first = fx.transport.post(fx.context, URL, FORM);
    const observedFirst = stop(() => first, evidence => eq(evidence.error.message, 'TRANSPORT_STOPPED'));
    await entered.promise;
    await stop(() => fx.transport.post(fx.context, URL, FORM), evidence => eq(evidence.error.message, 'CONCURRENT_API'));
    release.resolve(); await observedFirst;
    eq(fx.calls.length, 1); noSync(fx); eq(fx.jar, [cookie()]);
    eq(fx.events.filter(event => event === 'response.dispose').length, 1);
    eq(fx.events.filter(event => event === 'api.dispose').length, 1);
});

test('sink rejection cannot replace the primary transport failure or trigger retry', async () => {
    const fx = fixture({ post: () => { throw new Error('apiRequestContext.post: connect ECONNREFUSED 127.0.0.1:9'); },
        sink: () => { throw new Error(PRIVATE); } });
    await stop(() => fx.transport.post(fx.context, URL, FORM), evidence => {
        eq(evidence.error.phase, 'request'); eq(evidence.error.code, 'ECONNREFUSED');
        eq(evidence.receipt_error.phase, 'receipt');
        eq(evidence.receipt_error.message, 'UNRECOGNIZED_MESSAGE_REDACTED');
        eq(evidence.receipt_error.message_sha256, hash(PRIVATE));
        ok(Object.isFrozen(evidence.receipt_error));
    });
    eq(fx.calls.length, 1); eq(fx.receipts.length, 1); noSync(fx);
});

test('failed success receipt is fatal after cookie synchronization and blocks future requests', async () => {
    const fx = fixture({ sink: () => { throw new Error(PRIVATE); } });
    await stop(() => fx.transport.post(fx.context, URL, FORM), evidence => eq(evidence.error.phase, 'receipt'));
    eq(fx.calls.length, 1); eq(fx.events.some(Array.isArray), true);
    await stop(() => fx.transport.post(fx.context, URL, FORM)); eq(fx.calls.length, 1);
});

test('safe diagnostics retain only allowlisted names/codes/messages and basename frames', () => {
    const error = Object.assign(new Error(PRIVATE), { name: PRIVATE, code: PRIVATE, cookie: PRIVATE,
        headers: { Authorization: PRIVATE }, body: PRIVATE,
        stack: 'Error: ' + PRIVATE + '\n    at privateFunction (C:\\private\\' + PRIVATE + '\\Stage18CsrfTransport.cjs:42:7)\n    at ' + PRIVATE + ' (C:\\private\\arbitrary.cjs:1:2)' });
    const result = safeTransportError(error, 'request');
    eq(result, { api: 'Playwright.APIRequestContext.post', phase: 'request', name: 'OtherError',
        message: 'UNRECOGNIZED_MESSAGE_REDACTED', message_sha256: hash(PRIVATE), code: null, code_source: null,
        stack_frames: [{ file: 'Stage18CsrfTransport.cjs', line: 42, column: 7 }] });
    eq(JSON.stringify(result).includes(PRIVATE), false); ok(Object.isFrozen(result));
    ok(Object.isFrozen(result.stack_frames)); ok(Object.isFrozen(result.stack_frames[0]));
});

for (const message of ['INVALID_TARGET ' + PRIVATE, 'apiRequestContext.post: connect ECONNREFUSED 127.0.0.1:9 ' + PRIVATE,
    'apiRequestContext.post: connect ECONNREFUSED outside.invalid:9', 'apiRequestContext.post: Timeout 5000ms exceeded. ' + PRIVATE]) {
    test('near-match transport message is not allowlisted', () => {
        const result = safeTransportError(new Error(message), 'request');
        eq(result.message, 'UNRECOGNIZED_MESSAGE_REDACTED'); eq(result.message_sha256, hash(message));
        eq(result.code, null); eq(JSON.stringify(result).includes(PRIVATE), false);
    });
}

for (const value of [undefined, null, PRIVATE, { message: 7 }, { message: {} }]) test('opaque diagnostic values remain safe without stringification', () => {
    const result = safeTransportError(value, 'request');
    eq(result.message, 'UNRECOGNIZED_MESSAGE_REDACTED'); eq(result.message_sha256, hash('')); eq(result.code, null);
    eq(JSON.stringify(result).includes(PRIVATE), false);
});

test('diagnostic getters cannot throw, disclose secrets or mask the failure', () => {
    const error = {};
    for (const key of ['message', 'name', 'code', 'stack']) Object.defineProperty(error, key, { get() { throw new Error(PRIVATE); } });
    const result = safeTransportError(error, 'request');
    eq(result.message, 'UNRECOGNIZED_MESSAGE_REDACTED'); eq(result.message_sha256, hash(''));
    eq(result.name, 'OtherError'); eq(result.code, null); eq(result.stack_frames, []);
    eq(JSON.stringify(result).includes(PRIVATE), false);
});

for (const code of ['ECONNREFUSED', 'ECONNRESET', 'ETIMEDOUT', 'EPIPE']) test('exact safe error code ' + code + ' preserves provenance without arbitrary message text', () => {
    const result = safeTransportError(Object.assign(new Error(PRIVATE), { code }), 'request');
    eq(result.code, code); eq(result.code_source, 'error_property'); eq(result.message, 'UNRECOGNIZED_MESSAGE_REDACTED');
});
