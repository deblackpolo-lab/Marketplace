'use strict';

// Node built-ins plus the pure collector only; no app/bootstrap, browser or I/O.
const {test, after} = require('node:test');
const assert = require('node:assert/strict');
const {createBrowserDiagnostics} = require('../Support/Stage18BrowserDiagnostics.cjs');
const {createResourcePolicy, RUBIK_URL} = require('../Support/Stage18BrowserResources.cjs');
let assertions = 0;
const eq = (actual, expected) => { assertions++; assert.deepEqual(actual, expected); };
const ok = value => { assertions++; assert.ok(value); };
const throws = fn => { assertions++; assert.throws(fn, /Stage18 diagnostics/); };
after(() => process.stdout.write('Stage18 pure diagnostics assertions: ' + assertions + '\n'));

const BASE = 'http://127.0.0.1:8046';
const DOCUMENT = BASE + '/offline-auth';
function fixture(options = {}) {
  const events = [], context = {}, page = {}, frame = {};
  let time = 0;
  const diagnostics = createBrowserDiagnostics({sink: event => events.push(event), now: () => time++,
    key: Buffer.alloc(32, 7), localOrigins: [BASE], knownPaths: ['/offline-auth', '/missing.css'], ...options});
  const navigationId = diagnostics.navigationStarted({context, page, frame, url: DOCUMENT});
  return {diagnostics, events, context, page, frame, navigationId,
    scope: {context, page, frame, navigationId}};
}
const request = (url = RUBIK_URL, type = 'stylesheet', errorText = 'net::ERR_FAILED') => ({
  url: () => url, method: () => 'GET', resourceType: () => type, failure: () => ({errorText}),
  headers: () => { throw new Error('Must never read headers.'); },
  postData: () => { throw new Error('Must never read postData.'); },
});
const violation = (fx, changes = {}) => ({...fx.scope, blockedURI: RUBIK_URL, documentURI: DOCUMENT,
  effectiveDirective: 'style-src-elem', violatedDirective: 'style-src-elem', disposition: 'enforce', isTrusted: true, ...changes});
function start(fx, req = request()) { fx.diagnostics.requestStarted(req, fx.scope); return req; }
function abort(fx, req) {
  fx.diagnostics.routeSeen(req); fx.diagnostics.abortInvoked(req); fx.diagnostics.abortSucceeded(req);
}

test('confirmed successful intentional abort records object identity, stages and monotonic event sequence', () => {
  const fx = fixture(), req = start(fx);
  abort(fx, req); fx.diagnostics.requestFailed(req);
  const state = fx.diagnostics.requestState(req);
  eq(state.classification, 'INTENTIONAL_ABORT');
  eq([state.routeSeen, state.abortInvoked, state.abortSucceeded, state.failed, state.finished], [true, true, true, true, false]);
  eq(state.failure, {code: 'net::ERR_FAILED', rawHash: null, available: true});
  eq(state.observedOnly, true); eq(state.suppressFailure, false);
  eq(fx.events.map(event => event.kind), ['navigation-started', 'request-started', 'route-seen', 'abort-invoked', 'abort-succeeded', 'request-failed']);
  eq(fx.events.map(event => event.sequence), [1, 2, 3, 4, 5, 6]);
  eq(state.eventSequences, [2, 3, 4, 5, 6]);
  eq(fx.events[1].identity.path, '/css');
  eq(fx.events[1].resourceType, 'stylesheet');
  eq(fx.diagnostics.contextId(fx.context), state.contextId);
  eq(fx.diagnostics.pageId(fx.page, fx.context), state.pageId);
});

test('failure before awaited abort completion is ambiguous until successful receipt, preserving both orders', () => {
  const fx = fixture(), req = start(fx);
  fx.diagnostics.routeSeen(req); fx.diagnostics.abortInvoked(req); fx.diagnostics.requestFailed(req);
  const early = fx.diagnostics.requestState(req);
  eq(early.classification, 'AMBIGUOUS'); eq(early.abortSucceeded, false);
  fx.diagnostics.abortSucceeded(req);
  const late = fx.diagnostics.requestState(req);
  eq(late.classification, 'INTENTIONAL_ABORT');
  eq(late.eventSequences, [2, 3, 4, 5, 6]);
  eq(fx.events.at(-2).kind, 'request-failed'); eq(fx.events.at(-1).kind, 'abort-succeeded');
  eq(early.abortSucceeded, false); eq(late.suppressFailure, false);
});

