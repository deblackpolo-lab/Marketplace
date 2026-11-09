'use strict';

const {test, after} = require('node:test');
const assert = require('node:assert/strict');
const {createHash} = require('node:crypto');
const {RUBIK_FAMILY, RUBIK_URL, CDN_RESOURCES, sanitizedIdentity, classifyResource, createResourcePolicy} =
  require('../Support/Stage18BrowserResources.cjs');
const {CSP_SETTLEMENT_MS, CSP_EVIDENCE_SETTLEMENT_MS, CSP_DOCUMENT_PATHS, createFailureClassifier} =
  require('../Support/Stage18BrowserResources.cjs');
const {createBrowserDiagnostics} = require('../Support/Stage18BrowserDiagnostics.cjs');

const BASE = 'http://127.0.0.1:8046';
let assertions = 0;
const eq = (actual, expected) => { assertions++; assert.deepEqual(actual, expected); };
const ok = value => { assertions++; assert.ok(value); };
const throws = fn => { assertions++; assert.throws(fn); };
after(() => process.stdout.write('Stage18 pure resource assertions: ' + assertions + '\n'));
const descriptor = (url = RUBIK_URL, resourceType = 'stylesheet', method = 'GET') => ({url, method, resourceType});
const classify = request => classifyResource(request, BASE);
const browserRequest = (url = RUBIK_URL, resourceType = 'stylesheet', method = 'GET') =>
  ({url: () => url, resourceType: () => resourceType, method: () => method});

test('exact existing Rubik import and normal URL query serialization are expected blocked', () => {
  for (const url of [RUBIK_URL, new URL(RUBIK_URL).href,
    'https://fonts.googleapis.com/css?' + new URLSearchParams({family: RUBIK_FAMILY})]) {
    const result = classify(descriptor(url));
    eq(result.classification, 'EXPECTED_BLOCKED');
    eq(result.action, 'abort');
    eq(result.identity.origin, 'https://fonts.googleapis.com');
    eq(result.identity.path, '/css');
    eq(result.identity.queryKeys, ['family']);
  }
});

test('three previously inventoried CDN resources require their exact URL and CSS/JS type', () => {
  eq(CDN_RESOURCES.length, 3);
  for (const resource of CDN_RESOURCES) {
    eq(classify(descriptor(resource.url, resource.resourceType)).classification, 'EXPECTED_BLOCKED');
    eq(classify(descriptor(resource.url, resource.resourceType)).action, 'abort');
    for (const request of [descriptor(resource.url, 'document'), descriptor(resource.url, resource.resourceType, 'POST'),
      descriptor(resource.url + '?v=1', resource.resourceType), descriptor(resource.url + '#fragment', resource.resourceType),
      descriptor(resource.url.replace('/ajax/', '/other/'), resource.resourceType)]) {
      eq(classify(request).classification, 'UNEXPECTED_BLOCKED');
      eq(classify(request).action, 'abort');
    }
  }
});

test('nearby unauthorized Rubik hosts, paths, queries, userinfo and fragments are rejected', () => {
  const urls = [
    RUBIK_URL.replace('https:', 'http:'), RUBIK_URL.replace('.com', '.com.evil.invalid'),
    RUBIK_URL.replace('fonts.googleapis.com', 'fonts.gstatic.com'), RUBIK_URL.replace('.com', '.com:444'),
    RUBIK_URL.replace('/css?', '/css2?'), RUBIK_URL.replace('/css?', '/css/?'),
    RUBIK_URL.replace('/css?', '/%63ss?'), RUBIK_URL.replace('Rubik:', 'Nunito:'),
    RUBIK_URL.replace('900i', '900'), RUBIK_URL + '&display=swap', RUBIK_URL + '&family=' + RUBIK_FAMILY,
    RUBIK_URL + '&', RUBIK_URL + '#fragment', RUBIK_URL + '#', RUBIK_URL.replace('?family=', '?%66amily='),
    RUBIK_URL.replace('https://', 'https://someone@'), RUBIK_URL.replace('https://', 'https://@'),
    RUBIK_URL.replace('https://', 'https://someone:secret@'), RUBIK_URL.replace('?family=', '?'),
    'https://fonts.googleapis.com/css', 'https://fonts.googleapis.com/css?family=',
    'https://unrelated.invalid/css?family=' + RUBIK_FAMILY,
  ];
  for (const url of urls) {
    const result = classify(descriptor(url));
    eq(result.classification, 'UNEXPECTED_BLOCKED');
    eq(result.action, 'abort');
  }
});

test('Rubik document/image/script/fetch/font requests and non-GET methods are rejected', () => {
  for (const type of ['document', 'image', 'script', 'fetch', 'font', 'other']) {
    eq(classify(descriptor(RUBIK_URL, type)).classification, 'UNEXPECTED_BLOCKED');
  }
  for (const method of ['HEAD', 'POST', 'PUT', 'DELETE', 'get']) {
    eq(classify(descriptor(RUBIK_URL, 'stylesheet', method)).classification, 'UNEXPECTED_BLOCKED');
  }
});

test('all foreign schemes and unknown external stylesheets have abort action without network I/O', () => {
  for (const url of [RUBIK_URL, ...CDN_RESOURCES.map(item => item.url), 'https://outside.invalid/new.css',
    'http://127.0.0.1:8047/assets/main.css', 'https://127.0.0.1:8046/assets/main.css',
    'data:text/css,body{}', 'file:///main.css', 'javascript:alert(1)', 'not-a-url']) {
    eq(classify(descriptor(url)).action, 'abort');
  }
  eq(classify(descriptor('https://outside.invalid/new.css')).classification, 'UNEXPECTED_BLOCKED');
});

