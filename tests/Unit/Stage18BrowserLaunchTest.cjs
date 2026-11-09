'use strict';

// Node built-ins and the pure launch helper only. No browser, network, app or DB.
const { test, after } = require('node:test');
const assert = require('node:assert/strict');
const { createHash } = require('node:crypto');
const {
    createLaunchProfile, validateBrowserArguments, safeProtocolError, verifyBrowserLaunch,
} = require('../Support/Stage18BrowserLaunch.cjs');

let assertions = 0;
const eq = (actual, expected) => { assertions++; assert.deepEqual(actual, expected); };
const ok = value => { assertions++; assert.ok(value); };
const throws = (fn, message) => { assertions++; assert.throws(fn, { message }); };
const rejects = async (fn, inspect) => {
    assertions++;
    await assert.rejects(fn, error => {
        eq(error.message, 'BROWSER_LAUNCH_ATTESTATION_FAILED');
        eq(error.evidence.status, 'FAIL');
        ok(Object.isFrozen(error.evidence));
        ok(Object.isFrozen(error.evidence.error));
        inspect(error);
        return true;
    });
};
after(() => process.stdout.write('Stage18 pure launch assertions: ' + assertions + '\n'));

const COMMAND = 'Browser.getBrowserCommandLine';
const PROXY = '--proxy-server=http://127.0.0.1:9';
const BYPASS = '--proxy-bypass-list=<-loopback>;127.0.0.1:8046';
const AUTOMATION = '--enable-automation';
const validArgs = () => ['fictional-chromium', '--headless', AUTOMATION, PROXY, BYPASS];
const response = () => ({ arguments: validArgs() });
const hash = value => createHash('sha256').update(value).digest('hex');
const errorWith = (message, additions = {}) => Object.assign(new Error(message), additions);
const missingPrerequisite = 'cdpSession.send: Protocol error (Browser.getBrowserCommandLine): Command line not returned because --enable-automation not set.';
const missingCommand = "cdpSession.send: Protocol error (Browser.getBrowserCommandLine): 'Browser.getBrowserCommandLine' wasn't found";
const closedTarget = 'cdpSession.send: Target page, context or browser has been closed';

function fixture(options = {}) {
    const events = [];
    const session = {
        send: async (...args) => {
            events.push(['send', ...args]);
            if (options.sendError) throw options.sendError;
            return options.send ? options.send() : Object.hasOwn(options, 'response') ? options.response : response();
        },
        detach: async () => {
            events.push(['detach']);
            if (options.detachError) throw options.detachError;
            if (options.detach) return options.detach();
        },
    };
    const page = { marker: 'fictional-page' };
    const context = {
        newPage: async () => { events.push(['newPage']); return page; },
        newCDPSession: () => { throw new Error('Page-level CDP must never be used.'); },
    };
    const browser = {
        newBrowserCDPSession: async () => {
            events.push(['newBrowserCDPSession']);
            if (options.creationError) throw options.creationError;
            return session;
        },
        newContext: async () => { events.push(['newContext']); return context; },
        newPage: () => { throw new Error('Direct page creation must never be used.'); },
        newCDPSession: () => { throw new Error('Page-level CDP must never be used.'); },
        close: () => { throw new Error('Browser lifecycle belongs to the caller.'); },
    };
    return { browser, session, context, page, events };
}

function deferred() {
    let resolve;
    const promise = new Promise(fulfil => { resolve = fulfil; });
    return { promise, resolve };
}

