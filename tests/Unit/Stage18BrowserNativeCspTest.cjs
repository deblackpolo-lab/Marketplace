'use strict';

// Independent pure contracts: no browser, filesystem, application or SQL startup.
const {test, after} = require('node:test');
const assert = require('node:assert/strict');
const {createBrowserDiagnostics, createNativeCspObserver} = require('../Support/Stage18BrowserDiagnostics.cjs');
const {RUBIK_URL, CSP_SETTLEMENT_MS, CSP_EVIDENCE_SETTLEMENT_MS, CSP_DOCUMENT_PATHS,
  createResourcePolicy, createFailureClassifier} = require('../Support/Stage18BrowserResources.cjs');

const BASE = 'http://127.0.0.1:8046', DOCUMENT = BASE + '/fr/admin';
let assertions = 0;
const eq = (a, b) => { assertions++; assert.deepEqual(a, b); };
const ok = value => { assertions++; assert.ok(value); };
const throws = fn => { assertions++; assert.throws(fn); };
const rejects = async (fn, expected) => { assertions++; await assert.rejects(fn, expected); };
after(() => process.stdout.write('Stage18 independent native CSP assertions: ' + assertions + '\n'));

function fixture({native = true, nativeFirst = false, playwrightCommitFirst = false,
  document = DOCUMENT, automaticNative = true, automaticFailure = true, wake,
  url = RUBIK_URL, method = 'GET', resourceType = 'stylesheet', code = 'csp'} = {}) {
  let time = 0;
  const rows = [], events = [], delays = [], context = {}, session = {};
  const frame = {page: () => page};
  const page = {context: () => context, mainFrame: () => frame, frames: () => [frame]};
  const clock = () => time;
  const diagnostics = createBrowserDiagnostics({sink: event => events.push(event), now: clock,
    key: Buffer.alloc(32, 81), localOrigins: [BASE], knownPaths: [...CSP_DOCUMENT_PATHS, '/missing.css']});
  const observer = createNativeCspObserver({context, page, frame, session, clock, sink: row => rows.push(row)});
  const policy = createResourcePolicy(BASE);
  const descriptor = {url, method, resourceType, code, frame};
  const makeRequest = (changes = {}) => {
    const value = {...descriptor, ...changes};
    return {descriptor: value, url: () => value.url, method: () => value.method,
      resourceType: () => value.resourceType, frame: () => value.frame,
      isNavigationRequest: () => value.resourceType === 'document', failure: () => ({errorText: value.code}),
      headers: () => { throw new Error('Headers are outside this evidence contract.'); },
      postData: () => { throw new Error('Bodies are outside this evidence contract.'); }};
  };
  const request = makeRequest();
  const fx = {rows, events, delays, context, page, frame, session, request, diagnostics, observer, policy,
    document, makeRequest, time: () => time, at: value => { time = value; }};
  fx.nativeEvent = (kind, payload, source = session) => observer.nativeEvent(source, kind, payload);
  fx.nativeStart = (changes = {}) => fx.nativeEvent('Network.requestWillBeSent', {
    requestId: 'resource-1', frameId: 'root-frame', loaderId: 'document-loader', documentURL: document,
    request: {url: RUBIK_URL, method: 'GET'}, type: 'Stylesheet', ...changes});
  fx.nativeFail = (changes = {}) => fx.nativeEvent('Network.loadingFailed', {
    requestId: 'resource-1', type: 'Stylesheet', errorText: '', blockedReason: 'csp', canceled: false, ...changes});
  fx.register = (which = request, scope = fx.scope) => {
    diagnostics.requestStarted(which, scope);
    observer.requestStarted(which, {navigationId: scope.navigationId});
  };
  fx.fail = (which = request) => diagnostics.requestFailed(which);
  fx.violation = (changes = {}) => diagnostics.cspViolation({...fx.scope,
    blockedURI: RUBIK_URL, documentURI: document, effectiveDirective: 'style-src-elem',
    violatedDirective: 'style-src-elem', disposition: 'enforce', isTrusted: true, ...changes});
  fx.proof = () => observer.proof(request, {deadline: 274});
  fx.decide = (at = 274, which = request) => { time = at; return fx.classifier.decision(which); };
  const sleep = async delay => { delays.push(delay); if (wake) await wake(fx, delay, delays.length); else time += delay; };
  fx.classifier = createFailureClassifier({baseOrigin: BASE, diagnostics, resourcePolicy: policy, clock, sleep,
    ...(native ? {nativeCsp: observer} : {})});

  observer.ready({frame: {id: 'root-frame', loaderId: 'blank-loader', url: 'about:blank'}});
  time = 1; observer.navigationPending();
  const nativeCommit = () => fx.nativeEvent('Page.frameNavigated', {
    frame: {id: 'root-frame', loaderId: 'document-loader', url: document}});
  const playwrightCommit = () => {
    const navigationId = diagnostics.navigationStarted({context, page, frame, url: document});
    fx.scope = {context, page, frame, navigationId};
    observer.playwrightCommitted({frame, url: document, navigationId});
  };
  time = 2; (playwrightCommitFirst ? playwrightCommit : nativeCommit)();
  time = 3; (playwrightCommitFirst ? nativeCommit : playwrightCommit)();
  if (nativeFirst && automaticNative) {
    time = 10; fx.nativeStart(); time = 11; fx.nativeFail();
  }
  time = 12; fx.register();
  if (automaticFailure) { time = 20; fx.fail(); }
  if (!nativeFirst && automaticNative) {
    time = 21; fx.nativeStart(); time = 22; fx.nativeFail();
  }
  return fx;
}