test('local assets stay local but never gain an intentional external-failure exemption', () => {
  const policy = createResourcePolicy(BASE);
  for (const path of ['/assets/css/main.css', '/missing.css', '/fr/assets/images/icon-slider.png']) {
    const request = browserRequest(BASE + path);
    eq(policy.classify(request).classification, 'LOCAL');
    eq(policy.classify(request).action, 'continue');
    throws(() => policy.recordIntentionalAbort(request));
    eq(policy.isExpectedBlockedFailure(request, 'net::ERR_FAILED'), false);
    for (const status of [404, 429, 500]) {
      eq(policy.isExpectedBlockedConsole({url: BASE + path,
        text: 'Failed to load resource: the server responded with a status of ' + status + ' (Error)'}), false);
    }
  }
});

test('expected blocked failures require a recorded successful abort of the same request object', () => {
  const policy = createResourcePolicy(BASE), request = browserRequest();
  eq(policy.isExpectedBlockedFailure(request, 'net::ERR_FAILED'), false);
  eq(policy.isExpectedBlockedConsole({url: RUBIK_URL, text: 'Failed to load resource: net::ERR_FAILED'}), false);
  eq(policy.recordIntentionalAbort(request).classification, 'EXPECTED_BLOCKED');
  for (const error of ['net::ERR_FAILED', 'net::ERR_BLOCKED_BY_CLIENT', 'net::ERR_BLOCKED_BY_CLIENT.Inspector']) {
    eq(policy.isExpectedBlockedFailure(request, error), true);
  }
  eq(policy.isExpectedBlockedFailure(browserRequest(), 'net::ERR_FAILED'), false);
  eq(policy.isExpectedBlockedFailure(browserRequest(), 'net::ERR_BLOCKED_BY_CLIENT.Inspector'), false);
  const separateContext = createResourcePolicy(BASE);
  eq(separateContext.isExpectedBlockedFailure(request, 'net::ERR_FAILED'), false);
});

test('genuine failures remain fatal even for a known URL recorded as intentionally aborted', () => {
  const policy = createResourcePolicy(BASE), request = browserRequest();
  policy.recordIntentionalAbort(request);
  for (const error of ['net::ERR_CONNECTION_REFUSED', 'net::ERR_NAME_NOT_RESOLVED', 'net::ERR_ABORTED',
    'net::ERR_CONNECTION_RESET', 'net::ERR_TIMED_OUT', 'net::ERR_FAILED extra',
    'net::ERR_BLOCKED_BY_CLIENT.Inspector.extra', 'net::ERR_BLOCKED_BY_CLIENTXInspector',
    'net::ERR_BLOCKED_BY_CLIENT.inspector', 'net::ERR_BLOCKED_BY_CLIENT.Other', 'net::ERR_FAILED.Inspector',
    'net::ERR_CONNECTION_REFUSED.Inspector', '', null]) {
    eq(policy.isExpectedBlockedFailure(request, error), false);
  }
  const unknown = browserRequest('https://outside.invalid/unexpected.css');
  throws(() => policy.recordIntentionalAbort(unknown));
  eq(policy.isExpectedBlockedFailure(unknown, 'net::ERR_BLOCKED_BY_CLIENT'), false);
});

test('the observed Chromium Inspector abort suffix is recognized for all four recorded known resources', () => {
  const policy = createResourcePolicy(BASE);
  for (const resource of [{url: RUBIK_URL, resourceType: 'stylesheet'}, ...CDN_RESOURCES]) {
    const request = browserRequest(resource.url, resource.resourceType);
    const consoleMessage = {url: resource.url, text: 'Failed to load resource: net::ERR_BLOCKED_BY_CLIENT.Inspector'};
    eq(policy.isExpectedBlockedFailure(request, 'net::ERR_BLOCKED_BY_CLIENT.Inspector'), false);
    eq(policy.isExpectedBlockedConsole(consoleMessage), false);
    policy.recordIntentionalAbort(request);
    eq(policy.isExpectedBlockedFailure(request, 'net::ERR_BLOCKED_BY_CLIENT.Inspector'), true);
    eq(policy.isExpectedBlockedConsole(consoleMessage), true);
  }
});

test('console duplicates require the recorded exact URL and known browser network error text', () => {
  const policy = createResourcePolicy(BASE);
  policy.recordIntentionalAbort(browserRequest());
  for (const code of ['FAILED', 'BLOCKED_BY_CLIENT', 'BLOCKED_BY_CLIENT.Inspector']) {
    eq(policy.isExpectedBlockedConsole({url: RUBIK_URL, text: 'Failed to load resource: net::ERR_' + code}), true);
  }
  for (const url of ['', 'https://outside.invalid/unexpected.css', RUBIK_URL + '&display=swap', BASE + '/missing.css']) {
    eq(policy.isExpectedBlockedConsole({url, text: 'Failed to load resource: net::ERR_FAILED'}), false);
    eq(policy.isExpectedBlockedConsole({url, text: 'Failed to load resource: net::ERR_BLOCKED_BY_CLIENT.Inspector'}), false);
  }
  for (const text of ['Uncaught TypeError: application defect', 'Failed to load resource: net::ERR_NAME_NOT_RESOLVED',
    'Failed to load resource: net::ERR_FAILED extra',
    'Failed to load resource: net::ERR_BLOCKED_BY_CLIENT.Inspector.extra',
    'Failed to load resource: net::ERR_BLOCKED_BY_CLIENTXInspector',
    'Failed to load resource: net::ERR_BLOCKED_BY_CLIENT.inspector',
    'Failed to load resource: net::ERR_BLOCKED_BY_CLIENT.Other',
    'Failed to load resource: net::ERR_FAILED.Inspector',
    'Failed to load resource: net::ERR_CONNECTION_REFUSED.Inspector',
    'Failed to load resource: the server responded with a status of 404 (Not Found)',
    'Failed to load resource: the server responded with a status of 500 (Internal Server Error)']) {
    eq(policy.isExpectedBlockedConsole({url: RUBIK_URL, text}), false);
  }
});