test('launch profile has the exact reviewed settings, retains installed defaults and is deeply frozen', () => {
    const profile = createLaunchProfile();
    eq(profile, {
        headless: true, chromiumSandbox: true, args: [AUTOMATION],
        proxy: { server: 'http://127.0.0.1:9', bypass: '<-loopback>,127.0.0.1:8046' },
    });
    eq(Object.keys(profile).sort(), ['args', 'chromiumSandbox', 'headless', 'proxy']);
    eq(Object.hasOwn(profile, 'ignoreDefaultArgs'), false);
    eq(Object.hasOwn(profile, 'executablePath'), false);
    for (const value of [profile, profile.args, profile.proxy]) ok(Object.isFrozen(value));
    assertions++; assert.throws(() => { profile.headless = false; }, TypeError);
    assertions++; assert.throws(() => { profile.args.push('--no-sandbox'); }, TypeError);
    assertions++; assert.throws(() => { profile.proxy.server = 'http://fictional.invalid'; }, TypeError);
    eq(createLaunchProfile(), profile);
    eq(createLaunchProfile() === profile, false);
});

test('valid command line produces immutable safe proof without raw arguments or input mutation', () => {
    const input = response();
    const before = structuredClone(input);
    const proof = validateBrowserArguments(input);
    eq(proof, { automation: true, proxy_flags: [PROXY, BYPASS], argument_count: 5 });
    eq(input, before);
    ok(Object.isFrozen(proof));
    ok(Object.isFrozen(proof.proxy_flags));
    eq(Object.hasOwn(proof, 'arguments'), false);
});

test('installed default feature switches and unrelated arguments are preserved', () => {
    const args = validArgs().concat('--disable-features=Translate,MediaRouter', '--disable-background-networking');
    eq(validateBrowserArguments({ arguments: args }).argument_count, 7);
});

for (const [label, input] of [
    ['undefined response', undefined], ['null response', null], ['missing arguments', {}],
    ['null arguments', { arguments: null }], ['string arguments', { arguments: AUTOMATION }],
    ['empty arguments', { arguments: [] }], ['non-string argument', { arguments: validArgs().concat(7) }],
    ['null argument', { arguments: validArgs().concat(null) }],
    ['object argument', { arguments: validArgs().concat({ toString: () => AUTOMATION }) }],
    ['sparse arguments', { arguments: [...validArgs(), ,] }],
    ['empty string argument', { arguments: validArgs().concat('') }],
    ['whitespace string argument', { arguments: validArgs().concat('  ') }],
]) {
    test('malformed command line rejects ' + label, () => {
        throws(() => validateBrowserArguments(input), 'MALFORMED_COMMAND_LINE');
    });
}

for (const [label, args] of [
    ['missing automation', validArgs().filter(value => value !== AUTOMATION)],
    ['duplicate automation', validArgs().concat(AUTOMATION)],
    ['assigned automation does not substitute for exact flag', validArgs().map(value => value === AUTOMATION ? AUTOMATION + '=true' : value)],
]) {
    test(label + ' fails attestation', () => {
        throws(() => validateBrowserArguments({ arguments: args }), 'MISSING_OR_DUPLICATE_AUTOMATION');
    });
}

for (const [label, args] of [
    ['missing proxy', validArgs().filter(value => value !== PROXY)],
    ['missing bypass', validArgs().filter(value => value !== BYPASS)],
    ['duplicate proxy', validArgs().concat(PROXY)],
    ['duplicate bypass', validArgs().concat(BYPASS)],
    ['conflicting proxy', validArgs().map(value => value === PROXY ? '--proxy-server=http://127.0.0.1:10' : value)],
    ['conflicting bypass', validArgs().map(value => value === BYPASS ? '--proxy-bypass-list=127.0.0.1' : value)],
    ['extra proxy', validArgs().concat('--proxy-server=http://fictional.invalid')],
    ['extra bypass', validArgs().concat('--proxy-bypass-list=*')],
    ['no proxy', validArgs().concat('--no-proxy-server')],
    ['assigned no proxy', validArgs().concat('--no-proxy-server=true')],
    ['PAC', validArgs().concat('--proxy-pac-url=http://fictional.invalid/proxy.pac')],
    ['proxy auto detection', validArgs().concat('--proxy-auto-detect')],
    ['resolver override', validArgs().concat('--host-resolver-rules=MAP * 127.0.0.1')],
    ['split resolver switch', validArgs().concat('--host-resolver-rules', 'MAP * 127.0.0.1')],
    ['proxy bypass delimiter mismatch', validArgs().map(value => value === BYPASS ? '--proxy-bypass-list=<-loopback>,127.0.0.1:8046' : value)],
    ['extra loopback exemption', validArgs().map(value => value === BYPASS ? BYPASS + ';localhost' : value)],
]) {
    test('proxy boundary rejects ' + label, () => {
        throws(() => validateBrowserArguments({ arguments: args }), 'INVALID_PROXY_BOUNDARY');
    });
}

