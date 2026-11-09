'use strict';

// Independent deterministic ledger tests. Built-ins and pure helpers only: no
// app/bootstrap, file reads, real timers, browser, socket or database operations.
const {test, after} = require('node:test');
const assert = require('node:assert/strict');
const {RUBIK_URL, CDN_RESOURCES, CSP_SETTLEMENT_MS, CSP_EVIDENCE_SETTLEMENT_MS,
  CSP_DOCUMENT_PATHS, createResourcePolicy, createFailureClassifier} =
  require('../Support/Stage18BrowserResources.cjs');
const {createBrowserDiagnostics} = require('../Support/Stage18BrowserDiagnostics.cjs');
const {createPacer, DEFAULT_LIMITS} = require('../Support/Stage18BrowserPacing.cjs');

const BASE = 'http://127.0.0.1:8046';
const DOCUMENT = BASE + '/admin/seller/applications/1';
let assertions = 0;
const eq = (actual, expected) => { assertions++; assert.deepEqual(actual, expected); };
const ok = value => { assertions++; assert.ok(value); };
const throws = (fn, expected) => { assertions++; assert.throws(fn, expected); };
const rejects = async (fn, expected) => { assertions++; await assert.rejects(fn, expected); };
after(() => process.stdout.write('Stage18 independent CSP timing assertions: ' + assertions + '\n'));

function request(url = RUBIK_URL, method = 'GET', resourceType = 'stylesheet', code = 'csp') {
  const descriptor = {url, method, resourceType};
  return {descriptor, url: () => descriptor.url, method: () => descriptor.method,
    resourceType: () => descriptor.resourceType, failure: () => ({errorText: code}),
    headers: () => { throw new Error('Headers must not be read.'); },
    postData: () => { throw new Error('Request data must not be read.'); }};
}

function fixture({url, method, resourceType, code, document = DOCUMENT,
  requestAt = 10, failureAt = 20, wake, options = {}} = {}) {
  let time = 0;
  const events = [], delays = [], context = {}, page = {}, frame = {};
  const clock = () => time;
  const diagnostics = createBrowserDiagnostics({sink: event => events.push(event), now: clock,
    key: Buffer.alloc(32, 41), localOrigins: [BASE], knownPaths: [...CSP_DOCUMENT_PATHS, '/missing.css']});
  const scope = {context, page, frame};
  scope.navigationId = diagnostics.navigationStarted({...scope, url: document});
  const resourcePolicy = createResourcePolicy(BASE);
  const primary = request(url, method, resourceType, code);
  const fx = {events, delays, context, page, frame, scope, diagnostics, resourcePolicy,
    document, request: primary, time: () => time,
    at: value => { time = value; },
    fail: (which = primary, at = failureAt) => { time = at; return diagnostics.requestFailed(which); },
    violation: (at, changes = {}) => {
      time = at;
      return diagnostics.cspViolation({...scope, blockedURI: RUBIK_URL, documentURI: document,
        effectiveDirective: 'style-src-elem', violatedDirective: 'style-src-elem',
        disposition: 'enforce', isTrusted: true, ...changes});
    }};
  const sleep = async delay => {
    delays.push(delay);
    if (wake) await wake(fx, delay, delays.length);
    else time += delay;
  };
  fx.classifier = createFailureClassifier({baseOrigin: BASE, diagnostics, resourcePolicy, clock, sleep, ...options});
  time = requestAt;
  diagnostics.requestStarted(primary, scope);
  return fx;
}

function decision(fx, at = 274, which = fx.request) {
  fx.at(at);
  return fx.classifier.decision(which);
}

function accepted(fx, at = 274, classification = 'EXPECTED_CSP_BLOCKED', which = fx.request) {
  const value = decision(fx, at, which);
  eq(value.classification, classification);
  eq(value.requestId, fx.diagnostics.requestState(which).requestId);
  eq(value.reason, classification === 'EXPECTED_CSP_BLOCKED' ?
    'TRUSTED_SCOPED_NATIVE_CSP' : 'RECORDED_SAME_REQUEST_ABORT');
  ok(Object.isFrozen(value));
  fx.classifier.assertHealthy();
  return value;
}

function denied(fx, at = 274, which = fx.request) {
  const value = decision(fx, at, which);
  eq(value.classification, 'UNEXPECTED');
  throws(() => fx.classifier.assertHealthy());
  return value;
}