test('a recorded request cannot change identity and inherit the abort exception', () => {
  const policy = createResourcePolicy(BASE), request = descriptor();
  policy.recordIntentionalAbort(request);
  request.method = 'POST';
  eq(policy.isExpectedBlockedFailure(request, 'net::ERR_FAILED'), false);
  request.method = 'GET'; request.resourceType = 'script';
  eq(policy.isExpectedBlockedFailure(request, 'net::ERR_FAILED'), false);
  request.resourceType = 'stylesheet'; request.url += '&unexpected=1';
  eq(policy.isExpectedBlockedFailure(request, 'net::ERR_FAILED'), false);
});

test('sanitized diagnostics retain identity and query keys without raw secrets or query values', () => {
  const url = 'https://fictional:fictional-password@outside.invalid/css?token=fictional-token&family=private-family&token=another#private-fragment';
  const identity = sanitizedIdentity(descriptor(url));
  eq(identity, {origin: 'https://outside.invalid', path: '/css', method: 'GET', resourceType: 'stylesheet',
    queryKeys: ['family', 'token'], urlSha256: createHash('sha256').update(url).digest('hex')});
  for (const secret of ['fictional-password', 'fictional-token', 'private-family', 'another', 'private-fragment']) {
    eq(JSON.stringify(identity).includes(secret), false);
  }
  ok(Object.isFrozen(identity));
  ok(Object.isFrozen(identity.queryKeys));
  eq(sanitizedIdentity(descriptor('not-a-url')).origin, null);
  eq(sanitizedIdentity(descriptor('not-a-url')).path, null);
});

test('invalid descriptors and noncanonical base origins fail closed without printing input', () => {
  for (const origin of [undefined, '', BASE + '/', BASE + '/path', BASE + '?secret=fictional', 'not-a-url', 'file:///tmp']) {
    throws(() => classifyResource(descriptor(), origin));
  }
  for (const request of [{}, {url: RUBIK_URL, method: 'GET'}, {url: 5, method: 'GET', resourceType: 'stylesheet'}]) {
    throws(() => classify(request));
  }
  eq(Object.keys(createResourcePolicy(BASE)).sort(),
    ['classify', 'isExpectedBlockedConsole', 'isExpectedBlockedFailure', 'recordIntentionalAbort']);
});

// These are pure ledger-model tests. No browser, application, database, sockets,
// real timers, filesystem reads or network delivery occur in this file.
function failureFixture({path = '/fr/admin', url = RUBIK_URL, method = 'GET', type = 'stylesheet',
  code = 'csp', missingScope = false, beforeRequestViolation = false, classifierOptions = {}} = {}) {
  let time = 0;
  const delays = [], events = [], context = {}, page = {}, frame = {};
  const clock = () => time;
  const diagnostics = createBrowserDiagnostics({sink: event => events.push(event), now: clock,
    key: Buffer.alloc(32, 19), localOrigins: [BASE], knownPaths: [...CSP_DOCUMENT_PATHS, '/missing.css']});
  const document = BASE + path;
  const scope = {context, page, frame: missingScope ? null : frame};
  scope.navigationId = diagnostics.navigationStarted({...scope, url: document});
  const identity = {url, method, resourceType: type};
  const request = {url: () => identity.url, method: () => identity.method, resourceType: () => identity.resourceType,
    failure: () => ({errorText: code}),
    headers: () => { throw new Error('Resource classifier must never read headers.'); },
    postData: () => { throw new Error('Resource classifier must never read post data.'); }};
  const resourcePolicy = createResourcePolicy(BASE);
  const sleep = async delay => { delays.push(delay); time += delay; };
  const classifier = createFailureClassifier({baseOrigin: BASE, diagnostics, resourcePolicy, clock, sleep,
    ...classifierOptions});
  if (beforeRequestViolation) diagnostics.cspViolation({...scope, blockedURI: RUBIK_URL, documentURI: document,
    effectiveDirective: 'style-src-elem', violatedDirective: 'style-src-elem', disposition: 'enforce', isTrusted: true});
  time = 10;
  diagnostics.requestStarted(request, scope);
  return {diagnostics, resourcePolicy, classifier, request, identity, scope, context, page, frame, document, events, delays,
    time: () => time, at: value => { time = value; },
    fail: (at = 20) => { time = at; diagnostics.requestFailed(request); },
    violation: (changes = {}) => diagnostics.cspViolation({...scope, blockedURI: RUBIK_URL, documentURI: document,
      effectiveDirective: 'style-src-elem', violatedDirective: 'style-src-elem', disposition: 'enforce',
      isTrusted: true, ...changes})};
}
function cspFailure(fx, changes) { fx.fail(); fx.violation(changes); return fx; }
function atDeadline(fx) {
  const pending = fx.classifier.decision(fx.request);
  fx.at(Math.max(fx.time(), pending.deadline ?? fx.time()));
  return fx.classifier.decision(fx.request);
}
function expected(fx, classification = 'EXPECTED_CSP_BLOCKED') {
  const result = atDeadline(fx);
  eq(result.classification, classification);
  eq(result.requestId, fx.diagnostics.requestState(fx.request).requestId);
  eq(result.deadline, 20 + (classification === 'EXPECTED_CSP_BLOCKED' ? CSP_EVIDENCE_SETTLEMENT_MS : CSP_SETTLEMENT_MS));
  ok(Object.isFrozen(result));
  fx.classifier.assertHealthy();
  return result;
}
function unexpected(fx) {
  const result = atDeadline(fx);
  eq(result.classification, 'UNEXPECTED');
  throws(() => fx.classifier.assertHealthy());
  return result;
}
function intentionalFailure(fx, {receipt = true, policyReceipt = true} = {}) {
  fx.diagnostics.routeSeen(fx.request); fx.diagnostics.abortInvoked(fx.request); fx.fail();
  if (receipt) {
    fx.diagnostics.abortSucceeded(fx.request);
    if (policyReceipt) fx.resourcePolicy.recordIntentionalAbort(fx.request);
  }
  return fx;
}