function accepted(fx, reason = 'NATIVE_CDP_CSP', at = 274) {
  const decision = fx.decide(at);
  eq(decision.classification, 'EXPECTED_CSP_BLOCKED'); eq(decision.reason, reason);
  eq(decision.deadline, 274); ok(Object.isFrozen(decision));
  fx.classifier.assertHealthy();
  return decision;
}

function denied(fx, at = 274) {
  const decision = fx.decide(at);
  eq(decision.classification, 'UNEXPECTED'); throws(() => fx.classifier.assertHealthy());
  return decision;
}

test('native proof accepts both cross-channel request orders and both document commit orders', () => {
  for (const nativeFirst of [false, true]) for (const playwrightCommitFirst of [false, true]) {
    const fx = fixture({nativeFirst, playwrightCommitFirst});
    accepted(fx); const proof = fx.proof();
    eq(proof.status, 'VALID'); eq(proof.channel, 'cdp'); eq(proof.reason, 'NATIVE_CDP_CSP');
    eq(proof.navigationId, fx.scope.navigationId); ok(Object.isFrozen(proof));
    ok(/^native-session-[1-9][0-9]*$/.test(proof.sessionId));
    ok(/^native-request-[1-9][0-9]*$/.test(proof.nativeRequestId));
    eq(fx.events.filter(row => row.kind === 'csp-violation').length, 0);
    eq(Object.keys(proof).sort(), ['channel', 'nativeRequestId', 'navigationId', 'reason', 'receivedAt', 'sessionId', 'status']);
    for (const raw of [RUBIK_URL, DOCUMENT, 'root-frame', 'document-loader', 'resource-1', 'isTrusted', 'effectiveDirective']) {
      eq(JSON.stringify(proof).includes(raw), false);
    }
  }
});

test('legacy DOM-only path and agreeing dual-channel path keep their original DOM reason', () => {
  for (const native of [false, true]) {
    const fx = fixture({native}); fx.violation(); accepted(fx, 'TRUSTED_SCOPED_NATIVE_CSP');
    eq(fx.events.filter(row => row.kind === 'csp-violation').length, 1);
  }
});

test('missing both channels and missing configured native cannot use a DOM fallback', () => {
  for (const dom of [false, true]) {
    const fx = fixture({automaticNative: false}); if (dom) fx.violation();
    eq(denied(fx).reason, 'NATIVE_CSP_CORROBORATION_MISSING');
  }
  const legacy = fixture({native: false, automaticNative: false}); denied(legacy);
});

test('untrusted report-only wrong-directive wrong-document and duplicate DOM remain fatal with native proof', () => {
  for (const changes of [{isTrusted: false}, {isTrusted: undefined}, {isTrusted: 'true'},
    {disposition: 'report'}, {disposition: undefined}, {effectiveDirective: 'style-src'},
    {violatedDirective: 'style-src'}, {effectiveDirective: 'font-src'},
    {documentURI: BASE + '/fr/account'}, {documentURI: DOCUMENT + '?fictional=1'},
    {documentURI: DOCUMENT + '#fragment'}, {request: null}]) {
    const fx = fixture();
    if (changes.request === null) { fx.violation(); fx.violation(); }
    else fx.violation(changes);
    eq(fx.proof().status, 'VALID'); denied(fx);
  }
});