function aborted(fx, receiptAt = 20, which = fx.request) {
  fx.diagnostics.routeSeen(which);
  fx.diagnostics.abortInvoked(which);
  fx.fail(which);
  fx.at(receiptAt);
  fx.diagnostics.abortSucceeded(which);
  fx.resourcePolicy.recordIntentionalAbort(which);
  return fx;
}

test('only the separately fixed native-CSP evidence bound changes by four milliseconds', () => {
  eq(CSP_SETTLEMENT_MS, 250);
  eq(CSP_EVIDENCE_SETTLEMENT_MS, 254);
  eq(CSP_EVIDENCE_SETTLEMENT_MS - CSP_SETTLEMENT_MS, 4);
  for (const settlementMs of [249, 254, 255, 500, NaN]) {
    throws(() => fixture({options: {settlementMs}}));
  }
});

test('evidence before250, exactly250 and exactly254 qualifies only at the fixed254 deadline', () => {
  for (const elapsed of [0, 249, 250, 254]) {
    const fx = fixture(); fx.fail(); fx.violation(20 + elapsed);
    if (elapsed < 254) {
      const pending = fx.classifier.decision(fx.request);
      eq(pending.classification, 'PENDING'); eq(pending.deadline, 274);
      eq(decision(fx, 273.999).classification, 'PENDING');
    }
    const value = accepted(fx);
    eq(value.deadline, 274);
    eq(fx.diagnostics.requestState(fx.request).routeSeen, false);
    eq(fx.resourcePolicy.isExpectedBlockedFailure(fx.request, 'csp'), false);
  }
});

test('frozen request293 interval replays the old cutoff overrun and accepts only the new inclusive bound', () => {
  const failureAt = 1794189531606, evidenceAt = 1794189531860;
  const fx = fixture({requestAt: 1794189531517, failureAt});
  fx.fail();
  const pending = fx.classifier.decision(fx.request);
  eq(failureAt + CSP_SETTLEMENT_MS, 1794189531856);
  eq(evidenceAt - (failureAt + CSP_SETTLEMENT_MS), 4);
  eq(pending.deadline, evidenceAt);
  fx.violation(evidenceAt);
  eq(accepted(fx, evidenceAt).deadline, evidenceAt);
  eq(fx.events.filter(event => event.kind === 'csp-violation').length, 1);
  eq(fx.events.find(event => event.kind === 'csp-violation').candidateRequestIds,
    [fx.diagnostics.requestState(fx.request).requestId]);
  // This recreates the measured interval, not the discarded historical throw.
});

test('failure20 retains old cutoff270 while native-CSP evidence has fixed cutoff274 and255 is fatal', () => {
  const fx = fixture(); fx.fail(); fx.violation(275);
  const value = denied(fx, 275);
  eq(20 + CSP_SETTLEMENT_MS, 270);
  eq(value.deadline, 274); eq(value.reason, 'LATE_EVIDENCE');
  fx.at(10000); eq(fx.classifier.decision(fx.request), value);
});

test('missing evidence seals a denial at254 and a later trusted violation cannot revive it', () => {
  const fx = fixture(); fx.fail();
  eq(decision(fx, 270).classification, 'PENDING');
  const value = denied(fx);
  eq(value.deadline, 274); eq(value.reason, 'AMBIGUOUS_CSP_EVIDENCE');
  fx.violation(275);
  eq(fx.classifier.decision(fx.request), value);
  throws(() => fx.classifier.assertHealthy());
});

test('duplicate violations and identical URLs from distinct Request objects never gain authority', () => {
  for (const mode of ['duplicate', 'second-request', 'exact-request-seam']) {
    const fx = fixture(); fx.fail();
    if (mode === 'duplicate') { fx.violation(269); fx.violation(274); }
    else {
      const other = request();
      fx.at(269); fx.diagnostics.requestStarted(other, fx.scope);
      fx.violation(274, mode === 'exact-request-seam' ? {request: fx.request} : {});
      ok(fx.diagnostics.requestState(other).requestId !== fx.diagnostics.requestState(fx.request).requestId);
    }
    const value = denied(fx);
    eq(value.reason, 'AMBIGUOUS_CSP_EVIDENCE');
  }
});