test('CSP document scope is the exact 22 canonical and French paths required by the pending matrix', () => {
  eq(CSP_SETTLEMENT_MS, 250);
  eq(CSP_EVIDENCE_SETTLEMENT_MS, 254);
  const paths = ['/client', '/admin', '/account', '/admin/account', '/seller/application', '/seller/profile',
    '/admin/seller/applications', ...[1, 2, 3, 4].map(id => '/admin/seller/applications/' + id)];
  eq([...CSP_DOCUMENT_PATHS].sort(), paths.flatMap(path => [path, '/fr' + path]).sort());
  ok(Object.isFrozen(CSP_DOCUMENT_PATHS));
  for (const path of CSP_DOCUMENT_PATHS) expected(cspFailure(failureFixture({path})));
});

test('native CSP denial before interception stays pending for exactly the fixed evidence window', () => {
  const fx = cspFailure(failureFixture());
  const initial = fx.classifier.decision(fx.request);
  eq(initial.classification, 'PENDING'); eq(initial.deadline, 274);
  fx.at(273.999); eq(fx.classifier.decision(fx.request).classification, 'PENDING');
  const result = expected(fx), state = fx.diagnostics.requestState(fx.request);
  eq(state.routeSeen, false); eq(state.abortInvoked, false); eq(state.abortSucceeded, false); eq(state.status, null);
  eq(result.classification === 'EXPECTED_INTENTIONAL_ABORT', false);
  eq(fx.resourcePolicy.isExpectedBlockedFailure(fx.request, 'csp'), false);
  fx.at(5000); eq(fx.classifier.decision(fx.request), result);
});

test('CSP evidence may precede failure or arrive at the inclusive deadline, but never after it', () => {
  const early = failureFixture();
  // Native request identity already exists when this event precedes failure.
  early.violation(); early.fail(); expected(early);
  const boundary = failureFixture(); boundary.fail(); boundary.at(274); boundary.violation(); expected(boundary);
  const late = failureFixture(); late.fail(); late.at(275); late.violation();
  eq(late.classifier.decision(late.request).classification, 'UNEXPECTED');
  throws(() => late.classifier.assertHealthy());
});

test('CSP receipt boundary is fixed at the smallest frozen observed interval, including the old cutoff', () => {
  for (const elapsed of [249, 250, 254]) {
    const fx = failureFixture(); fx.fail(); fx.at(20 + elapsed); fx.violation();
    const result = expected(fx);
    eq(result.deadline, 274); eq(result.reason, 'TRUSTED_SCOPED_NATIVE_CSP');
  }
  const late = failureFixture(); late.fail(); late.at(275); late.violation();
  const rejected = late.classifier.decision(late.request);
  eq(rejected.reason, 'LATE_EVIDENCE'); eq(rejected.deadline, 274);
});

test('frozen failure and trusted receipt replay succeeds at +254 despite later evaluation, without a cause claim', () => {
  const fx = failureFixture({path: '/admin/seller/applications/1'});
  fx.fail(1794189531606); fx.at(1794189531860); fx.violation(); fx.at(1794189532068);
  const result = fx.classifier.decision(fx.request);
  eq(result.classification, 'EXPECTED_CSP_BLOCKED'); eq(result.deadline, 1794189531860);
  fx.classifier.assertHealthy(); eq(fx.delays, []);
});

test('the extra four milliseconds cannot widen intentional abort or unrelated failure deadlines', () => {
  const abort = intentionalFailure(failureFixture({code: 'net::ERR_FAILED'}), {receipt: false});
  eq(abort.classifier.decision(abort.request).deadline, 270);
  abort.at(271); abort.diagnostics.abortSucceeded(abort.request); abort.resourcePolicy.recordIntentionalAbort(abort.request);
  eq(abort.classifier.decision(abort.request).reason, 'LATE_EVIDENCE');
  for (const options of [{code: 'net::ERR_FAILED'}, {url: RUBIK_URL + '&extra=1'},
    {url: BASE + '/missing.css'}, {method: 'POST'}, {type: 'script'}]) {
    const fx = failureFixture(options); fx.fail();
    eq(fx.classifier.decision(fx.request).deadline, 270);
    fx.at(270); eq(fx.classifier.decision(fx.request).classification, 'UNEXPECTED');
  }
});