test('rejected abort never counts as completed abort or qualifies an existing policy exemption', () => {
  const fx = fixture(), req = start(fx), policy = createResourcePolicy(BASE);
  fx.diagnostics.routeSeen(req); fx.diagnostics.abortInvoked(req);
  fx.diagnostics.requestFailed(req); fx.diagnostics.abortFailed(req, 'fictional-private-abort-error');
  eq(fx.diagnostics.requestState(req).classification, 'AMBIGUOUS');
  eq(fx.diagnostics.requestState(req).abortSucceeded, false);
  eq(policy.isExpectedBlockedFailure(req, 'net::ERR_FAILED'), false);
  eq(JSON.stringify(fx.events).includes('fictional-private-abort-error'), false);
  throws(() => fx.diagnostics.abortSucceeded(req));
});

test('CSP before interception is supported only by native failure and scoped enforcing violation', () => {
  const fx = fixture(), req = start(fx);
  const event = fx.diagnostics.cspViolation(violation(fx));
  eq(fx.diagnostics.requestState(req).classification, 'PENDING');
  fx.diagnostics.requestFailed(req);
  const state = fx.diagnostics.requestState(req);
  eq(state.classification, 'CSP_SUPPORTED');
  eq(state.routeSeen, false); eq(state.abortInvoked, false); eq(state.abortSucceeded, false);
  eq(event.exactRequestId, null); eq(event.association, 'candidate-only');
  eq(event.candidateRequestIds, [state.requestId]); eq(event.ambiguous, false);
  eq(state.csp[0].association, 'candidate-only'); eq(state.suppressFailure, false);
  eq(createResourcePolicy(BASE).isExpectedBlockedFailure(req, 'net::ERR_FAILED'), false);
});

test('actual offline Chromium literal csp failure stays exact and needs corroborating scoped CSP evidence', () => {
  const fx = fixture(), req = start(fx, request(RUBIK_URL, 'stylesheet', 'csp'));
  fx.diagnostics.requestFailed(req);
  eq(fx.diagnostics.requestState(req).failure, {code: 'csp', rawHash: null, available: true});
  eq(fx.diagnostics.requestState(req).classification, 'AMBIGUOUS');
  fx.diagnostics.cspViolation(violation(fx));
  eq(fx.diagnostics.requestState(req).classification, 'CSP_SUPPORTED');
  eq(fx.diagnostics.requestState(req).suppressFailure, false);
  eq(fx.diagnostics.requestState(req).abortSucceeded, false);
  eq(createResourcePolicy(BASE).isExpectedBlockedFailure(req, 'csp'), false);
  for (const raw of ['CSP', ' csp', 'csp secret', 'csp\n']) {
    const other = start(fx, request('https://other.invalid/private', 'stylesheet', raw));
    fx.diagnostics.requestFailed(other);
    eq(fx.diagnostics.requestState(other).failure.code, null);
  }
});

test('delayed CSP after failure and CSP before request preserve event order and reevaluate evidence', () => {
  for (const beforeRequest of [false, true]) {
    const fx = fixture();
    if (beforeRequest) eq(fx.diagnostics.cspViolation(violation(fx)).candidateRequestIds, []);
    const req = start(fx); fx.diagnostics.requestFailed(req);
    eq(fx.diagnostics.requestState(req).classification, beforeRequest ? 'CSP_SUPPORTED' : 'AMBIGUOUS');
    if (!beforeRequest) fx.diagnostics.cspViolation(violation(fx));
    eq(fx.diagnostics.requestState(req).classification, 'CSP_SUPPORTED');
    eq(fx.diagnostics.requestState(req).suppressFailure, false);
  }
});