test('separate actual context page frame and navigation cannot lend otherwise valid evidence', () => {
  for (const mismatch of ['context', 'page', 'frame', 'navigation']) {
    const fx = fixture(); fx.fail(); fx.at(274);
    const context = mismatch === 'context' ? {} : fx.context;
    const page = ['context', 'page'].includes(mismatch) ? {} : fx.page;
    const frame = mismatch === 'navigation' ? fx.frame : {};
    const navigationId = fx.diagnostics.navigationStarted({context, page, frame, url: fx.document});
    const violation = fx.violation(274, {context, page, frame, navigationId});
    eq(violation.candidateRequestIds, []);
    denied(fx);
  }
});

test('document changes, aliases, querystrings and fragments cannot use the canonical CSP exception', () => {
  for (const documentURI of [BASE + '/admin', BASE + '/admin/seller/applications/2',
    DOCUMENT + '?value=fictional', DOCUMENT + '#fictional', 'http://127.0.0.1:8047/admin/seller/applications/1']) {
    const fx = fixture(); fx.fail(); fx.violation(274, {documentURI}); denied(fx);
  }
  for (const document of [BASE + '/', BASE + '/en/admin', DOCUMENT + '/',
    DOCUMENT + '?value=fictional', DOCUMENT + '#fictional', BASE + '/admin/seller/applications/5']) {
    const fx = fixture({document}); fx.fail(); fx.violation(274);
    eq(denied(fx).reason, 'UNAPPROVED_DOCUMENT');
  }
});

test('unique identical URLs on separate actual pages retain independent CSP and abort decisions', () => {
  const fx = fixture(); fx.fail(); fx.violation(269);
  const page = {}, frame = {}, context = fx.context;
  const navigationId = fx.diagnostics.navigationStarted({context, page, frame, url: BASE + '/admin'});
  const other = request(RUBIK_URL, 'GET', 'stylesheet', 'net::ERR_FAILED');
  fx.diagnostics.requestStarted(other, {context, page, frame, navigationId});
  fx.diagnostics.routeSeen(other); fx.diagnostics.abortInvoked(other);
  fx.diagnostics.requestFailed(other); fx.diagnostics.abortSucceeded(other);
  fx.resourcePolicy.recordIntentionalAbort(other);
  const first = accepted(fx);
  const second = accepted(fx, 519, 'EXPECTED_INTENTIONAL_ABORT', other);
  eq(second.deadline, 519); ok(first.requestId !== second.requestId);
});

test('trusted enforcing exact directive fields remain mandatory at the new bound', () => {
  for (const changes of [{isTrusted: false}, {isTrusted: undefined}, {isTrusted: 'true'},
    {disposition: 'report'}, {disposition: undefined}, {effectiveDirective: 'style-src'},
    {violatedDirective: 'style-src'}, {effectiveDirective: 'default-src'},
    {violatedDirective: 'font-src'}, {effectiveDirective: undefined}, {violatedDirective: undefined}]) {
    const fx = fixture(); fx.fail(); fx.violation(274, changes);
    eq(denied(fx).reason, 'CSP_CORROBORATION_MISSING');
  }
});

test('responses route observations abort attempts and cancellation still contradict CSP denial', () => {
  for (const conflict of ['response200', 'response404', 'route', 'invoke', 'succeeded', 'abort-failed', 'cancel']) {
    const fx = fixture(); fx.fail(); fx.violation(269);
    if (['route', 'invoke', 'succeeded', 'abort-failed'].includes(conflict)) fx.diagnostics.routeSeen(fx.request);
    if (['invoke', 'succeeded', 'abort-failed'].includes(conflict)) fx.diagnostics.abortInvoked(fx.request);
    if (conflict === 'succeeded') fx.diagnostics.abortSucceeded(fx.request);
    if (conflict === 'abort-failed') fx.diagnostics.abortFailed(fx.request, 'fictional-private-error');
    if (conflict.startsWith('response')) fx.diagnostics.responseReceived(fx.request, Number(conflict.slice(8)));
    if (conflict === 'cancel') fx.diagnostics.navigationCancelled(fx.request);
    denied(fx);
  }
});

test('a sealed success becomes irreversible denial after late contradiction or duplicate identity', () => {
  for (const contradiction of ['response', 'route', 'cancel', 'duplicate', 'second-request']) {
    const fx = fixture(); fx.fail(); fx.violation(274); const value = accepted(fx); fx.at(275);
    if (contradiction === 'response') fx.diagnostics.responseReceived(fx.request, 200);
    if (contradiction === 'route') fx.diagnostics.routeSeen(fx.request);
    if (contradiction === 'cancel') fx.diagnostics.navigationCancelled(fx.request);
    if (contradiction === 'duplicate') fx.violation(275);
    if (contradiction === 'second-request') fx.diagnostics.requestStarted(request(), fx.scope);
    const rejected = denied(fx, 275);
    eq(rejected.reason, 'POST_SEAL_CONTRADICTION'); eq(rejected.deadline, 274);
    eq(value.classification, 'EXPECTED_CSP_BLOCKED');
    fx.at(10000); eq(fx.classifier.decision(fx.request), rejected);
  }
});