test('request mutation cannot slide an already assigned CSP deadline', () => {
  const fx = cspFailure(failureFixture());
  eq(fx.classifier.decision(fx.request).deadline, 274);
  fx.identity.url += '&unexpected=1'; fx.at(274);
  const rejected = fx.classifier.decision(fx.request);
  eq(rejected.deadline, 274); eq(rejected.reason, 'CHANGED_IDENTITY');
  fx.identity.url = RUBIK_URL; fx.at(5000);
  eq(fx.classifier.decision(fx.request), rejected);
});

test('late timer callbacks preserve the receipt cutoff and never create additional grace', async () => {
  for (const receiptTime of [274, 275]) {
    let fx;
    fx = failureFixture({classifierOptions: {sleep: async delay => {
      eq(delay, 254); fx.at(receiptTime); fx.violation(); fx.at(1000);
    }}});
    fx.fail();
    const result = await fx.classifier.settle(fx.request);
    eq(result.deadline, 274);
    eq(result.classification, receiptTime === 274 ? 'EXPECTED_CSP_BLOCKED' : 'UNEXPECTED');
    eq(result.reason, receiptTime === 274 ? 'TRUSTED_SCOPED_NATIVE_CSP' : 'LATE_EVIDENCE');
  }
});

test('classifier health failures carry only a frozen sanitized decision and an explicit code', () => {
  const fx = failureFixture(); fx.fail(); fx.at(275); fx.violation();
  const rejected = fx.classifier.decision(fx.request);
  assertions++;
  assert.throws(() => fx.classifier.assertHealthy(), error => {
    eq(error.code, 'RESOURCE_CLASSIFIER_FAILURE'); eq(error.message, 'Stage18 resource failure unexpected.');
    eq(error.decision, rejected); ok(Object.isFrozen(error.decision));
    eq(Object.keys(error.decision).sort(), ['classification', 'contextId', 'deadline', 'frameId', 'navigationId', 'pageId', 'reason', 'requestId']);
    eq(JSON.stringify(error.decision).includes(RUBIK_URL), false);
    throws(() => { error.decision.reason = 'TRUSTED_SCOPED_NATIVE_CSP'; });
    return true;
  });
});

test('an earlier violation with no native request candidate does not manufacture a request association', () => {
  const fx = failureFixture({beforeRequestViolation: true}); fx.fail(); unexpected(fx);
  eq(fx.events.find(event => event.kind === 'csp-violation').candidateRequestIds, []);
  eq(fx.diagnostics.requestState(fx.request).csp[0].candidateRequestIds,
    [fx.diagnostics.requestState(fx.request).requestId]);
});

test('settle uses only the remaining bounded window and coalesces concurrent calls', async () => {
  const fx = cspFailure(failureFixture()); fx.at(100);
  const results = await Promise.all([fx.classifier.settle(fx.request), fx.classifier.settle(fx.request)]);
  eq(fx.delays, [174]); eq(fx.time(), 274);
  eq(results[0].classification, 'EXPECTED_CSP_BLOCKED'); eq(results[0], results[1]);
  eq(await fx.classifier.settle(fx.request), results[0]); eq(fx.delays, [174]);
  fx.classifier.assertHealthy();
});

test('an advancing early timer wake waits only the remaining millisecond without moving the evidence deadline', async () => {
  const delays = [];
  let fx;
  fx = cspFailure(failureFixture({classifierOptions: {sleep: async delay => {
    delays.push(delay);
    fx.at(fx.time() + (delays.length === 1 ? delay - 1 : delay));
  }}}));
  const initial = fx.classifier.decision(fx.request);
  eq(initial.deadline, 274);
  const result = await fx.classifier.settle(fx.request);
  eq(delays, [254, 1]); eq(fx.time(), 274);
  eq(result.classification, 'EXPECTED_CSP_BLOCKED'); eq(result.deadline, initial.deadline);
  fx.classifier.assertHealthy();
});

test('settlement permits at most four advancing timer wakes and fails closed if evidence is still pending', async () => {
  for (const completesOnFourth of [false, true]) {
    const delays = [];
    let fx;
    fx = cspFailure(failureFixture({classifierOptions: {sleep: async delay => {
      delays.push(delay);
      fx.at(fx.time() + (completesOnFourth && delays.length === 4 ? delay : 50));
    }}}));
    if (completesOnFourth) {
      const result = await fx.classifier.settle(fx.request);
      eq(result.classification, 'EXPECTED_CSP_BLOCKED'); eq(result.deadline, 274); eq(fx.time(), 274);
      fx.classifier.assertHealthy();
    } else {
      assertions++; await assert.rejects(() => fx.classifier.settle(fx.request));
      eq(fx.time(), 220); eq(fx.classifier.decision(fx.request).deadline, 274);
    }
    eq(delays, [254, 204, 154, 104]);
  }
});

test('missing evidence seals rejection once and cannot revive after a late trusted violation', () => {
  const fx = failureFixture(); fx.fail();
  const rejected = unexpected(fx); fx.at(275); fx.violation();
  eq(fx.classifier.decision(fx.request), rejected); throws(() => fx.classifier.assertHealthy());
  const noFailure = failureFixture();
  eq(noFailure.classifier.decision(noFailure.request).classification, 'UNEXPECTED');
  eq(noFailure.delays, []);
});

test('CSP exemption requires the literal observed failure code, never another code or prose', () => {
  for (const code of ['net::ERR_FAILED', 'net::ERR_BLOCKED_BY_CSP', 'net::ERR_BLOCKED_BY_CLIENT',
    'net::ERR_BLOCKED_BY_CLIENT.Inspector', 'net::ERR_ABORTED', 'net::ERR_NAME_NOT_RESOLVED',
    'net::ERR_CONNECTION_REFUSED', 'CSP', ' csp', 'csp\n', 'csp fictional-private-value', '', null]) {
    unexpected(cspFailure(failureFixture({code})));
  }
});

