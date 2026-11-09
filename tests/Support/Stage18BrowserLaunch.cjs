'use strict';

// Test tooling only. Command-line attestation does not prove network isolation;
// redirect denial must also pass an independent native-browser control.
const { createHash } = require('node:crypto');
const COMMAND = 'Browser.getBrowserCommandLine';
const PROXY = '--proxy-server=http://127.0.0.1:9';
const BYPASS = '--proxy-bypass-list=<-loopback>;127.0.0.1:8046';

function createLaunchProfile() {
    return Object.freeze({
        headless: true,
        chromiumSandbox: true,
        args: Object.freeze(['--enable-automation']),
        proxy: Object.freeze({ server: 'http://127.0.0.1:9', bypass: '<-loopback>,127.0.0.1:8046' }),
    });
}

function validateBrowserArguments(response) {
    if (!response || !Array.isArray(response.arguments) || response.arguments.length === 0
        || !Array.from(response.arguments).every(value => typeof value === 'string' && value.trim().length > 0)) {
        throw new Error('MALFORMED_COMMAND_LINE');
    }
    const args = response.arguments;
    const exact = flag => args.filter(value => value === flag).length === 1;
    if (!exact('--enable-automation')) throw new Error('MISSING_OR_DUPLICATE_AUTOMATION');
    const proxyArgs = args.filter(value => /^--(?:proxy-|no-proxy-server|host-resolver-rules)/.test(value));
    if (proxyArgs.length !== 2 || !exact(PROXY) || !exact(BYPASS)) throw new Error('INVALID_PROXY_BOUNDARY');
    // Keep the reviewed installed default feature list; reject security overrides.
    if (args.some(value => /^--(?:no-sandbox|disable-web-security|ignore-certificate-errors)(?:=|$)/.test(value)
        || /^--disable-features=.*(?:OutOfBlinkCors|IsolateOrigins|site-per-process)/i.test(value))) {
        throw new Error('WEAKENED_BROWSER_SECURITY');
    }
    return Object.freeze({ automation: true, proxy_flags: Object.freeze([PROXY, BYPASS]), argument_count: args.length });
}

function safeProtocolError(error, phase) {
    const message = typeof error?.message === 'string' ? error.message : '';
    const known = new Set([
        'cdpSession.send: Protocol error (Browser.getBrowserCommandLine): Command line not returned because --enable-automation not set.',
        'cdpSession.send: Protocol error (Browser.getBrowserCommandLine): \'Browser.getBrowserCommandLine\' wasn\'t found',
        'cdpSession.send: Target page, context or browser has been closed',
        'MALFORMED_COMMAND_LINE', 'MISSING_OR_DUPLICATE_AUTOMATION', 'INVALID_PROXY_BOUNDARY', 'WEAKENED_BROWSER_SECURITY',
    ]);
    return Object.freeze({
        command: COMMAND, phase,
        name: ['Error', 'ProtocolError', 'TypeError'].includes(error?.name) ? error.name : 'OtherError',
        code: Number.isSafeInteger(error?.code) ? error.code : null,
        code_available: Number.isSafeInteger(error?.code),
        message: known.has(message) ? message : 'UNRECOGNIZED_MESSAGE_REDACTED',
        message_sha256: createHash('sha256').update(message).digest('hex'),
    });
}

async function verifyBrowserLaunch(browser) {
    let session, phase = 'browser-session', proof, primary, detachFailure;
    try {
        session = await browser.newBrowserCDPSession();
        phase = 'command';
        const response = await session.send(COMMAND);
        phase = 'response-validation';
        proof = validateBrowserArguments(response);
    } catch (error) {
        primary = safeProtocolError(error, phase);
    } finally {
        if (session) {
            try { await session.detach(); }
            catch (error) { detachFailure = safeProtocolError(error, 'session-detach'); }
        }
    }
    if (primary || detachFailure) {
        const failure = new Error('BROWSER_LAUNCH_ATTESTATION_FAILED');
        failure.evidence = Object.freeze({ status: 'FAIL', error: primary || detachFailure, detach_error: primary ? detachFailure || null : null });
        throw failure;
    }
    return Object.freeze({ status: 'PASS', command: COMMAND, ...proof, session_detached: true });
}

module.exports = Object.freeze({ createLaunchProfile, validateBrowserArguments, safeProtocolError, verifyBrowserLaunch });