test('late timer callbacks neither move the evidence deadline nor reject timely existing evidence', async () => {
  for (const evidenceAt of [269, 270, 274, 275]) {
    const fx = fixture({wake: current => {
      current.violation(evidenceAt); current.at(10000);
    }});
    fx.fail();
    const value = await fx.classifier.settle(fx.request);
    eq(value.deadline, 274); eq(fx.delays, [254]); eq(fx.time(), 10000);
    if (evidenceAt <= 274) {
      eq(value.classification, 'EXPECTED_CSP_BLOCKED'); fx.classifier.assertHealthy();
    } else {
      eq(value.classification, 'UNEXPECTED'); eq(value.reason, 'LATE_EVIDENCE');
      throws(() => fx.classifier.assertHealthy());
    }
  }
});

test('settlement coalesces waits and advances early wakes only to the unchanged remaining deadline', async () => {
  const fx = fixture({wake: (current, delay, count) => current.at(current.time() + delay - (count === 1 ? 1 : 0))});
  fx.fail(); fx.violation(269);
  const values = await Promise.all([fx.classifier.settle(fx.request), fx.classifier.settle(fx.request)]);
  eq(fx.delays, [5, 1]); eq(fx.time(), 274);
  eq(values[0], values[1]); eq(values[0].classification, 'EXPECTED_CSP_BLOCKED');
  eq(values[0].deadline, 274); eq(await fx.classifier.settle(fx.request), values[0]);
});

test('four advancing early wakes are the cap and a fourth exact wake can complete', async () => {
  for (const completes of [false, true]) {
    const fx = fixture({wake: (current, delay, count) =>
      current.at(current.time() + (completes && count === 4 ? delay : 50))});
    fx.fail(); fx.violation(20);
    if (completes) {
      const value = await fx.classifier.settle(fx.request);
      eq(value.classification, 'EXPECTED_CSP_BLOCKED'); eq(value.deadline, 274);
    } else {
      await rejects(() => fx.classifier.settle(fx.request), {code: 'SETTLEMENT_EARLY_WAKE'});
      eq(fx.time(), 220); eq(fx.classifier.decision(fx.request).deadline, 274);
    }
    eq(fx.delays, [254, 204, 154, 104]);
  }
  const stalled = fixture({wake: () => {}}); stalled.fail();
  await rejects(() => stalled.classifier.settle(stalled.request)); eq(stalled.delays, [254]);
});

test('successful intentional abort uses250, never254, for every known external resource', () => {
  for (const resource of [{url: RUBIK_URL, resourceType: 'stylesheet'}, ...CDN_RESOURCES]) {
    for (const code of ['net::ERR_FAILED', 'net::ERR_BLOCKED_BY_CLIENT', 'net::ERR_BLOCKED_BY_CLIENT.Inspector']) {
      const fx = aborted(fixture({...resource, code}), 270);
      const value = accepted(fx, 270, 'EXPECTED_INTENTIONAL_ABORT'); eq(value.deadline, 270);
      eq(fx.diagnostics.requestState(fx.request).csp, []);
      const late = aborted(fixture({...resource, code}), 271);
      const failure = denied(late, 271); eq(failure.reason, 'LATE_EVIDENCE'); eq(failure.deadline, 270);
    }
  }
});

test('nearby URL method type and failure-code alternatives never receive the254 native-CSP window', () => {
  for (const changes of [{url: RUBIK_URL + '&display=swap'}, {url: RUBIK_URL + '#fragment'},
    {url: RUBIK_URL.replace('Rubik:', 'Rubik%3A')}, {url: RUBIK_URL.replace('Rubik:', 'Nunito:')},
    {url: CDN_RESOURCES[0].url}, {url: BASE + '/missing.css'}, {method: 'POST'}, {method: 'HEAD'},
    {resourceType: 'script'}, {resourceType: 'font'}, {code: 'net::ERR_FAILED'},
    {code: 'net::ERR_BLOCKED_BY_CSP'}, {code: 'net::ERR_CONNECTION_REFUSED'}, {code: 'csp fictional-private'}]) {
    const fx = fixture(changes); fx.fail();
    const value = denied(fx, 270); eq(value.deadline, 270);
  }
});