test('native exact positive fields are observed empty error text and explicit non-cancellation', () => {
  const fx = fixture(); accepted(fx);
  const receipt = fx.rows.find(row => row.kind === 'native-request-failure');
  eq([receipt.csp, receipt.emptyError, receipt.canceled, receipt.cors], [true, true, false, false]);
  for (const changes of [{errorText: 'net::ERR_BLOCKED_BY_CSP'}, {errorText: 'csp'}, {errorText: undefined},
    {errorText: null}, {blockedReason: undefined}, {blockedReason: 'inspector'}, {blockedReason: 'mixed-content'},
    {canceled: true}, {canceled: undefined}, {canceled: 0}, {type: 'Script'}, {corsErrorStatus: {corsError: 'fictional'}}]) {
    const other = fixture({automaticNative: false}); other.nativeStart(); other.nativeFail(changes);
    eq(other.proof().status, 'INVALID'); other.violation(); denied(other);
  }
});

test('CDP request identity requires exact URL method type frame loader and document', () => {
  for (const changes of [{request: {url: RUBIK_URL + '&display=swap', method: 'GET'}},
    {request: {url: RUBIK_URL, method: 'POST'}}, {type: 'Script'}, {type: 'Font'},
    {frameId: 'other-frame'}, {loaderId: 'other-loader'}, {documentURL: BASE + '/fr/account'},
    {documentURL: DOCUMENT + '?fictional=1'}, {documentURL: DOCUMENT + '#fragment'},
    {redirectResponse: {status: 302}}, {frameId: undefined}, {loaderId: ''}, {documentURL: undefined}]) {
    const fx = fixture({automaticNative: false}); fx.nativeStart(changes); fx.nativeFail();
    eq(fx.proof().status, 'INVALID'); fx.violation(); denied(fx);
  }
});

test('actual Playwright descriptor and frame mutations never retain native authority', () => {
  for (const field of ['url', 'method', 'resourceType', 'frame', 'code']) {
    const fx = fixture();
    fx.request.descriptor[field] = {url: RUBIK_URL + '&fictional=1', method: 'POST', resourceType: 'font',
      frame: {page: () => fx.page}, code: 'net::ERR_FAILED'}[field];
    eq(fx.proof().status, 'INVALID'); denied(fx);
  }
});

test('identical URL from a distinct Request is ambiguous even with a changed method or type', () => {
  for (const changes of [{}, {method: 'HEAD'}, {resourceType: 'font'}]) {
    const fx = fixture(), peer = fx.makeRequest(changes); fx.register(peer);
    eq(fx.proof().status, 'INVALID'); denied(fx);
  }
  const fx = fixture(), foreign = fx.makeRequest();
  eq(fx.observer.proof(foreign, {deadline: 274}).status, 'INVALID');
  accepted(fx);
});

test('duplicate CDP request IDs candidates failures and same-ID descriptor changes are fatal', () => {
  for (const mode of ['duplicate-start', 'second-id', 'duplicate-failure', 'same-id-other-url']) {
    const fx = fixture();
    if (mode === 'duplicate-failure') fx.nativeFail();
    else fx.nativeStart(mode === 'second-id' ? {requestId: 'resource-2'} :
      mode === 'same-id-other-url' ? {request: {url: BASE + '/missing.css', method: 'GET'}} : {});
    eq(fx.proof().status, 'INVALID'); denied(fx);
  }
});

test('foreign session evidence and missing or unknown request starts cannot acquire authority', () => {
  for (const mode of ['wrong-session', 'no-start', 'unknown-id', 'reused-session-object']) {
    const fx = fixture({automaticNative: false});
    if (mode !== 'no-start') fx.nativeStart();
    const payload = {requestId: mode === 'unknown-id' ? 'unknown-request' : 'resource-1', type: 'Stylesheet',
      errorText: '', blockedReason: 'csp', canceled: false};
    fx.nativeEvent('Network.loadingFailed', payload, mode === 'wrong-session' || mode === 'reused-session-object' ? {} : fx.session);
    eq(fx.proof().status, 'INVALID'); denied(fx);
  }
});

test('responses or completion on the native request contradict denial even with valid DOM', () => {
  for (const kind of ['Network.responseReceived', 'Network.loadingFinished']) {
    const fx = fixture(); fx.nativeEvent(kind, {requestId: 'resource-1', response: {status: 200}});
    fx.violation(); eq(fx.proof().status, 'INVALID'); denied(fx);
  }
});

test('Playwright response cancellation route and abort contradictions still fail closed', () => {
  for (const conflict of ['response200', 'response404', 'cancel', 'route', 'invoke', 'succeeded', 'failed-abort']) {
    const fx = fixture();
    if (conflict.startsWith('response')) fx.diagnostics.responseReceived(fx.request, Number(conflict.slice(8)));
    if (conflict === 'cancel') fx.diagnostics.navigationCancelled(fx.request);
    if (['route', 'invoke', 'succeeded', 'failed-abort'].includes(conflict)) fx.diagnostics.routeSeen(fx.request);
    if (['invoke', 'succeeded', 'failed-abort'].includes(conflict)) fx.diagnostics.abortInvoked(fx.request);
    if (conflict === 'succeeded') fx.diagnostics.abortSucceeded(fx.request);
    if (conflict === 'failed-abort') fx.diagnostics.abortFailed(fx.request);
    denied(fx);
  }
});

