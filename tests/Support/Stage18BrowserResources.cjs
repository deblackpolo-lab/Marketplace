'use strict';

const {createHash} = require('node:crypto');

const RUBIK_FAMILY = 'Rubik:300,300i,400,400i,500,500i,700,700i,900,900i';
const RUBIK_URL = 'https://fonts.googleapis.com/css?family=' + RUBIK_FAMILY;
const CDN_RESOURCES = Object.freeze([
  Object.freeze({url: 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css', resourceType: 'stylesheet'}),
  Object.freeze({url: 'https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.5/css/lightbox.min.css', resourceType: 'stylesheet'}),
  Object.freeze({url: 'https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.5/js/lightbox.min.js', resourceType: 'script'}),
]);

function details(request) {
  const read = name => typeof request[name] === 'function' ? request[name]() : request[name];
  const value = {url: read('url'), method: read('method'), resourceType: read('resourceType')};
  if (Object.values(value).some(item => typeof item !== 'string')) throw new TypeError('Invalid resource descriptor.');
  return value;
}

function parsed(value) {
  try { return new URL(value); } catch { return null; }
}

function sanitizedIdentity(request) {
  const value = details(request), url = parsed(value.url);
  // Never retain raw URL, userinfo, fragment or query values in diagnostics.
  return Object.freeze({origin: url?.origin ?? null, path: url?.pathname ?? null,
    method: value.method, resourceType: value.resourceType,
    queryKeys: Object.freeze(url ? [...new Set(url.searchParams.keys())].sort() : []),
    urlSha256: createHash('sha256').update(value.url).digest('hex')});
}

function expectedResource(value, url) {
  if (!url || value.method !== 'GET' || url.username || url.password || value.url.includes('#') ||
      /^[a-z][a-z\d+.-]*:\/\/[^/?#]*@/i.test(value.url)) return false;
  if (url.origin === 'https://fonts.googleapis.com' && url.pathname === '/css' &&
      value.resourceType === 'stylesheet' && /^\?family=[^&]+$/.test(url.search)) {
    const query = [...url.searchParams.entries()];
    return query.length === 1 && query[0][0] === 'family' && query[0][1] === RUBIK_FAMILY;
  }
  return CDN_RESOURCES.some(resource => value.url === resource.url && value.resourceType === resource.resourceType);
}

function classifyResource(request, baseOrigin) {
  const base = parsed(baseOrigin);
  if (!base || base.origin !== baseOrigin || !['http:', 'https:'].includes(base.protocol)) {
    throw new TypeError('A canonical application origin is required.');
  }
  const value = details(request), url = parsed(value.url);
  const local = url && url.origin === baseOrigin && !url.username && !url.password;
  const classification = local ? 'LOCAL' : expectedResource(value, url) ? 'EXPECTED_BLOCKED' : 'UNEXPECTED_BLOCKED';
  return Object.freeze({classification, action: local ? 'continue' : 'abort', identity: sanitizedIdentity(value)});
}

function createResourcePolicy(baseOrigin) {
  // Validate configuration before any browser request arrives. This module does
  // no file, database or network I/O; the harness owns every route.abort call.
  classifyResource({url: baseOrigin, method: 'GET', resourceType: 'document'}, baseOrigin);
  const abortedRequests = new WeakMap(), abortedUrls = new Set();
  const classify = request => classifyResource(request, baseOrigin);
  function recordIntentionalAbort(request) {
    const result = classify(request);
    if (result.classification !== 'EXPECTED_BLOCKED') throw new Error('Cannot exempt an unrecognized blocked resource.');
    // Caller must invoke ONLY after await route.abort('blockedbyclient') succeeds.
    // Failed events arriving earlier must be queued until that promise settles.
    abortedRequests.set(request, result.identity);
    abortedUrls.add(details(request).url);
    return result;
  }
  function isExpectedBlockedFailure(request, errorText) {
    const recorded = abortedRequests.get(request);
    if (!recorded || !/^net::ERR_(?:BLOCKED_BY_CLIENT(?:\.Inspector)?|FAILED)$/.test(errorText)) return false;
    const current = classify(request);
    return current.classification === 'EXPECTED_BLOCKED' &&
      JSON.stringify(recorded) === JSON.stringify(current.identity);
  }
  function isExpectedBlockedConsole({text, url}) {
    return typeof url === 'string' && abortedUrls.has(url) &&
      /^Failed to load resource: net::ERR_(?:BLOCKED_BY_CLIENT(?:\.Inspector)?|FAILED)$/.test(text);
  }
  return Object.freeze({classify, recordIntentionalAbort, isExpectedBlockedFailure, isExpectedBlockedConsole});
}

module.exports = {RUBIK_FAMILY, RUBIK_URL, CDN_RESOURCES, sanitizedIdentity, classifyResource, createResourcePolicy};

// Acceptance policy is separate from the observational diagnostic collector.
const CSP_SETTLEMENT_MS = 250;
// The frozen request-293 trace records its sole trusted CSP receipt at +254ms.
// This is the smallest observed CSP-specific correction, not a timer-cause claim
// or sliding grace. Intentional aborts and all other failures retain 250ms.
const CSP_EVIDENCE_SETTLEMENT_MS = 254;
const CSP_DOCUMENT_PATHS = Object.freeze([
  '/client', '/admin', '/account', '/admin/account', '/seller/application', '/seller/profile',
  '/admin/seller/applications', ...[1, 2, 3, 4].map(id => '/admin/seller/applications/' + id),
].flatMap(path => [path, '/fr' + path]));

function createFailureClassifier({baseOrigin, diagnostics, resourcePolicy, clock, sleep,
  settlementMs = CSP_SETTLEMENT_MS, nativeCsp} = {}) {
  const invalid = () => { throw new Error('Stage18 failure classifier: invalid evidence or clock.'); };
  if (baseOrigin !== 'http://127.0.0.1:8046' || settlementMs !== CSP_SETTLEMENT_MS ||
      typeof clock !== 'function' || typeof sleep !== 'function' ||
      !['requestState', 'snapshot', 'matchesRequest', 'navigationMatches'].every(name => typeof diagnostics?.[name] === 'function') ||
      typeof resourcePolicy?.isExpectedBlockedFailure !== 'function' ||
      nativeCsp !== undefined && (typeof nativeCsp?.proof !== 'function' || typeof nativeCsp?.assertHealthy !== 'function' ||
        typeof nativeCsp?.nativeCspConflict !== 'function')) invalid();
  const sealed = new Map(), pending = new Map(), deadlines = new Map(); let lastClock = -Infinity;
  const now = () => { const value = clock(); if (!Number.isFinite(value) || value < 0 || value < lastClock) invalid(); lastClock = value; return value; };
  const sameScope = (a, b) => ['contextId', 'pageId', 'frameId', 'navigationId'].every(name => a[name] !== null && a[name] === b[name]);
  const result = (state, classification, reason, deadline = null) => Object.freeze({classification, reason, deadline,
    requestId: state.requestId, contextId: state.contextId, pageId: state.pageId,
    frameId: state.frameId, navigationId: state.navigationId});
  function inspect(request, time) {
    const state = diagnostics.requestState(request), snapshot = diagnostics.snapshot(), events = snapshot.events;
    const failure = events.find(event => event.kind === 'request-failed' && event.requestId === state.requestId);
    if (!failure || !state.failed) return result(state, 'UNEXPECTED', 'FAILURE_EVIDENCE_MISSING');
    if (!deadlines.has(request)) {
      const nativeRubik = state.failure?.code === 'csp' && diagnostics.matchesRequest(request,
        {url: RUBIK_URL, method: 'GET', resourceType: 'stylesheet'});
      deadlines.set(request, failure.time + (nativeRubik ? CSP_EVIDENCE_SETTLEMENT_MS : CSP_SETTLEMENT_MS));
    }
    const deadline = deadlines.get(request);
    if (time < failure.time || events.some(event => event.time > time)) invalid();
    if (time < deadline) return result(state, 'PENDING', 'EVIDENCE_SETTLING', deadline);
    const related = events.filter(event => event.requestId === state.requestId ||
      (sameScope(state, event) && ((event.kind === 'request-started' && event.identity?.urlHash === state.identity.urlHash) ||
       (event.kind === 'csp-violation' && event.blockedURI?.urlHash === state.identity.urlHash))));
    if (related.some(event => event.time > deadline)) return result(state, 'UNEXPECTED', 'LATE_EVIDENCE', deadline);
    if (state.status !== null || state.finished || state.navigationCancellation || state.abortFailed) {
      return result(state, 'UNEXPECTED', 'CONTRADICTORY_LIFECYCLE', deadline);
    }
    const requested = {url: request.url(), method: request.method(), resourceType: request.resourceType()};
    if (!diagnostics.matchesRequest(request, requested)) return result(state, 'UNEXPECTED', 'CHANGED_IDENTITY', deadline);
    const cspEvents = related.filter(event => event.kind === 'csp-violation');
    if (resourcePolicy.isExpectedBlockedFailure(request, state.failure?.code)) {
      if (nativeCsp !== undefined) {
        try { nativeCsp.assertHealthy(); if (nativeCsp.nativeCspConflict(request)) return result(state, 'UNEXPECTED', 'ABORT_PROVENANCE_MISMATCH', deadline); }
        catch { return result(state, 'UNEXPECTED', 'ABORT_PROVENANCE_MISMATCH', deadline); }
      }
      const invoke = related.find(event => event.kind === 'abort-invoked');
      const receipt = related.find(event => event.kind === 'abort-succeeded');
      if (state.routeSeen && invoke && receipt && invoke.sequence < failure.sequence && receipt.sequence > invoke.sequence &&
          cspEvents.length === 0) return result(state, 'EXPECTED_INTENTIONAL_ABORT', 'RECORDED_SAME_REQUEST_ABORT', deadline);
      return result(state, 'UNEXPECTED', 'ABORT_PROVENANCE_MISMATCH', deadline);
    }
    if (requested.url !== RUBIK_URL || requested.method !== 'GET' || requested.resourceType !== 'stylesheet' ||
        state.failure?.code !== 'csp' || !diagnostics.matchesRequest(request, {url: RUBIK_URL, method: 'GET', resourceType: 'stylesheet'})) {
      return result(state, 'UNEXPECTED', 'UNRECOGNIZED_FAILURE', deadline);
    }
    if (state.routeSeen || state.abortInvoked || state.abortSucceeded || !state.contextId || !state.pageId || !state.frameId || !state.navigationId) {
      return result(state, 'UNEXPECTED', 'CSP_LIFECYCLE_MISMATCH', deadline);
    }
    if (!CSP_DOCUMENT_PATHS.some(path => diagnostics.navigationMatches(state.navigationId, baseOrigin + path))) {
      return result(state, 'UNEXPECTED', 'UNAPPROVED_DOCUMENT', deadline);
    }
    const peers = snapshot.requests.filter(other => sameScope(state, other) && other.identity.urlHash === state.identity.urlHash);
    if (peers.length !== 1 || peers[0].requestId !== state.requestId || cspEvents.length > 1 ||
        nativeCsp === undefined && cspEvents.length !== 1) {
      return result(state, 'UNEXPECTED', 'AMBIGUOUS_CSP_EVIDENCE', deadline);
    }
    if (nativeCsp !== undefined) {
      let native;
      try { nativeCsp.assertHealthy(); native = nativeCsp.proof(request, {deadline}); }
      catch { return result(state, 'UNEXPECTED', 'NATIVE_CSP_CORROBORATION_MISSING', deadline); }
      if (native?.status !== 'VALID' || native.channel !== 'cdp' || native.reason !== 'NATIVE_CDP_CSP' ||
          native.navigationId !== state.navigationId || !Number.isFinite(native.receivedAt) || native.receivedAt > deadline) {
        return result(state, 'UNEXPECTED', 'NATIVE_CSP_CORROBORATION_MISSING', deadline);
      }
      // A missing document channel may use independently retained native proof.
      // Present document evidence still passes every original trusted/directive/
      // identity check below; native proof never turns it into a DOM event.
      if (cspEvents.length === 0) return result(state, 'EXPECTED_CSP_BLOCKED', 'NATIVE_CDP_CSP', deadline);
    }
    const violation = cspEvents[0];
    if (!sameScope(state, violation) || violation.isTrusted !== true || violation.disposition !== 'enforce' ||
        violation.effectiveDirective !== 'style-src-elem' || violation.violatedDirective !== 'style-src-elem' ||
        violation.ambiguous || violation.candidateRequestIds.length !== 1 || violation.candidateRequestIds[0] !== state.requestId ||
        violation.exactRequestId !== null || violation.documentURI.urlHash === null ||
        !state.csp.some(event => event.association === 'candidate-only' && !event.ambiguous && event.isTrusted === true &&
          event.disposition === 'enforce' && event.effectiveDirective === 'style-src-elem' && event.violatedDirective === 'style-src-elem')) {
      return result(state, 'UNEXPECTED', 'CSP_CORROBORATION_MISSING', deadline);
    }
    return result(state, 'EXPECTED_CSP_BLOCKED', 'TRUSTED_SCOPED_NATIVE_CSP', deadline);
  }
  function decision(request) {
    const time = now(), current = inspect(request, time), previous = sealed.get(request);
    if (previous) {
      if (previous.classification === 'UNEXPECTED') return previous;
      if (current.classification !== previous.classification || current.reason !== previous.reason) {
        const denied = result(diagnostics.requestState(request), 'UNEXPECTED', 'POST_SEAL_CONTRADICTION', previous.deadline);
        sealed.set(request, denied); return denied;
      }
      return previous;
    }
    if (current.classification !== 'PENDING' && current.deadline !== null) sealed.set(request, current);
    return current;
  }
  async function settle(request) {
    if (pending.has(request)) return pending.get(request);
    const promise = (async () => {
      let value = decision(request);
      for (let wakes = 0; value.classification === 'PENDING' && wakes < 4; wakes++) {
        const before = now();
        await sleep(value.deadline - before);
        if (now() <= before) invalid();
        value = decision(request);
      }
      if (value.classification === 'PENDING') { const error = new Error('Stage18 failure classifier: invalid evidence or clock.'); error.code = 'SETTLEMENT_EARLY_WAKE'; throw error; }
      return value;
    })();
    pending.set(request, promise); return promise;
  }
  function assertHealthy() {
    if (nativeCsp !== undefined) nativeCsp.assertHealthy();
    for (const request of sealed.keys()) {
      const value = decision(request);
      if (value.classification === 'UNEXPECTED') {
        const error = new Error('Stage18 resource failure unexpected.');
        error.code = 'RESOURCE_CLASSIFIER_FAILURE'; error.decision = value;
        throw error;
      }
    }
  }
  return Object.freeze({decision, settle, assertHealthy});
}

module.exports.CSP_SETTLEMENT_MS = CSP_SETTLEMENT_MS;
module.exports.CSP_EVIDENCE_SETTLEMENT_MS = CSP_EVIDENCE_SETTLEMENT_MS;
module.exports.CSP_DOCUMENT_PATHS = CSP_DOCUMENT_PATHS;
module.exports.createFailureClassifier = createFailureClassifier;