test('CSP exemption rejects nearby URLs, serialized alternatives, wrong HTTP methods and resource types', () => {
  const urls = ['https://fonts.googleapis.com/css?' + new URLSearchParams({family: RUBIK_FAMILY}),
    RUBIK_URL + '&display=swap', RUBIK_URL + '#fragment',
    RUBIK_URL.replace('/css?', '/css2?'), RUBIK_URL.replace('Rubik:', 'Nunito:'),
    RUBIK_URL.replace('.com', '.com.evil.invalid'), RUBIK_URL.replace('https:', 'http:'),
    RUBIK_URL.replace('https://', 'https://someone@'), ...CDN_RESOURCES.map(value => value.url),
    'https://outside.invalid/unexpected.css', BASE + '/missing.css'];
  for (const url of urls) unexpected(cspFailure(failureFixture({url}), {blockedURI: url}));
  for (const method of ['HEAD', 'POST', 'PUT', 'DELETE', 'get']) unexpected(cspFailure(failureFixture({method})));
  for (const type of ['document', 'image', 'script', 'fetch', 'font', 'other']) unexpected(cspFailure(failureFixture({type})));
});

test('only trusted enforcing style-src-elem in both directive fields qualifies', () => {
  for (const changes of [{disposition: 'report'}, {disposition: undefined}, {isTrusted: false},
    {isTrusted: undefined}, {isTrusted: 'true'}, {effectiveDirective: 'style-src'},
    {violatedDirective: 'style-src'}, {effectiveDirective: 'default-src'}, {violatedDirective: 'default-src'},
    {effectiveDirective: 'font-src'}, {violatedDirective: 'script-src-elem'},
    {effectiveDirective: undefined}, {violatedDirective: undefined}]) {
    unexpected(cspFailure(failureFixture(), changes));
  }
});

test('missing or mismatched blocked URI and authentication document cannot lend CSP evidence', () => {
  for (const blockedURI of [undefined, '', RUBIK_URL + '&display=swap', 'https://outside.invalid/other.css']) {
    unexpected(cspFailure(failureFixture(), {blockedURI}));
  }
  for (const documentURI of [undefined, '', BASE + '/admin', BASE + '/fr/admin?private=value',
    BASE + '/fr/admin#fragment', 'http://127.0.0.1:8047/fr/admin']) {
    unexpected(cspFailure(failureFixture(), {documentURI}));
  }
  for (const path of ['/', '/en/admin', '/fr/admin/', '/fr/admin?private=value', '/fr/admin#fragment',
    '/fr/admin/seller/applications/5', '/fr/admin/seller/applications/01', '/auth-lookalike']) {
    unexpected(cspFailure(failureFixture({path})));
  }
});

test('actual context page frame navigation and non-null scope are mandatory', () => {
  for (const mismatch of ['context', 'page', 'frame', 'navigation']) {
    const fx = failureFixture(); fx.fail();
    const context = mismatch === 'context' ? {} : fx.context;
    const page = ['context', 'page'].includes(mismatch) ? {} : fx.page;
    const frame = mismatch === 'navigation' ? fx.frame : {};
    const navigationId = fx.diagnostics.navigationStarted({context, page, frame, url: fx.document});
    fx.violation({context, page, frame, navigationId}); unexpected(fx);
  }
  unexpected(cspFailure(failureFixture({missingScope: true})));
  const missingNavigation = failureFixture();
  const second = browserRequest(); missingNavigation.diagnostics.requestStarted(second,
    {...missingNavigation.scope, navigationId: null});
  missingNavigation.at(20); missingNavigation.diagnostics.requestFailed(second, 'csp');
  missingNavigation.violation(); missingNavigation.at(274);
  eq(missingNavigation.classifier.decision(second).classification, 'UNEXPECTED');
  for (const missingContext of [true, false]) {
    const fx = failureFixture(), unscoped = browserRequest();
    fx.diagnostics.requestStarted(unscoped, {context: missingContext ? null : fx.context,
      page: null, frame: null, navigationId: null});
    fx.at(20); fx.diagnostics.requestFailed(unscoped, 'csp'); fx.violation(); fx.at(274);
    eq(fx.classifier.decision(unscoped).classification, 'UNEXPECTED');
  }
});

test('route observations abort attempts receipts responses and cancellation contradict native pre-route CSP', () => {
  for (const contradiction of ['route', 'invoke', 'success', 'failure', 'response200', 'response404', 'cancel']) {
    const fx = cspFailure(failureFixture());
    if (['route', 'invoke', 'success', 'failure'].includes(contradiction)) fx.diagnostics.routeSeen(fx.request);
    if (['invoke', 'success', 'failure'].includes(contradiction)) fx.diagnostics.abortInvoked(fx.request);
    if (contradiction === 'success') { fx.diagnostics.abortSucceeded(fx.request); fx.resourcePolicy.recordIntentionalAbort(fx.request); }
    if (contradiction === 'failure') fx.diagnostics.abortFailed(fx.request, 'fictional-private-error');
    if (contradiction.startsWith('response')) fx.diagnostics.responseReceived(fx.request, Number(contradiction.slice(8)));
    if (contradiction === 'cancel') fx.diagnostics.navigationCancelled(fx.request);
    unexpected(fx);
  }
});