test('same URL distinct Requests are separate identities and ambiguous CSP candidates, never URL exemptions', () => {
  const fx = fixture(), first = start(fx), second = start(fx);
  fx.diagnostics.routeSeen(first); fx.diagnostics.abortInvoked(first);
  fx.diagnostics.requestFailed(first); fx.diagnostics.requestFailed(second);
  const csp = fx.diagnostics.cspViolation(violation(fx));
  const a = fx.diagnostics.requestState(first), b = fx.diagnostics.requestState(second);
  ok(a.requestId !== b.requestId); eq(a.identity.urlHash, b.identity.urlHash);
  eq(csp.candidateRequestIds, [a.requestId, b.requestId]); eq(csp.ambiguous, true);
  eq(a.classification, 'AMBIGUOUS'); eq(b.classification, 'AMBIGUOUS');
  fx.diagnostics.abortSucceeded(first);
  eq(fx.diagnostics.requestState(first).classification, 'INTENTIONAL_ABORT');
  eq(fx.diagnostics.requestState(second).classification, 'AMBIGUOUS');
  eq(createResourcePolicy(BASE).isExpectedBlockedFailure(second, 'net::ERR_FAILED'), false);
});

test('abort invoked after preexisting failure and competing navigation causes stay ambiguous', () => {
  const fx = fixture(), late = start(fx);
  fx.diagnostics.requestFailed(late); abort(fx, late);
  eq(fx.diagnostics.requestState(late).classification, 'AMBIGUOUS');
  eq(fx.events.map(event => event.kind), ['navigation-started', 'request-started', 'request-failed',
    'route-seen', 'abort-invoked', 'abort-succeeded']);
  const conflict = start(fx, request(RUBIK_URL, 'stylesheet', 'net::ERR_ABORTED'));
  abort(fx, conflict); fx.diagnostics.navigationCancelled(conflict, 'page-closed'); fx.diagnostics.requestFailed(conflict);
  eq(fx.diagnostics.requestState(conflict).classification, 'AMBIGUOUS');
  eq(fx.diagnostics.requestState(conflict).suppressFailure, false);
});

test('CSP resource type requires a relevant directive and cannot borrow another resource directive', () => {
  for (const [type, relevant, irrelevant] of [['stylesheet', 'style-src-elem', 'font-src'],
    ['font', 'font-src', 'script-src'], ['script', 'script-src-elem', 'style-src']]) {
    for (const value of [relevant, 'default-src', irrelevant]) {
      const fx = fixture(), req = start(fx, request(RUBIK_URL, type));
      fx.diagnostics.requestFailed(req);
      fx.diagnostics.cspViolation(violation(fx, {effectiveDirective: value, violatedDirective: value}));
      eq(fx.diagnostics.requestState(req).classification, value === irrelevant ? 'AMBIGUOUS' : 'CSP_SUPPORTED');
    }
  }
});

test('an adapter-provided exact Request CSP identity does not attach to another identical URL', () => {
  const fx = fixture(), a = start(fx), b = start(fx);
  fx.diagnostics.requestFailed(a); fx.diagnostics.requestFailed(b);
  const event = fx.diagnostics.cspViolation(violation(fx, {request: a}));
  eq(event.association, 'exact-request'); eq(event.exactRequestId, fx.diagnostics.requestState(a).requestId);
  eq(fx.diagnostics.requestState(a).classification, 'CSP_SUPPORTED');
  eq(fx.diagnostics.requestState(b).classification, 'AMBIGUOUS');
  eq(fx.diagnostics.requestState(b).csp, []);
  throws(() => fx.diagnostics.cspViolation(violation(fx, {request: a, blockedURI: 'https://other.invalid/private'})));
  throws(() => fx.diagnostics.cspViolation(violation(fx, {request: a, documentURI: BASE + '/wrong-document'})));
});

test('context/page/frame/navigation and document mismatches cannot support a request CSP classification', () => {
  for (const mismatch of ['context', 'page', 'frame', 'navigation', 'document']) {
    const fx = fixture(), req = start(fx); fx.diagnostics.requestFailed(req);
    const otherContext = {}, otherPage = {}, otherFrame = {};
    let input;
    if (mismatch === 'context' || mismatch === 'page' || mismatch === 'frame') {
      const context = mismatch === 'context' ? otherContext : fx.context;
      const page = mismatch === 'context' || mismatch === 'page' ? otherPage : fx.page;
      const frame = otherFrame;
      const navigationId = fx.diagnostics.navigationStarted({context, page, frame, url: DOCUMENT});
      input = violation(fx, {context, page, frame, navigationId});
    } else if (mismatch === 'navigation') {
      const navigationId = fx.diagnostics.navigationStarted({...fx.scope, url: DOCUMENT});
      input = violation(fx, {navigationId});
    } else input = violation(fx, {documentURI: BASE + '/wrong-document'});
    eq(fx.diagnostics.cspViolation(input).candidateRequestIds, []);
    eq(fx.diagnostics.requestState(req).classification, 'AMBIGUOUS');
  }
});