test('proof and classifier retain inclusive254 with255 fatal and no timer extension', () => {
  eq(CSP_SETTLEMENT_MS, 250); eq(CSP_EVIDENCE_SETTLEMENT_MS, 254);
  for (const at of [269, 270, 274, 275]) {
    const fx = fixture({automaticNative: false}); fx.at(at); fx.nativeStart(); fx.nativeFail();
    if (at <= 274) accepted(fx); else {
      eq(fx.proof().reason, 'NATIVE_EVIDENCE_LATE'); eq(denied(fx, at).deadline, 274);
    }
  }
  const fx = fixture(); fx.at(273.999); eq(fx.classifier.decision(fx.request).classification, 'PENDING');
  accepted(fx, 'NATIVE_CDP_CSP', 10000);
});

test('late DOM native contradictions and duplicate peers invalidate an already sealed success', () => {
  for (const contradiction of ['late-dom', 'duplicate-dom', 'late-native', 'response', 'peer', 'cancel', 'capture-invalid']) {
    const fx = fixture();
    if (contradiction === 'duplicate-dom') fx.violation();
    accepted(fx, contradiction === 'duplicate-dom' ? 'TRUSTED_SCOPED_NATIVE_CSP' : 'NATIVE_CDP_CSP'); fx.at(275);
    if (contradiction === 'late-dom' || contradiction === 'duplicate-dom') fx.violation();
    if (contradiction === 'late-native') fx.nativeFail();
    if (contradiction === 'response') fx.nativeEvent('Network.responseReceived', {requestId: 'resource-1'});
    if (contradiction === 'peer') fx.register(fx.makeRequest());
    if (contradiction === 'cancel') fx.diagnostics.navigationCancelled(fx.request);
    if (contradiction === 'capture-invalid') fx.observer.invalidate();
    const denial = denied(fx, 275); eq(denial.reason, 'POST_SEAL_CONTRADICTION');
    fx.at(10000); eq(fx.classifier.decision(fx.request), denial);
  }
});

test('sealed missing native denial cannot be revived by later native proof', () => {
  const fx = fixture({automaticNative: false}), denial = denied(fx);
  fx.at(275); fx.nativeStart(); fx.nativeFail();
  eq(fx.classifier.decision(fx.request), denial); throws(() => fx.classifier.assertHealthy());
});

test('navigation pending mismatched duplicate and unpaired document commits are rejected', () => {
  for (const mode of ['pending', 'pw-only', 'cdp-only', 'wrong-frame', 'wrong-url', 'duplicate-pw', 'duplicate-cdp']) {
    const fx = fixture();
    if (mode === 'pending') fx.observer.navigationPending();
    if (mode === 'pw-only') fx.observer.playwrightCommitted({frame: fx.frame, url: DOCUMENT, navigationId: 'navigation-new'});
    if (mode === 'cdp-only' || mode === 'duplicate-cdp') fx.nativeEvent('Page.frameNavigated', {
      frame: {id: 'root-frame', loaderId: 'next-loader', url: DOCUMENT}});
    if (mode === 'wrong-frame') fx.nativeEvent('Page.frameNavigated', {
      frame: {id: 'other-frame', loaderId: 'next-loader', url: DOCUMENT}});
    if (mode === 'wrong-url') {
      fx.observer.playwrightCommitted({frame: fx.frame, url: DOCUMENT, navigationId: 'navigation-new'});
      fx.nativeEvent('Page.frameNavigated', {frame: {id: 'root-frame', loaderId: 'next-loader', url: BASE + '/fr/account'}});
    }
    if (mode === 'duplicate-pw') fx.observer.playwrightCommitted({frame: fx.frame, url: DOCUMENT, navigationId: fx.scope.navigationId});
    eq(fx.proof().status, 'INVALID'); denied(fx);
  }
});

