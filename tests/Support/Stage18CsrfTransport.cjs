'use strict';

const { createHash } = require('node:crypto');
const BASE = 'http://127.0.0.1:8046';
const FORMS = new Map();
for (const prefix of ['', '/fr']) {
    for (const path of ['/seller/application', '/seller/profile']) {
        FORMS.set(BASE + prefix + path, Object.freeze({ store_name: 'validation-only', status: 'approved' }));
    }
    FORMS.set(BASE + prefix + '/admin/seller/applications/1/decision', Object.freeze({ decision: 'rejected', reason: '' }));
}
const KNOWN = new Set(['INVALID_TARGET', 'INVALID_FORM', 'INVALID_CONTEXT', 'INVALID_COOKIE', 'COOKIE_JAR_CHANGED',
    'CONCURRENT_API', 'TRANSPORT_STOPPED', 'UNEXPECTED_HTTP_STATUS', 'RESPONSE_URL_MISMATCH']);
const codeSet = new Set(['ECONNREFUSED', 'ECONNRESET', 'ETIMEDOUT', 'EPIPE']);
const get = (value, key) => { try { return value?.[key]; } catch { return undefined; } };

function safeTransportError(error, phase) {
    const raw = get(error, 'message'), message = typeof raw === 'string' ? raw : '';
    const first = message.split('\n')[0];
    const refused = /^apiRequestContext\.post: connect ECONNREFUSED 127\.0\.0\.1:(?:9|8046)$/.test(first);
    const timeout = /^apiRequestContext\.post: Timeout \d{1,6}ms exceeded\.$/.test(first);
    const exposed = get(error, 'code'), name = get(error, 'name'), stack = get(error, 'stack');
    const frames = typeof stack === 'string' ? stack.split('\n').slice(1).flatMap(line => {
        const match = /\b(Stage18CsrfTransport(?:Test)?\.cjs|native-proof\.cjs):(\d+):(\d+)\)?$/.exec(line);
        return match ? [{ file: match[1], line: Number(match[2]), column: Number(match[3]) }] : [];
    }).slice(0, 4) : [];
    return Object.freeze({ api: 'Playwright.APIRequestContext.post', phase,
        name: ['Error', 'TypeError', 'TimeoutError'].includes(name) ? name : 'OtherError',
        message: KNOWN.has(message) || refused || timeout ? first : 'UNRECOGNIZED_MESSAGE_REDACTED',
        message_sha256: createHash('sha256').update(message).digest('hex'),
        code: codeSet.has(exposed) ? exposed : refused ? 'ECONNREFUSED' : timeout ? 'TIMEOUT' : null,
        code_source: codeSet.has(exposed) ? 'error_property' : refused || timeout ? 'sanitized_message' : null,
        stack_frames: Object.freeze(frames.map(Object.freeze)),
    });
}

function formFor(url, data) {
    if (typeof url !== 'string' || !FORMS.has(url)) throw new Error('INVALID_TARGET');
    const expected = FORMS.get(url);
    if (!data || Object.getPrototypeOf(data) !== Object.prototype
        || Reflect.ownKeys(data).length !== Object.keys(expected).length
        || !Object.entries(expected).every(([key, value]) => Object.getOwnPropertyDescriptor(data, key)?.value === value)) {
        throw new Error('INVALID_FORM');
    }
    return { ...expected };
}

function cookieJar(cookies) {
    if (!Array.isArray(cookies)) throw new Error('INVALID_COOKIE');
    const ids = new Set();
    const result = cookies.map(cookie => {
        const keys = ['name', 'value', 'domain', 'path', 'expires', 'httpOnly', 'secure', 'sameSite'];
        if (!cookie || Reflect.ownKeys(cookie).some(key => !keys.includes(key))
            || cookie.domain !== '127.0.0.1' || typeof cookie.name !== 'string' || !cookie.name
            || typeof cookie.value !== 'string' || /[\r\n\0;]/.test(cookie.name + cookie.value)
            || typeof cookie.path !== 'string' || !cookie.path.startsWith('/')
            || !Number.isFinite(cookie.expires) || cookie.expires < -1
            || typeof cookie.httpOnly !== 'boolean' || typeof cookie.secure !== 'boolean'
            || !['Strict', 'Lax', 'None'].includes(cookie.sameSite)) throw new Error('INVALID_COOKIE');
        const copy = Object.fromEntries(keys.map(key => [key, cookie[key]]));
        const id = JSON.stringify([copy.name, copy.domain, copy.path]);
        if (ids.has(id)) throw new Error('INVALID_COOKIE');
        ids.add(id); return copy;
    });
    return result.sort((a, b) => cookieId(a).localeCompare(cookieId(b)));
}
const cookieId = cookie => JSON.stringify([cookie.name, cookie.domain, cookie.path]);