for (const flag of [
    '--no-sandbox', '--no-sandbox=true', '--disable-web-security', '--disable-web-security=true',
    '--ignore-certificate-errors', '--ignore-certificate-errors=true',
    '--disable-features=OutOfBlinkCors', '--disable-features=Translate,IsolateOrigins',
    '--disable-features=site-per-process', '--disable-features=translate,outofblinkcors',
]) {
    test('security boundary rejects ' + flag, () => {
        throws(() => validateBrowserArguments({ arguments: validArgs().concat(flag) }), 'WEAKENED_BROWSER_SECURITY');
    });
}

for (const message of [missingPrerequisite, missingCommand, closedTarget,
    'MALFORMED_COMMAND_LINE', 'MISSING_OR_DUPLICATE_AUTOMATION', 'INVALID_PROXY_BOUNDARY', 'WEAKENED_BROWSER_SECURITY']) {
    test('safe error preserves only exact known message: ' + message, () => {
        const result = safeProtocolError(errorWith(message, { name: 'ProtocolError', code: -32000 }), 'command');
        eq(result, { command: COMMAND, phase: 'command', name: 'ProtocolError', code: -32000,
            code_available: true, message, message_sha256: hash(message) });
        ok(Object.isFrozen(result));
    });
}

for (const code of [undefined, null, '-32000', 1.5, NaN, Infinity, Number.MAX_SAFE_INTEGER + 1, {}]) {
    test('non-safe numeric protocol code is explicitly unavailable: ' + String(code), () => {
        const result = safeProtocolError(errorWith(missingPrerequisite, { code }), 'command');
        eq(result.code, null);
        eq(result.code_available, false);
    });
}

for (const code of [0, -32000, Number.MIN_SAFE_INTEGER, Number.MAX_SAFE_INTEGER]) {
    test('safe integer protocol code is retained: ' + code, () => {
        const result = safeProtocolError(errorWith(missingPrerequisite, { code }), 'command');
        eq(result.code, code);
        eq(result.code_available, true);
    });
}

test('unknown error text, stack, payload and arbitrary error name stay out of safe evidence', () => {
    const marker = 'fictional-private-sentinel';
    const message = 'Unknown diagnostic ' + marker;
    const result = safeProtocolError(errorWith(message, {
        name: marker, code: marker, payload: marker, stack: marker,
    }), 'command');
    eq(result, { command: COMMAND, phase: 'command', name: 'OtherError', code: null,
        code_available: false, message: 'UNRECOGNIZED_MESSAGE_REDACTED', message_sha256: hash(message) });
    eq(JSON.stringify(result).includes(marker), false);
    eq(Object.keys(result).sort(), ['code', 'code_available', 'command', 'message', 'message_sha256', 'name', 'phase']);
});

test('near-match prerequisite error is redacted rather than substring allowlisted', () => {
    const message = missingPrerequisite + ' fictional-private-sentinel';
    const result = safeProtocolError(new Error(message), 'command');
    eq(result.message, 'UNRECOGNIZED_MESSAGE_REDACTED');
    eq(result.message_sha256, hash(message));
    eq(JSON.stringify(result).includes('fictional-private-sentinel'), false);
});