test('a sealed old document remains valid while a later navigation commits in either channel order', () => {
  for (const nativeFirst of [false, true]) {
    const fx = fixture(), sealed = accepted(fx);
    fx.at(275); fx.observer.navigationPending();
    eq(fx.proof().status, 'VALID'); eq(fx.classifier.decision(fx.request), sealed);
    const nativeCommit = () => fx.nativeEvent('Page.frameNavigated', {
      frame: {id: 'root-frame', loaderId: 'second-loader', url: DOCUMENT}});
    const playwrightCommit = () => {
      const navigationId = fx.diagnostics.navigationStarted({context: fx.context, page: fx.page,
        frame: fx.frame, url: DOCUMENT});
      fx.observer.playwrightCommitted({frame: fx.frame, url: DOCUMENT, navigationId});
    };
    fx.at(276); (nativeFirst ? nativeCommit : playwrightCommit)();
    eq(fx.proof().status, 'VALID'); eq(fx.classifier.decision(fx.request), sealed); fx.classifier.assertHealthy();
    fx.at(277); (nativeFirst ? playwrightCommit : nativeCommit)();
    eq(fx.proof().status, 'VALID'); eq(fx.classifier.decision(fx.request), sealed); fx.classifier.assertHealthy();
    eq(fx.observer.assertSettled(), undefined);
  }
});

for (const nativeFirst of [false, true]) for (const reusedLoader of [false, true]) {
  test((reusedLoader ? 'reused native loader' : 'fresh native loader missing new failure') +
    ' cannot lend an old failure to a new Request (' +
    (nativeFirst ? 'CDP' : 'Playwright') + ' commit first)', () => {
    const fx = fixture(); accepted(fx);
    fx.at(275); fx.observer.navigationPending();
    let nextScope;
    const nativeCommit = () => fx.nativeEvent('Page.frameNavigated', {
      frame: {id: 'root-frame', loaderId: reusedLoader ? 'document-loader' : 'second-loader', url: DOCUMENT}});
    const playwrightCommit = () => {
      const navigationId = fx.diagnostics.navigationStarted({context: fx.context, page: fx.page,
        frame: fx.frame, url: DOCUMENT});
      nextScope = {context: fx.context, page: fx.page, frame: fx.frame, navigationId};
      fx.observer.playwrightCommitted({frame: fx.frame, url: DOCUMENT, navigationId});
    };
    fx.at(276); (nativeFirst ? nativeCommit : playwrightCommit)();
    fx.at(277); (nativeFirst ? playwrightCommit : nativeCommit)();
    const next = fx.makeRequest(); fx.at(278); fx.register(next, nextScope);
    fx.at(280); fx.fail(next);
    // No second native request-start or loadingFailed event exists.
    const decision = fx.decide(534, next);
    eq(decision.classification, 'UNEXPECTED'); throws(() => fx.classifier.assertHealthy());
    eq(fx.observer.proof(next, {deadline: 534}).status, 'INVALID');
  });
}

test('initial loader restoration BFCache stale loader metadata and cross-navigation native ID reuse deny', () => {
  for (const mode of ['initial-loader', 'bfcache', 'stale-loader', 'native-id-reuse']) {
    const fx = fixture(); accepted(fx); fx.at(275); fx.observer.navigationPending();
    const navigationId = fx.diagnostics.navigationStarted({context: fx.context, page: fx.page,
      frame: fx.frame, url: DOCUMENT});
    const nextScope = {context: fx.context, page: fx.page, frame: fx.frame, navigationId};
    fx.observer.playwrightCommitted({frame: fx.frame, url: DOCUMENT, navigationId});
    fx.at(276); fx.nativeEvent('Page.frameNavigated', {
      frame: {id: 'root-frame', loaderId: mode === 'initial-loader' ? 'blank-loader' : 'second-loader', url: DOCUMENT},
      ...(mode === 'bfcache' ? {type: 'BackForwardCacheRestore'} : {})});
    const next = fx.makeRequest(); fx.at(277); fx.register(next, nextScope);
    if (mode === 'stale-loader' || mode === 'native-id-reuse') {
      const requestId = mode === 'native-id-reuse' ? 'resource-1' : 'resource-2';
      fx.at(278); fx.nativeStart({requestId, loaderId: mode === 'stale-loader' ? 'document-loader' : 'second-loader'});
      fx.at(279); fx.nativeFail({requestId});
    }
    fx.at(280); fx.fail(next);
    const decision = fx.decide(534, next);
    eq(decision.classification, 'UNEXPECTED'); throws(() => fx.classifier.assertHealthy());
    eq(fx.observer.proof(next, {deadline: 534}).status, 'INVALID');
  }
});