test('native navigation cancellation needs explicit reason and ERR_ABORTED, including page teardown order', () => {
  for (const reason of ['superseded', 'page-closed', 'frame-detached']) {
    const fx = fixture(), req = start(fx, request(RUBIK_URL, 'stylesheet', 'net::ERR_ABORTED'));
    fx.diagnostics.requestFailed(req);
    eq(fx.diagnostics.requestState(req).classification, 'AMBIGUOUS');
    fx.diagnostics.navigationCancelled(req, reason);
    eq(fx.diagnostics.requestState(req).classification, 'NAVIGATION_CANCELLED');
    eq(fx.events.at(-1).reason, reason); eq(fx.diagnostics.requestState(req).suppressFailure, false);
  }
  const fx = fixture(), req = start(fx); fx.diagnostics.navigationCancelled(req); fx.diagnostics.requestFailed(req);
  eq(fx.diagnostics.requestState(req).classification, 'AMBIGUOUS');
});

test('unknown external failure and local HTTP404 remain genuine failures with no expected-blocked suppression', () => {
  const fx = fixture(), external = start(fx, request('https://unrelated.invalid/private-user/secret.css', 'stylesheet', 'net::ERR_NAME_NOT_RESOLVED'));
  fx.diagnostics.requestFailed(external);
  eq(fx.diagnostics.requestState(external).classification, 'GENUINE_FAILURE');
  eq(fx.diagnostics.requestState(external).identity.origin, null);
  eq(fx.diagnostics.requestState(external).identity.path, null);
  const local = start(fx, request(BASE + '/missing.css'));
  fx.diagnostics.responseReceived(local, 404); fx.diagnostics.requestFinished(local);
  const state = fx.diagnostics.requestState(local);
  eq(state.classification, 'GENUINE_FAILURE'); eq(state.status, 404); eq(state.identity.local, true);
  eq(state.suppressFailure, false);
  const consoleEvent = fx.diagnostics.consoleMessage({...fx.scope, type: 'error', url: BASE + '/missing.css',
    text: 'Failed to load resource: the server responded with a status of 404 (Not Found)'});
  eq(consoleEvent.category, 'http-error'); eq(consoleEvent.status, 404);
});

test('missing text, missing CSP, report-only and unknown directive never establish a supported cause', () => {
  for (const errorText of [null, undefined, '', 'unknown-error', 'net::ERR_FICTIONAL_SECRET', 'net::ERR_FAILED token=secret']) {
    const fx = fixture(), req = start(fx, request(RUBIK_URL, 'stylesheet', errorText === undefined ? null : errorText));
    fx.diagnostics.requestFailed(req); fx.diagnostics.cspViolation(violation(fx));
    eq(fx.diagnostics.requestState(req).classification, 'AMBIGUOUS');
    eq(fx.diagnostics.requestState(req).failure.code, null);
  }
  for (const changes of [null, {disposition: 'report'}, {isTrusted: false}, {isTrusted: undefined},
    {isTrusted: 'fictional-secret'}, {effectiveDirective: 'secret-directive', violatedDirective: 'secret-directive'}]) {
    const fx = fixture(), req = start(fx); fx.diagnostics.requestFailed(req);
    if (changes) fx.diagnostics.cspViolation(violation(fx, changes));
    eq(fx.diagnostics.requestState(req).classification, 'AMBIGUOUS');
  }
});

test('safe console envelopes distinguish known codes/status/directive and never infer Request identity', () => {
  const fx = fixture();
  const samples = [['Failed to load resource: net::ERR_FAILED', 'network-error', 'net::ERR_FAILED'],
    ['net::ERR_BLOCKED_BY_CLIENT.Inspector', 'network-error', 'net::ERR_BLOCKED_BY_CLIENT.Inspector'],
    ['Content Security Policy violation: style-src-elem', 'csp', null],
    ['net::ERR_FICTIONAL_SECRET', 'opaque', null], ['prefix net::ERR_FAILED', 'opaque', null]];
  for (const [text, category, code] of samples) {
    const event = fx.diagnostics.consoleMessage({...fx.scope, text, type: 'error', url: RUBIK_URL});
    eq(event.category, category); eq(event.code, code); eq(Object.hasOwn(event, 'requestId'), false);
    eq(Object.hasOwn(event, 'text'), false);
  }
});