test('same URL distinct request objects are ambiguous within one scope, including exact-request seams', () => {
  for (const exact of [false, true]) {
    const fx = failureFixture(), other = browserRequest();
    fx.diagnostics.requestStarted(other, fx.scope); fx.fail();
    fx.violation(exact ? {request: fx.request} : {});
    unexpected(fx);
    fx.at(274); eq(fx.classifier.decision(other).classification, 'UNEXPECTED');
  }
});

test('identical URLs on different actual pages remain independent CSP and intentional-abort requests', () => {
  const fx = cspFailure(failureFixture()), other = browserRequest(), otherPage = {}, otherFrame = {};
  const navigationId = fx.diagnostics.navigationStarted({context: fx.context, page: otherPage, frame: otherFrame, url: BASE + '/admin'});
  fx.diagnostics.requestStarted(other, {context: fx.context, page: otherPage, frame: otherFrame, navigationId});
  fx.diagnostics.routeSeen(other); fx.diagnostics.abortInvoked(other); fx.diagnostics.requestFailed(other, 'net::ERR_FAILED');
  fx.diagnostics.abortSucceeded(other); fx.resourcePolicy.recordIntentionalAbort(other);
  const csp = expected(fx);
  const aborted = fx.classifier.decision(other);
  eq(aborted.classification, 'EXPECTED_INTENTIONAL_ABORT'); ok(aborted.requestId !== csp.requestId);
  fx.classifier.assertHealthy();
});

test('successful same-object intentional abort stays a separate classification for all four known resources', () => {
  for (const resource of [{url: RUBIK_URL, resourceType: 'stylesheet'}, ...CDN_RESOURCES]) {
    for (const code of ['net::ERR_FAILED', 'net::ERR_BLOCKED_BY_CLIENT', 'net::ERR_BLOCKED_BY_CLIENT.Inspector']) {
      const fx = intentionalFailure(failureFixture({url: resource.url, type: resource.resourceType, code}));
      expected(fx, 'EXPECTED_INTENTIONAL_ABORT');
      eq(fx.diagnostics.requestState(fx.request).csp, []);
    }
  }
});

test('intentional abort accepts a timely delayed receipt but rejects late missing failed or foreign receipts', () => {
  const timely = intentionalFailure(failureFixture({code: 'net::ERR_FAILED'}), {receipt: false});
  eq(timely.classifier.decision(timely.request).classification, 'PENDING');
  timely.at(270); timely.diagnostics.abortSucceeded(timely.request); timely.resourcePolicy.recordIntentionalAbort(timely.request);
  expected(timely, 'EXPECTED_INTENTIONAL_ABORT');
  for (const mode of ['late', 'missing', 'failed', 'foreign-policy', 'diag-only', 'policy-only']) {
    const fx = intentionalFailure(failureFixture({code: 'net::ERR_FAILED'}), {receipt: false});
    if (mode === 'late') fx.at(271);
    if (['late', 'foreign-policy', 'diag-only'].includes(mode)) fx.diagnostics.abortSucceeded(fx.request);
    if (['late', 'policy-only'].includes(mode)) fx.resourcePolicy.recordIntentionalAbort(fx.request);
    if (mode === 'foreign-policy') fx.resourcePolicy.recordIntentionalAbort(browserRequest());
    if (mode === 'failed') fx.diagnostics.abortFailed(fx.request, 'fictional-private-error');
    if (mode === 'late') {
      eq(fx.classifier.decision(fx.request).classification, 'UNEXPECTED'); throws(() => fx.classifier.assertHealthy());
    } else unexpected(fx);
  }
});

test('intentional abort rejects genuine failures late invocation and CSP response or cancellation conflicts', () => {
  for (const code of ['csp', 'net::ERR_ABORTED', 'net::ERR_CONNECTION_REFUSED', 'net::ERR_FAILED extra']) {
    unexpected(intentionalFailure(failureFixture({code})));
  }
  for (const kind of ['late-invocation', 'csp', 'response', 'cancel']) {
    const fx = failureFixture({code: 'net::ERR_FAILED'});
    if (kind === 'late-invocation') {
      fx.fail(); fx.diagnostics.routeSeen(fx.request); fx.diagnostics.abortInvoked(fx.request);
      fx.diagnostics.abortSucceeded(fx.request); fx.resourcePolicy.recordIntentionalAbort(fx.request);
    } else intentionalFailure(fx);
    if (kind === 'csp') fx.violation();
    if (kind === 'response') fx.diagnostics.responseReceived(fx.request, 200);
    if (kind === 'cancel') fx.diagnostics.navigationCancelled(fx.request);
    unexpected(fx);
  }
});

test('late contradictory evidence poisons sealed CSP success before final drain', () => {
  for (const kind of ['route', 'abort', 'response', 'cancel', 'second-request', 'report-violation', 'late-good-violation']) {
    const fx = cspFailure(failureFixture()), accepted = expected(fx); fx.at(275);
    if (['route', 'abort'].includes(kind)) fx.diagnostics.routeSeen(fx.request);
    if (kind === 'abort') {
      fx.diagnostics.abortInvoked(fx.request); fx.diagnostics.abortSucceeded(fx.request);
      fx.resourcePolicy.recordIntentionalAbort(fx.request);
    }
    if (kind === 'response') fx.diagnostics.responseReceived(fx.request, 200);
    if (kind === 'cancel') fx.diagnostics.navigationCancelled(fx.request);
    if (kind === 'second-request') fx.diagnostics.requestStarted(browserRequest(), fx.scope);
    if (kind === 'report-violation') fx.violation({disposition: 'report'});
    if (kind === 'late-good-violation') fx.violation();
    throws(() => fx.classifier.assertHealthy());
    eq(fx.classifier.decision(fx.request).classification, 'UNEXPECTED');
    eq(accepted.classification, 'EXPECTED_CSP_BLOCKED');
  }
});