for (const nativeFirst of [false, true]) {
  test('fresh native loader and fresh failure authorize only their new Request (' +
    (nativeFirst ? 'CDP' : 'Playwright') + ' delivery first)', () => {
    const fx = fixture(), oldDecision = accepted(fx);
    fx.at(275); fx.observer.navigationPending();
    let nextScope;
    const playwrightCommit = () => {
      const navigationId = fx.diagnostics.navigationStarted({context: fx.context, page: fx.page,
        frame: fx.frame, url: DOCUMENT});
      nextScope = {context: fx.context, page: fx.page, frame: fx.frame, navigationId};
      fx.observer.playwrightCommitted({frame: fx.frame, url: DOCUMENT, navigationId});
    };
    const nativeCommit = () => fx.nativeEvent('Page.frameNavigated', {
      frame: {id: 'root-frame', loaderId: 'second-loader', url: DOCUMENT}});
    const next = fx.makeRequest();
    if (nativeFirst) {
      fx.at(276); nativeCommit();
      fx.at(277); fx.nativeStart({requestId: 'resource-2', loaderId: 'second-loader'});
      fx.at(278); fx.nativeFail({requestId: 'resource-2'});
      fx.at(279); playwrightCommit(); fx.at(280); fx.register(next, nextScope);
    } else {
      fx.at(276); playwrightCommit(); fx.at(277); fx.register(next, nextScope);
      fx.at(278); nativeCommit();
      fx.at(279); fx.nativeStart({requestId: 'resource-2', loaderId: 'second-loader'});
      fx.at(280); fx.nativeFail({requestId: 'resource-2'});
    }
    fx.at(282); fx.fail(next);
    const decision = fx.decide(536, next);
    eq(decision.classification, 'EXPECTED_CSP_BLOCKED'); eq(decision.reason, 'NATIVE_CDP_CSP');
    eq(decision.deadline, 536); eq(fx.observer.proof(next, {deadline: 536}).status, 'VALID');
    eq(fx.classifier.decision(fx.request), oldDecision);
    eq(fx.observer.assertSettled(), undefined); fx.classifier.assertHealthy();
  });
}

for (const nativeFirst of [false, true]) for (const bothBefore of [false, true]) {
  test('native evidence predating its claimed document commit is rejected (' +
    (nativeFirst ? 'CDP' : 'Playwright') + ' first, ' + (bothBefore ? 'start/failure early' : 'start early') + ')', () => {
    const fx = fixture({automaticNative: false}); fx.at(23); fx.observer.navigationPending();
    let nextScope;
    const playwrightCommit = () => {
      const navigationId = fx.diagnostics.navigationStarted({context: fx.context, page: fx.page,
        frame: fx.frame, url: DOCUMENT});
      nextScope = {context: fx.context, page: fx.page, frame: fx.frame, navigationId};
      fx.observer.playwrightCommitted({frame: fx.frame, url: DOCUMENT, navigationId});
    };
    if (!nativeFirst) { fx.at(24); playwrightCommit(); }
    fx.at(25); fx.nativeStart({requestId: 'premature-resource', loaderId: 'second-loader'});
    if (bothBefore) { fx.at(26); fx.nativeFail({requestId: 'premature-resource'}); }
    fx.at(27); fx.nativeEvent('Page.frameNavigated', {
      frame: {id: 'root-frame', loaderId: 'second-loader', url: DOCUMENT}});
    if (nativeFirst) { fx.at(28); playwrightCommit(); }
    if (!bothBefore) { fx.at(29); fx.nativeFail({requestId: 'premature-resource'}); }
    const next = fx.makeRequest(); fx.at(30); fx.register(next, nextScope);
    fx.at(31); fx.fail(next);
    const decision = fx.decide(285, next);
    eq(decision.classification, 'UNEXPECTED'); throws(() => fx.classifier.assertHealthy());
    eq(fx.observer.proof(next, {deadline: 285}).status, 'INVALID');
  });
}

test('stable drain or close refuses a later missing or contradictory commit despite an old sealed proof', () => {
  for (const boundary of ['assertSettled', 'closing']) {
    for (const mode of ['pending', 'pw-only', 'cdp-only', 'wrong-url']) {
      const fx = fixture(), sealed = accepted(fx); fx.at(275); fx.observer.navigationPending();
      if (mode === 'pw-only' || mode === 'wrong-url') {
        const navigationId = fx.diagnostics.navigationStarted({context: fx.context, page: fx.page,
          frame: fx.frame, url: DOCUMENT});
        fx.observer.playwrightCommitted({frame: fx.frame, url: DOCUMENT, navigationId});
      }
      if (mode === 'cdp-only' || mode === 'wrong-url') fx.nativeEvent('Page.frameNavigated', {
        frame: {id: 'root-frame', loaderId: 'second-loader', url: mode === 'wrong-url' ? BASE + '/fr/account' : DOCUMENT}});
      eq(fx.classifier.decision(fx.request), sealed);
      throws(() => fx.observer[boundary]()); throws(() => fx.observer.assertHealthy());
      eq(denied(fx, 275).reason, 'POST_SEAL_CONTRADICTION');
    }
  }
});