test('unknown URL components, console/errors and CSP fields remain opaque even with adversarial secrets', () => {
  const fx = fixture();
  const secrets = ['FictionalUser', 'FictionalPassword', 'FictionalHost', 'FictionalPath', 'FictionalKey',
    'FictionalValue', 'FictionalFragment', 'FictionalConsole', 'FictionalError', 'FictionalDirective', 'FictionalDisposition'];
  const secretURL = 'https://FictionalUser:FictionalPassword@FictionalHost.invalid/FictionalPath?FictionalKey=FictionalValue#FictionalFragment';
  const req = start(fx, request(secretURL, 'FictionalType', 'FictionalError'));
  fx.diagnostics.requestFailed(req);
  fx.diagnostics.cspViolation(violation(fx, {blockedURI: secretURL, documentURI: secretURL,
    effectiveDirective: 'FictionalDirective', violatedDirective: 'FictionalDirective', disposition: 'FictionalDisposition'}));
  fx.diagnostics.consoleMessage({...fx.scope, url: secretURL, type: 'FictionalType', text: 'FictionalConsole'});
  fx.diagnostics.pageError({...fx.scope, message: 'FictionalError'});
  const output = JSON.stringify([fx.diagnostics.snapshot(), fx.diagnostics.requestState(req)]);
  for (const secret of secrets) eq(output.toLowerCase().includes(secret.toLowerCase()), false);
  eq(fx.diagnostics.requestState(req).resourceType, 'other');
  ok(/^[a-f0-9]{64}$/.test(fx.diagnostics.requestState(req).identity.urlHash));
  const differentKey = fixture({key: Buffer.alloc(32, 8)}), second = start(differentKey, request(secretURL));
  ok(fx.diagnostics.requestState(req).identity.urlHash !== differentKey.diagnostics.requestState(second).identity.urlHash);
});

test('snapshots are immutable, omit object references and never invoke secret getters or I/O', () => {
  const fx = fixture(), req = start(fx); fx.diagnostics.requestFinished(req);
  const snapshot = fx.diagnostics.snapshot(), state = fx.diagnostics.requestState(req);
  eq(snapshot.counts, {contexts: 1, pages: 1, frames: 1, navigations: 1, requests: 1, events: 3, cspViolations: 0});
  eq(state.classification, 'COMPLETED'); ok(Object.isFrozen(snapshot)); ok(Object.isFrozen(snapshot.requests[0]));
  ok(Object.isFrozen(state.eventSequences)); eq(snapshot.events, fx.events);
  throws(() => fx.diagnostics.requestFailed(req));
  eq(Object.keys(require('../Support/Stage18BrowserDiagnostics.cjs')), ['createBrowserDiagnostics', 'createNativeCspObserver']);
});

test('invalid configuration, missing identity, duplicate lifecycle and clock regressions fail without echoing input', () => {
  throws(() => createBrowserDiagnostics());
  throws(() => fixture({key: Buffer.alloc(2)}));
  throws(() => fixture({localOrigins: [BASE + '/private']}));
  throws(() => fixture({knownPaths: ['/private?query=secret']}));
  const fx = fixture(), req = start(fx);
  throws(() => fx.diagnostics.requestStarted(req, fx.scope));
  throws(() => fx.diagnostics.routeSeen({})); throws(() => fx.diagnostics.abortInvoked(req));
  throws(() => fx.diagnostics.pageId(fx.page, {}));
  throws(() => fx.diagnostics.requestStarted(request(), {...fx.scope, navigationId: 'secret-unknown-navigation'}));
  throws(() => fx.diagnostics.navigationCancelled(req, 'secret-reason'));
  throws(() => fx.diagnostics.responseReceived(req, 999));
  let time = 2;
  const broken = fixture({now: () => time}); time = 1;
  throws(() => start(broken));
});