function createCsrfTransport({ request, timeoutMs = 5000, sink = () => {} } = {}) {
    if (typeof request?.newContext !== 'function' || typeof sink !== 'function'
        || !Number.isSafeInteger(timeoutMs) || timeoutMs < 25 || timeoutMs > 240000) throw new TypeError('Invalid CSRF transport configuration.');
    let stopped = false, busy = false;
    async function post(context, url, data) {
        let api, response, phase = 'construction', primary, after, before, result, ownsLock = false;
        const cleanup = [];
        try {
            if (stopped) throw new Error('TRANSPORT_STOPPED');
            if (busy) throw new Error('CONCURRENT_API');
            busy = true; ownsLock = true;
            const form = formFor(url, data);
            if (!context || !['cookies', 'clearCookies', 'addCookies'].every(key => typeof context[key] === 'function')) throw new Error('INVALID_CONTEXT');
            phase = 'cookie-snapshot'; before = cookieJar(await context.cookies());
            phase = 'context-create';
            // API bypass grammar matches hostnames. This broader API-only rule is
            // contained by the exact six URL strings and zero redirects above/below.
            // Never apply it to the Chromium launch profile.
            api = await request.newContext({ proxy: { server: 'http://127.0.0.1:9', bypass: '127.0.0.1' },
                storageState: { cookies: structuredClone(before), origins: [] }, timeout: timeoutMs, failOnStatusCode: false,
                ignoreHTTPSErrors: false, maxRedirects: 0 });
            if (stopped) throw new Error('TRANSPORT_STOPPED');
            phase = 'request';
            response = await api.post(url, { form, headers: { Accept: 'application/json',
                'Sec-Fetch-Site': 'cross-site', Origin: 'https://outside.invalid' },
                timeout: timeoutMs, failOnStatusCode: false, maxRedirects: 0, maxRetries: 0 });
            phase = 'response';
            if (response.url() !== url) throw new Error('RESPONSE_URL_MISMATCH');
            if (response.status() !== 419) throw new Error('UNEXPECTED_HTTP_STATUS');
            phase = 'cookie-result';
            const storage = await api.storageState();
            if (!Array.isArray(storage.origins) || storage.origins.length) throw new Error('INVALID_COOKIE');
            after = cookieJar(storage.cookies);
        } catch (error) { primary = safeTransportError(error, phase); }
        // Always attempt both disposals. Do not sync browser cookies if either fails.
        for (const [object, label] of [[response, 'response-dispose'], [api, 'api-dispose']]) {
            if (object) try { await object.dispose(); } catch (error) { cleanup.push(safeTransportError(error, label)); }
        }
        if (!primary && !cleanup.length) {
            try {
                phase = 'cookie-sync';
                if (stopped) throw new Error('TRANSPORT_STOPPED');
                if (JSON.stringify(cookieJar(await context.cookies())) !== JSON.stringify(before)) throw new Error('COOKIE_JAR_CHANGED');
                const remaining = new Set(after.map(cookieId));
                for (const cookie of before) if (!remaining.has(cookieId(cookie))) {
                    await context.clearCookies({ name: cookie.name, domain: cookie.domain, path: cookie.path });
                }
                if (after.length) await context.addCookies(after);
                result = Object.freeze({ status: 'PASS', http_status: 419, attempts: 1, redirects_followed: 0,
                    cookie_snapshot_count: before.length, cookie_result_count: after.length, timeout_ms: timeoutMs });
            } catch (error) { primary = safeTransportError(error, phase); }
        }
        if (ownsLock) busy = false;
        if (primary || cleanup.length) {
            stopped = true;
            const failure = new Error('CSRF_TRANSPORT_STOP');
            failure.evidence = Object.freeze({ status: 'STOP', error: primary || cleanup[0], cleanup_errors: Object.freeze(cleanup) });
            try { sink(failure.evidence); } catch (error) {
                failure.evidence = Object.freeze({ ...failure.evidence, receipt_error: safeTransportError(error, 'receipt') });
            }
            throw failure;
        }
        try { sink(result); } catch (error) { stopped = true; const failure = new Error('CSRF_TRANSPORT_STOP');
            failure.evidence = Object.freeze({ status: 'STOP', error: safeTransportError(error, 'receipt'), cleanup_errors: Object.freeze([]) }); throw failure; }
        return 419;
    }
    return Object.freeze({ post });
}

module.exports = Object.freeze({ BASE, createCsrfTransport, safeTransportError });