test('an early proof query cannot prime retention across a pending or later document', () => {
  for (const commitNext of [false, true]) {
    const fx = fixture(); eq(fx.proof().status, 'VALID');
    fx.at(23); fx.observer.navigationPending();
    if (commitNext) {
      fx.nativeEvent('Page.frameNavigated', {frame: {id: 'root-frame', loaderId: 'second-loader', url: DOCUMENT}});
      const navigationId = fx.diagnostics.navigationStarted({context: fx.context, page: fx.page,
        frame: fx.frame, url: DOCUMENT});
      fx.observer.playwrightCommitted({frame: fx.frame, url: DOCUMENT, navigationId});
    }
    eq(denied(fx).reason, 'NATIVE_CSP_CORROBORATION_MISSING');
    eq(fx.proof().status, 'INVALID');
  }
});

test('unapproved documents are refused even when their native ledgers otherwise agree', () => {
  for (const document of [BASE + '/', BASE + '/fr/admin/', DOCUMENT + '?fictional=1',
    DOCUMENT + '#fragment', 'http://127.0.0.1:8047/fr/admin']) {
    const fx = fixture({document}); eq(fx.proof().status, 'VALID');
    eq(denied(fx).reason, 'UNAPPROVED_DOCUMENT');
  }
});

test('readiness is strict and missing early capture or repeated readiness cannot be repaired', () => {
  for (const tree of [{}, {frame: {id: 'f', loaderId: 'l', url: DOCUMENT}},
    {frame: {id: '', loaderId: 'l', url: 'about:blank'}},
    {frame: {id: 'f', loaderId: '', url: 'about:blank'}},
    {frame: {id: 'f', loaderId: 'l', url: 'about:blank', parentId: 'p'}},
    {frame: {id: 'f', loaderId: 'l', url: 'about:blank'}, childFrames: []}]) {
    let time = 0; const context = {}, frame = {}, session = {};
    const page = {context: () => context, mainFrame: () => frame, frames: () => [frame]};
    const observer = createNativeCspObserver({context, page, frame, session, clock: () => time++});
    observer.ready(tree); throws(() => observer.assertHealthy());
    observer.ready({frame: {id: 'f', loaderId: 'l', url: 'about:blank'}}); throws(() => observer.assertHealthy());
  }
  const fx = fixture(); fx.observer.ready({frame: {id: 'root-frame', loaderId: 'blank-loader', url: 'about:blank'}});
  denied(fx);
});

test('capture before readiness and unexpected detach cannot be retrospectively accepted', () => {
  for (const action of ['request', 'commit', 'pending', 'event', 'detach', 'close']) {
    let time = 0; const context = {}, session = {}, frame = {page: () => page};
    const page = {context: () => context, mainFrame: () => frame, frames: () => [frame]};
    const observer = createNativeCspObserver({context, page, frame, session, clock: () => time++});
    if (action === 'request') observer.requestStarted({});
    if (action === 'commit') observer.playwrightCommitted({frame, url: DOCUMENT, navigationId: 'navigation-1'});
    if (action === 'pending') observer.navigationPending();
    if (action === 'event') observer.nativeEvent(session, 'Network.loadingFailed', {requestId: 'r'});
    if (action === 'detach') observer.detached();
    if (action === 'close') throws(() => observer.closing());
    observer.ready({frame: {id: 'f', loaderId: 'l', url: 'about:blank'}}); throws(() => observer.assertHealthy());
  }
});

test('controlled teardown retains previously proved records but cannot create new proof', () => {
  const fx = fixture(); accepted(fx); fx.observer.closing(); fx.observer.detached();
  eq(fx.proof().status, 'VALID'); fx.classifier.assertHealthy();
  const unproved = fixture(); unproved.observer.closing(); unproved.observer.detached();
  eq(unproved.proof().status, 'INVALID'); denied(unproved);
  const detached = fixture(); detached.observer.detached(); denied(detached);
  const later = fixture(); accepted(later); later.observer.closing(); later.observer.detached();
  later.nativeFail(); denied(later);
});

test('same CDP IDs on distinct session objects and pages retain separate proofs', () => {
  const a = fixture(), b = fixture(); accepted(a); accepted(b);
  ok(a.proof().sessionId !== b.proof().sessionId);
  a.nativeEvent('Network.loadingFailed', {requestId: 'resource-1', type: 'Stylesheet',
    errorText: '', blockedReason: 'csp', canceled: false}, b.session);
  denied(a); accepted(b);
});