test('request mutation cannot borrow either the current descriptor or a previously sealed identity', () => {
  for (const mode of ['csp-before', 'csp-after', 'abort-before', 'abort-after']) {
    for (const property of ['url', 'method', 'resourceType']) {
      const fx = failureFixture({code: mode.startsWith('abort') ? 'net::ERR_FAILED' : 'csp'});
      if (mode.startsWith('abort')) intentionalFailure(fx); else cspFailure(fx);
      if (mode.endsWith('after')) expected(fx, mode.startsWith('abort') ? 'EXPECTED_INTENTIONAL_ABORT' : 'EXPECTED_CSP_BLOCKED');
      fx.identity[property] = {url: RUBIK_URL + '&private=fictional', method: 'POST', resourceType: 'script'}[property];
      if (mode.endsWith('after')) { fx.at(fx.time() + 1); throws(() => fx.classifier.assertHealthy()); }
      else unexpected(fx);
    }
  }
  const fx = failureFixture({url: RUBIK_URL + '&unexpected=1'}); fx.fail(); fx.violation();
  fx.identity.url = RUBIK_URL; unexpected(fx);
});

test('unknown external failures and local HTTP404 remain fatal without any expected outcome', () => {
  unexpected(cspFailure(failureFixture({url: 'https://outside.invalid/unexpected.css', code: 'net::ERR_NAME_NOT_RESOLVED'})));
  const fx = failureFixture({url: BASE + '/missing.css', code: 'net::ERR_ABORTED'});
  fx.diagnostics.routeSeen(fx.request); fx.diagnostics.responseReceived(fx.request, 404); fx.fail(); unexpected(fx);
  eq(fx.resourcePolicy.classify(fx.request).action, 'continue');
  eq(fx.resourcePolicy.isExpectedBlockedFailure(fx.request, 'net::ERR_ABORTED'), false);
});

test('resource policy cannot use generic console prose or another request URL as new CSP authority', () => {
  const fx = cspFailure(failureFixture()); expected(fx);
  for (const text of ['csp', 'Content Security Policy violation: style-src-elem',
    'Refused to load the stylesheet because it violates Content Security Policy',
    'Failed to load resource: net::ERR_FAILED']) {
    eq(fx.resourcePolicy.isExpectedBlockedConsole({url: RUBIK_URL, text}), false);
  }
  const other = browserRequest(); fx.diagnostics.requestStarted(other, fx.scope); fx.diagnostics.requestFailed(other, 'csp');
  eq(fx.classifier.decision(other).classification, 'PENDING');
  fx.at(528); eq(fx.classifier.decision(other).classification, 'UNEXPECTED');
});

test('configuration clock regressions duplicate lifecycle and broken sleepers fail closed', async () => {
  for (const settlementMs of [0, 249, 251, 1000, NaN, null]) {
    throws(() => failureFixture({classifierOptions: {settlementMs}}));
  }
  throws(() => createFailureClassifier());
  throws(() => failureFixture({classifierOptions: {clock: null}}));
  throws(() => failureFixture({classifierOptions: {sleep: null}}));
  throws(() => failureFixture({classifierOptions: {diagnostics: null}}));
  throws(() => failureFixture({classifierOptions: {resourcePolicy: null}}));
  const fx = cspFailure(failureFixture()); fx.classifier.decision(fx.request); fx.at(19);
  throws(() => fx.classifier.decision(fx.request));
  for (const badTime of [NaN, Infinity, -1]) {
    const broken = cspFailure(failureFixture()); broken.at(badTime); throws(() => broken.classifier.decision(broken.request));
  }
  const duplicate = failureFixture(); duplicate.fail();
  throws(() => duplicate.diagnostics.requestFailed(duplicate.request));
  throws(() => duplicate.diagnostics.requestStarted(duplicate.request, duplicate.scope));
  let stalledWakes = 0;
  const stalled = cspFailure(failureFixture({classifierOptions: {sleep: async () => { stalledWakes++; }}}));
  assertions++; await assert.rejects(() => stalled.classifier.settle(stalled.request));
  eq(stalledWakes, 1);
  const rejected = cspFailure(failureFixture({classifierOptions: {sleep: async () => { throw new Error('fictional-sleeper-failure'); }}}));
  assertions++; await assert.rejects(() => rejected.classifier.settle(rejected.request));
});

test('decision envelopes remain immutable and sanitized and never substitute an unregistered request', () => {
  const fx = cspFailure(failureFixture()), result = expected(fx);
  eq(Object.keys(result).sort(), ['classification', 'contextId', 'deadline', 'frameId', 'navigationId', 'pageId', 'reason', 'requestId']);
  for (const field of ['url', 'headers', 'postData', 'context', 'page', 'frame']) eq(Object.hasOwn(result, field), false);
  throws(() => { result.classification = 'UNEXPECTED'; });
  throws(() => fx.classifier.decision(browserRequest()));
  const secret = 'fictional-private-decision-value';
  const bad = cspFailure(failureFixture({url: 'https://outside.invalid/' + secret + '?token=' + secret}));
  const rejected = unexpected(bad);
  eq(JSON.stringify(rejected).includes(secret), false);
  eq(JSON.stringify(rejected).includes('token'), false);
  eq(JSON.stringify(result).includes(RUBIK_URL), false);
});