for (const value of [undefined, null, 'opaque fictional private error', { message: 7 }, { message: {} }]) {
    test('opaque error receives explicit redacted null-code evidence: ' + String(value), () => {
        const result = safeProtocolError(value, 'browser-session');
        eq(result, { command: COMMAND, phase: 'browser-session', name: 'OtherError', code: null,
            code_available: false, message: 'UNRECOGNIZED_MESSAGE_REDACTED', message_sha256: hash('') });
    });
}

test('successful attestation uses browser-level CDP, exact command without params and awaited detach', async () => {
    const fx = fixture();
    const result = await verifyBrowserLaunch(fx.browser);
    eq(fx.events, [['newBrowserCDPSession'], ['send', COMMAND], ['detach']]);
    eq(result, { status: 'PASS', command: COMMAND, automation: true,
        proxy_flags: [PROXY, BYPASS], argument_count: 5, session_detached: true });
    ok(Object.isFrozen(result));
    ok(Object.isFrozen(result.proxy_flags));
});

test('CDP creation rejection is fatal with no send, detach, context or page', async () => {
    const fx = fixture({ creationError: new Error('fictional-private-creation') });
    await rejects(() => verifyBrowserLaunch(fx.browser), failure => {
        eq(failure.evidence.error.phase, 'browser-session');
        eq(failure.evidence.error.message, 'UNRECOGNIZED_MESSAGE_REDACTED');
        eq(failure.evidence.detach_error, null);
        eq(JSON.stringify(failure.evidence).includes('fictional-private-creation'), false);
    });
    eq(fx.events, [['newBrowserCDPSession']]);
});

test('missing browser-level API is a safe fatal creation error without falling back to page CDP', async () => {
    const fx = fixture();
    delete fx.browser.newBrowserCDPSession;
    await rejects(() => verifyBrowserLaunch(fx.browser), failure => {
        eq(failure.evidence.error.phase, 'browser-session');
        eq(failure.evidence.error.name, 'TypeError');
        eq(failure.evidence.error.message, 'UNRECOGNIZED_MESSAGE_REDACTED');
        eq(failure.evidence.detach_error, null);
    });
    eq(fx.events, []);
});

test('command failure preserves safe prerequisite detail and still detaches once', async () => {
    const fx = fixture({ sendError: errorWith(missingPrerequisite, { code: -32000 }) });
    await rejects(() => verifyBrowserLaunch(fx.browser), failure => {
        eq(failure.evidence.error, safeProtocolError(errorWith(missingPrerequisite, { code: -32000 }), 'command'));
        eq(failure.evidence.detach_error, null);
    });
    eq(fx.events, [['newBrowserCDPSession'], ['send', COMMAND], ['detach']]);
});

test('synchronous command failure is caught and still detaches exactly once', async () => {
    const fx = fixture();
    fx.session.send = () => { fx.events.push(['sync-send']); throw new Error(missingCommand); };
    await rejects(() => verifyBrowserLaunch(fx.browser), failure => {
        eq(failure.evidence.error.phase, 'command');
        eq(failure.evidence.error.message, missingCommand);
    });
    eq(fx.events, [['newBrowserCDPSession'], ['sync-send'], ['detach']]);
});

for (const [label, input, message] of [
    ['missing response', undefined, 'MALFORMED_COMMAND_LINE'],
    ['malformed response', { arguments: 7 }, 'MALFORMED_COMMAND_LINE'],
    ['missing automation', { arguments: validArgs().filter(value => value !== AUTOMATION) }, 'MISSING_OR_DUPLICATE_AUTOMATION'],
    ['proxy override', { arguments: validArgs().concat('--no-proxy-server') }, 'INVALID_PROXY_BOUNDARY'],
    ['security override', { arguments: validArgs().concat('--no-sandbox') }, 'WEAKENED_BROWSER_SECURITY'],
]) {
    test('response validation failure detaches without follow-up work: ' + label, async () => {
        const fx = fixture({ response: input });
        await rejects(() => verifyBrowserLaunch(fx.browser), failure => {
            eq(failure.evidence.error.phase, 'response-validation');
            eq(failure.evidence.error.message, message);
            eq(failure.evidence.detach_error, null);
        });
        eq(fx.events, [['newBrowserCDPSession'], ['send', COMMAND], ['detach']]);
    });
}