test('native observer refuses non-monotonic or invalid clocks and wrong actual page relationships', () => {
  for (const value of [-1, NaN, Infinity, 1]) {
    const fx = fixture(); fx.at(value); throws(() => fx.proof());
  }
  const context = {}, frame = {}, session = {}, clock = () => 0;
  for (const page of [{context: () => ({}), mainFrame: () => frame, frames: () => [frame]},
    {context: () => context, mainFrame: () => ({}), frames: () => [frame]},
    {context: () => context, mainFrame: () => frame, frames: () => [frame, {}]}]) {
    throws(() => createNativeCspObserver({context, frame, session, page, clock}));
  }
});

test('native settlement preserves remaining wait four-wake cap and typed failure', async () => {
  const fx = fixture({wake: (current, delay, count) => current.at(current.time() + delay - (count === 1 ? 1 : 0))});
  const values = await Promise.all([fx.classifier.settle(fx.request), fx.classifier.settle(fx.request)]);
  eq(fx.delays, [252, 1]); eq(values[0], values[1]); eq(values[0].classification, 'EXPECTED_CSP_BLOCKED');
  const exhausted = fixture({wake: current => current.at(current.time() + 1)});
  await rejects(() => exhausted.classifier.settle(exhausted.request), {code: 'SETTLEMENT_EARLY_WAKE'});
  eq(exhausted.delays.length, 4); eq(exhausted.classifier.decision(exhausted.request).deadline, 274);
});

test('intentional abort retains250 with no CSP event and a DOM conflict is still fatal', () => {
  const fx = fixture({automaticFailure: false, automaticNative: false});
  fx.at(22); fx.request.descriptor.code = 'net::ERR_FAILED';
  fx.diagnostics.routeSeen(fx.request); fx.diagnostics.abortInvoked(fx.request); fx.fail();
  fx.diagnostics.abortSucceeded(fx.request); fx.policy.recordIntentionalAbort(fx.request);
  const decision = fx.decide(272);
  eq(decision.classification, 'EXPECTED_INTENTIONAL_ABORT'); eq(decision.deadline, 272);
  eq(decision.reason, 'RECORDED_SAME_REQUEST_ABORT');
  fx.at(273); fx.violation();
  eq(denied(fx, 273).reason, 'POST_SEAL_CONTRADICTION');
});

test('native CSP response or completion contradicts an otherwise proven intentional abort', () => {
  for (const conflict of ['csp', 'response', 'finished', 'late-csp']) {
    const fx = fixture({automaticFailure: false, automaticNative: false});
    fx.at(22); fx.request.descriptor.code = 'net::ERR_FAILED';
    fx.diagnostics.routeSeen(fx.request); fx.diagnostics.abortInvoked(fx.request); fx.fail();
    fx.diagnostics.abortSucceeded(fx.request); fx.policy.recordIntentionalAbort(fx.request);
    eq(fx.observer.nativeCspConflict(fx.request), false);
    if (conflict === 'late-csp') {
      const prior = fx.decide(272); eq(prior.classification, 'EXPECTED_INTENTIONAL_ABORT'); fx.at(273);
    }
    fx.nativeStart();
    if (conflict === 'csp' || conflict === 'late-csp') fx.nativeFail();
    if (conflict === 'response') fx.nativeEvent('Network.responseReceived', {requestId: 'resource-1'});
    if (conflict === 'finished') fx.nativeEvent('Network.loadingFinished', {requestId: 'resource-1'});
    eq(fx.observer.nativeCspConflict(fx.request), true);
    const denial = denied(fx, conflict === 'late-csp' ? 273 : 272);
    eq(denial.reason, conflict === 'late-csp' ? 'POST_SEAL_CONTRADICTION' : 'ABORT_PROVENANCE_MISMATCH');
  }
});

test('local404 and genuine network failures cannot gain any native CSP exemption', () => {
  for (const code of ['net::ERR_NAME_NOT_RESOLVED', 'net::ERR_CONNECTION_REFUSED', 'net::ERR_ABORTED']) {
    const fx = fixture({code});
    eq(fx.diagnostics.requestState(fx.request).failure.code, code);
    eq(denied(fx).deadline, 270);
  }
  const fx = fixture({automaticFailure: false, url: BASE + '/missing.css', code: 'net::ERR_ABORTED'});
  fx.diagnostics.responseReceived(fx.request, 404); fx.fail();
  eq(denied(fx, 272).reason, 'CONTRADICTORY_LIFECYCLE');
});