test('local404 genuine network failures and error consoles receive no CSP or abort exemption', () => {
  const fx = fixture({url: BASE + '/missing.css', code: 'net::ERR_ABORTED'});
  fx.diagnostics.responseReceived(fx.request, 404); fx.fail();
  const value = denied(fx, 270); eq(value.reason, 'CONTRADICTORY_LIFECYCLE'); eq(value.deadline, 270);
  eq(fx.resourcePolicy.classify(fx.request).action, 'continue');
  eq(fx.diagnostics.requestState(fx.request).classification, 'GENUINE_FAILURE');
  for (const code of ['net::ERR_NAME_NOT_RESOLVED', 'net::ERR_CONNECTION_REFUSED', 'net::ERR_CONNECTION_RESET']) {
    const genuine = fixture({code}); genuine.fail(); genuine.violation(269);
    eq(denied(genuine, 270).reason, 'UNRECOGNIZED_FAILURE');
  }
  for (const text of ['Uncaught TypeError: fictional defect', 'csp',
    'Failed to load resource: the server responded with a status of 404 (Not Found)']) {
    eq(fx.resourcePolicy.isExpectedBlockedConsole({url: BASE + '/missing.css', text}), false);
  }
});

test('real pacing budget exhaustion still waits and unexpected429 latches a fatal no-retry error', async () => {
  let time = 0;
  const delays = [], keys = [{family: 'seller.review', actor: '1', ip: '127.0.0.1'}];
  const pacer = createPacer({limits: DEFAULT_LIMITS, clock: () => time,
    sleep: async delay => { delays.push(delay); time += delay; }});
  eq(DEFAULT_LIMITS['seller.review'], {max: 30, windowMs: 60000});
  for (let id = 0; id < 30; id++) {
    pacer.observe({id, keys}); eq((await pacer.before({id})).waitMs, 0);
    pacer.complete({id, status: id % 2 ? 403 : 422});
  }
  pacer.observe({id: 'after-limit', keys});
  eq((await pacer.before({id: 'after-limit'})).waitMs, 61100);
  eq(delays, [61100]);
  throws(() => pacer.complete({id: 'after-limit', status: 429}), /unexpected HTTP 429; no retry permitted/);
  throws(() => pacer.assertHealthy(), /unexpected HTTP 429/);
  throws(() => pacer.observe({id: 'retry', keys}), /unexpected HTTP 429/);
  await rejects(() => pacer.before({id: 'retry'}), /unexpected HTTP 429/);
  eq(delays, [61100]);
});

test('request descriptor mutation cannot manufacture or retain the native-CSP exception', () => {
  for (const stage of ['before', 'after']) {
    for (const field of ['url', 'method', 'resourceType']) {
      const fx = fixture(); fx.fail(); fx.violation(269);
      if (stage === 'after') accepted(fx);
      fx.request.descriptor[field] = {url: RUBIK_URL + '&fictional=private', method: 'POST', resourceType: 'script'}[field];
      const value = denied(fx, stage === 'after' ? 275 : 274);
      eq(value.reason, stage === 'after' ? 'POST_SEAL_CONTRADICTION' : 'CHANGED_IDENTITY');
    }
  }
});

test('typed classifier failure preserves only its immutable safe decision envelope', () => {
  const fx = fixture({url: 'https://outside.invalid/fictional-private?token=fictional-private', code: 'net::ERR_NAME_NOT_RESOLVED'});
  fx.fail(); const value = decision(fx, 270);
  let captured;
  try { fx.classifier.assertHealthy(); } catch (error) { captured = error; }
  ok(captured instanceof Error);
  eq(captured.code, 'RESOURCE_CLASSIFIER_FAILURE');
  eq(captured.decision, value); ok(Object.isFrozen(captured.decision));
  eq(Object.keys(captured.decision).sort(),
    ['classification', 'contextId', 'deadline', 'frameId', 'navigationId', 'pageId', 'reason', 'requestId']);
  eq(JSON.stringify(captured.decision).includes('fictional-private'), false);
  eq(JSON.stringify(captured.decision).includes('token'), false);
  throws(() => { captured.decision.reason = 'EXPECTED'; });
  throws(() => fx.classifier.assertHealthy());
});