test('detach failure alone is fatal even when command and validation succeeded', async () => {
    const fx = fixture({ detachError: new Error('fictional-private-detach') });
    await rejects(() => verifyBrowserLaunch(fx.browser), failure => {
        eq(failure.evidence.error.phase, 'session-detach');
        eq(failure.evidence.error.message, 'UNRECOGNIZED_MESSAGE_REDACTED');
        eq(failure.evidence.detach_error, null);
        eq(JSON.stringify(failure.evidence).includes('fictional-private-detach'), false);
    });
    eq(fx.events, [['newBrowserCDPSession'], ['send', COMMAND], ['detach']]);
});

test('primary command failure survives secondary detach failure with both safe phases', async () => {
    const primary = errorWith(missingPrerequisite, { code: -32000 });
    const secondary = errorWith(closedTarget, { code: -32001 });
    const fx = fixture({ sendError: primary, detachError: secondary });
    await rejects(() => verifyBrowserLaunch(fx.browser), failure => {
        eq(failure.evidence.error, safeProtocolError(primary, 'command'));
        eq(failure.evidence.detach_error, safeProtocolError(secondary, 'session-detach'));
        ok(Object.isFrozen(failure.evidence.detach_error));
    });
    eq(fx.events, [['newBrowserCDPSession'], ['send', COMMAND], ['detach']]);
});

test('primary validation failure survives secondary detach failure', async () => {
    const fx = fixture({ response: {}, detachError: new Error('fictional-private-detach') });
    await rejects(() => verifyBrowserLaunch(fx.browser), failure => {
        eq(failure.evidence.error.phase, 'response-validation');
        eq(failure.evidence.error.message, 'MALFORMED_COMMAND_LINE');
        eq(failure.evidence.detach_error.phase, 'session-detach');
        eq(failure.evidence.detach_error.message, 'UNRECOGNIZED_MESSAGE_REDACTED');
    });
    eq(fx.events, [['newBrowserCDPSession'], ['send', COMMAND], ['detach']]);
});

// This is a mock consumer contract, not evidence about a private native caller.
async function gatedConsumer(browser) {
    await verifyBrowserLaunch(browser);
    const context = await browser.newContext();
    return context.newPage();
}

for (const [label, options] of [
    ['creation', { creationError: new Error('fictional-creation') }],
    ['command', { sendError: new Error(missingPrerequisite) }],
    ['validation', { response: {} }],
    ['detach', { detachError: new Error('fictional-detach') }],
]) {
    test('awaited consumer cannot create context or page after ' + label + ' failure', async () => {
        const fx = fixture(options);
        await rejects(() => gatedConsumer(fx.browser), failure => {
            eq(failure.evidence.status, 'FAIL');
        });
        eq(fx.events.some(event => event[0] === 'newContext' || event[0] === 'newPage'), false);
    });
}

test('consumer remains gated through pending command and pending detach, without timing sleeps', async () => {
    const commandEntered = deferred(), commandResult = deferred();
    const detachEntered = deferred(), detachResult = deferred();
    const fx = fixture({
        send: () => { commandEntered.resolve(); return commandResult.promise; },
        detach: () => { detachEntered.resolve(); return detachResult.promise; },
    });
    const consumer = gatedConsumer(fx.browser);
    await commandEntered.promise;
    eq(fx.events, [['newBrowserCDPSession'], ['send', COMMAND]]);
    commandResult.resolve(response());
    await detachEntered.promise;
    eq(fx.events, [['newBrowserCDPSession'], ['send', COMMAND], ['detach']]);
    detachResult.resolve();
    eq(await consumer, fx.page);
    eq(fx.events, [['newBrowserCDPSession'], ['send', COMMAND], ['detach'], ['newContext'], ['newPage']]);
});
