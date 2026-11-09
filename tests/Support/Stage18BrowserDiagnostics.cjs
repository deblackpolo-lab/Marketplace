'use strict';

const {createHmac, randomBytes} = require('node:crypto');

const RESOURCE_TYPES = new Set(['document', 'stylesheet', 'image', 'media', 'font', 'script',
  'texttrack', 'xhr', 'fetch', 'eventsource', 'websocket', 'manifest', 'other']);
const METHODS = new Set(['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS']);
const DIRECTIVES = new Set(['default-src', 'style-src', 'style-src-elem', 'style-src-attr',
  'script-src', 'script-src-elem', 'script-src-attr', 'font-src', 'img-src', 'connect-src',
  'frame-src', 'frame-ancestors', 'child-src', 'worker-src', 'media-src', 'object-src',
  'base-uri', 'form-action', 'manifest-src', 'sandbox', 'upgrade-insecure-requests']);
const PUBLIC_ORIGINS = ['https://fonts.googleapis.com', 'https://fonts.gstatic.com', 'https://cdnjs.cloudflare.com'];
const PUBLIC_PATHS = ['/css', '/ajax/libs/font-awesome/6.5.1/css/all.min.css',
  '/ajax/libs/lightbox2/2.11.5/css/lightbox.min.css', '/ajax/libs/lightbox2/2.11.5/js/lightbox.min.js'];
const ERROR_CODES = new Set(['FAILED', 'BLOCKED_BY_CLIENT', 'BLOCKED_BY_CLIENT.Inspector', 'BLOCKED_BY_CSP',
  'ABORTED', 'CONNECTION_REFUSED', 'NAME_NOT_RESOLVED', 'INTERNET_DISCONNECTED', 'TIMED_OUT',
  'CONNECTION_CLOSED', 'CONNECTION_RESET', 'ADDRESS_UNREACHABLE', 'CERT_AUTHORITY_INVALID',
  'SSL_PROTOCOL_ERROR', 'NETWORK_CHANGED', 'EMPTY_RESPONSE'].map(code => 'net::ERR_' + code));
// Exact Playwright failure text observed in the coordinator's offline Chromium CSP proof.
// Preserve its actual value; this is diagnostic vocabulary, not a policy exception.
ERROR_CODES.add('csp');
const fail = () => { throw new TypeError('Stage18 diagnostics: invalid input or lifecycle.'); };
const isObject = value => value !== null && (typeof value === 'object' || typeof value === 'function');
const freeze = value => {
  if (value && typeof value === 'object' && !Object.isFrozen(value)) {
    Object.values(value).forEach(freeze); Object.freeze(value);
  }
  return value;
};
const read = (object, name) => typeof object[name] === 'function' ? object[name]() : object[name];

/**
 * Pure, observational evidence collector; no browser listeners, route actions or I/O.
 * The adapter supplies actual Request/context/page/frame objects and a monotonic clock.
 * Call requestStarted first; routeSeen -> abortInvoked -> abortSucceeded only around
 * the actual awaited abort. Failure may precede abort completion: requestState always
 * reevaluates current evidence. navigationStarted returns a generated navigation ID;
 * omitted IDs use the frame's latest registered navigation (or null if unavailable).
 * CSP events without an actual Request have scoped candidate IDs, NEVER exact identity.
 * isTrusted must be the native DOM boolean; missing/false cannot support CSP. The
 * optional CSP request seam is for an independently established native association,
 * never a Request selected by URL. Contradictory URL/document claims are rejected.
 * Console/page errors retain only strict enums/codes and keyed opaque fingerprints.
 * key is an optional >=32-byte test seam; production evidence gets a random run key.
 * knownPaths/localOrigins are trusted fixed-source configuration, never user input.
 * Every classification is observedOnly/suppressFailure:false; this is NOT a policy.
 */
function createBrowserDiagnostics({sink, now, key = randomBytes(32), localOrigins = [], knownPaths = []} = {}) {
  if (typeof sink !== 'function' || typeof now !== 'function' || !Buffer.isBuffer(key) || key.length < 32 ||
      !Array.isArray(localOrigins) || !Array.isArray(knownPaths)) fail();
  const secret = Buffer.from(key), origins = new Set(PUBLIC_ORIGINS), paths = new Set(PUBLIC_PATHS);
  const local = new Set();
  for (const value of localOrigins) {
    let url; try { url = new URL(value); } catch { fail(); }
    if (!['http:', 'https:'].includes(url.protocol) || url.origin !== value || url.username || url.password) fail();
    origins.add(value); local.add(value);
  }
  for (const path of knownPaths) {
    if (typeof path !== 'string' || !/^\/[A-Za-z0-9/_.-]*$/.test(path)) fail();
    paths.add(path);
  }
  const digest = value => typeof value === 'string' ? createHmac('sha256', secret).update(value).digest('hex') : null;
  function identity(raw) {
    let url; try { if (typeof raw === 'string') url = new URL(raw); } catch { /* opaque */ }
    const http = url && ['http:', 'https:'].includes(url.protocol);
    return freeze({protocol: http ? url.protocol.slice(0, -1) : url ? 'other' : 'invalid',
      origin: http && origins.has(url.origin) ? url.origin : null,
      originHash: http ? digest(url.origin) : null,
      path: http && paths.has(url.pathname) ? url.pathname : null,
      pathHash: http ? digest(url.pathname) : null, local: !!http && local.has(url.origin),
      urlHash: digest(raw)});
  }
  function errorIdentity(raw) {
    // No substring extraction: suffixes, prefixes and arbitrary free text stay opaque.
    const code = ERROR_CODES.has(raw) ? raw : null;
    return freeze({code, rawHash: code === null ? digest(raw) : null, available: typeof raw === 'string' && raw.length > 0});
  }
  const contexts = new WeakMap(), pages = new WeakMap(), frames = new WeakMap(), requests = new WeakMap();
  const pageContexts = new Map(), framePages = new Map(), currentNavigations = new Map(), navigations = new Map();
  const records = new Map(), events = [], violations = [];
  let sequence = 0, lastTime = -Infinity, nextContext = 0, nextPage = 0, nextFrame = 0, nextRequest = 0, nextNavigation = 0;
  function contextId(context) {
    if (!isObject(context)) fail();
    if (!contexts.has(context)) contexts.set(context, 'context-' + ++nextContext);
    return contexts.get(context);
  }
  function pageId(page, context) {
    if (!isObject(page)) fail();
    const cid = context === undefined || context === null ? null : contextId(context);
    if (!pages.has(page)) { pages.set(page, 'page-' + ++nextPage); pageContexts.set(pages.get(page), cid); }
    const id = pages.get(page), old = pageContexts.get(id);
    if (old !== null && cid !== null && old !== cid) fail();
    if (old === null && cid !== null) pageContexts.set(id, cid);
    return id;
  }
  function scope({context, page, frame, navigationId} = {}) {
    const pid = page == null ? null : pageId(page, context);
    const cid = context == null ? (pid ? pageContexts.get(pid) : null) : contextId(context);
    let fid = null;
    if (frame != null) {
      if (!isObject(frame)) fail();
      if (!frames.has(frame)) { frames.set(frame, 'frame-' + ++nextFrame); framePages.set(frames.get(frame), pid); }
      fid = frames.get(frame);
      if (framePages.get(fid) !== pid) fail();
    }
    const nid = navigationId === undefined ? (currentNavigations.get(fid || pid) || null) : navigationId;
    if (nid !== null) {
      const navigation = navigations.get(nid);
      if (!navigation || navigation.contextId !== cid || navigation.pageId !== pid || navigation.frameId !== fid) fail();
    }
    return {contextId: cid, pageId: pid, frameId: fid, navigationId: nid};
  }
  function emit(kind, data) {
    const time = now();
    if (!Number.isFinite(time) || time < 0 || time < lastTime) fail();
    lastTime = time;
    const event = freeze({sequence: ++sequence, time, kind, ...data});
    events.push(event); sink(event); return event;
  }
  function navigationStarted(input) {
    const location = scope({...input, navigationId: null}), id = 'navigation-' + ++nextNavigation;
    if (location.contextId === null || location.pageId === null) fail();
    const document = identity(input.url);
    navigations.set(id, {...location, document}); currentNavigations.set(location.frameId || location.pageId, id);
    emit('navigation-started', {...location, navigationId: id, document});
    return id;
  }
  function get(request) { const value = isObject(request) && requests.get(request); if (!value) fail(); return value; }
  function requestStarted(request, input = {}) {
    if (!isObject(request) || requests.has(request)) fail();
    const method = read(request, 'method'), type = read(request, 'resourceType');
    const record = {requestId: 'request-' + ++nextRequest, ...scope(input), identity: identity(read(request, 'url')),
      method: METHODS.has(method) ? method : 'other', resourceType: RESOURCE_TYPES.has(type) ? type : 'other',
      routeSeen: false, abortInvoked: false, abortSucceeded: false, abortFailed: false,
      failed: false, finished: false, failure: null, status: null, navigationCancellation: null, eventSequences: []};
    requests.set(request, record); records.set(record.requestId, record);
    return requestEvent('request-started', record, {identity: record.identity, method: record.method, resourceType: record.resourceType});
  }
  function requestEvent(kind, record, extra = {}) {
    const event = emit(kind, {requestId: record.requestId, contextId: record.contextId, pageId: record.pageId,
      frameId: record.frameId, navigationId: record.navigationId, ...extra});
    record.eventSequences.push(event.sequence); return event;
  }
  function routeSeen(request) { const r = get(request); if (r.routeSeen) fail(); r.routeSeen = true; return requestEvent('route-seen', r); }
  function abortInvoked(request) { const r = get(request); if (!r.routeSeen || r.abortInvoked) fail(); r.abortInvoked = true; return requestEvent('abort-invoked', r); }
  function abortSucceeded(request) {
    const r = get(request); if (!r.abortInvoked || r.abortSucceeded || r.abortFailed) fail();
    r.abortSucceeded = true; return requestEvent('abort-succeeded', r);
  }
  function abortFailed(request, errorText) {
    const r = get(request); if (!r.abortInvoked || r.abortSucceeded || r.abortFailed) fail();
    r.abortFailed = true; return requestEvent('abort-failed', r, {error: errorIdentity(errorText)});
  }
  function requestFailed(request, errorText) {
    const r = get(request); if (r.failed || r.finished) fail();
    if (errorText === undefined) errorText = read(request, 'failure')?.errorText;
    r.failed = true; r.failure = errorIdentity(errorText);
    return requestEvent('request-failed', r, {failure: r.failure});
  }
  function requestFinished(request) {
    const r = get(request); if (r.finished || r.failed) fail(); r.finished = true; return requestEvent('request-finished', r);
  }
  function responseReceived(request, status) {
    const r = get(request); if (!Number.isInteger(status) || status < 100 || status > 599 || r.status !== null) fail();
    r.status = status; return requestEvent('response', r, {status});
  }
  function navigationCancelled(request, reason = 'superseded') {
    const r = get(request); if (!['superseded', 'page-closed', 'frame-detached'].includes(reason) || r.navigationCancellation) fail();
    r.navigationCancellation = reason; return requestEvent('navigation-cancelled', r, {reason});
  }
  const sameScope = (a, b) => a.contextId !== null && a.pageId !== null && a.navigationId !== null &&
    ['contextId', 'pageId', 'frameId', 'navigationId'].every(name => a[name] === b[name]);
  function candidates(violation) {
    const navigation = navigations.get(violation.navigationId);
    if (!navigation || violation.documentURI.urlHash === null ||
        navigation.document.urlHash !== violation.documentURI.urlHash) return [];
    return [...records.values()].filter(r => sameScope(r, violation) && r.identity.urlHash !== null &&
      r.identity.urlHash === violation.blockedURI.urlHash).map(r => r.requestId);
  }
  function directive(value) { return DIRECTIVES.has(value) ? value : null; }
  function cspViolation(input) {
    const value = {...scope(input), blockedURI: identity(input.blockedURI), documentURI: identity(input.documentURI),
      effectiveDirective: directive(input.effectiveDirective), violatedDirective: directive(input.violatedDirective),
      disposition: ['enforce', 'report'].includes(input.disposition) ? input.disposition : 'unknown',
      isTrusted: typeof input.isTrusted === 'boolean' ? input.isTrusted : null,
      exactRequestId: null};
    if (input.request !== undefined) {
      const r = get(input.request);
      if (!sameScope(r, value) || !candidates(value).includes(r.requestId)) fail();
      value.exactRequestId = r.requestId;
    }
    violations.push(value);
    const ids = candidates(value);
    return emit('csp-violation', {...value, association: value.exactRequestId ? 'exact-request' : 'candidate-only',
      candidateRequestIds: ids, ambiguous: !value.exactRequestId && ids.length !== 1});
  }
  function consoleMessage(input) {
    const text = input.text, error = errorIdentity(text), location = scope(input);
    let category = 'opaque', status = null, code = error.code, cspDirective = null;
    if (typeof text === 'string') {
      const resource = /^Failed to load resource: (net::ERR_[A-Z][A-Z0-9_]{0,63}(?:\.Inspector)?)$/.exec(text);
      const http = /^Failed to load resource: the server responded with a status of ([45][0-9]{2}) \([A-Za-z ]{1,40}\)$/.exec(text);
      // Only an exact machine-readable directive is accepted; free prose stays opaque.
      const csp = /^Content Security Policy violation: ([a-z-]+)$/.exec(text);
      if (code === 'csp') category = 'csp';
      else if ((resource && ERROR_CODES.has(resource[1])) || code) { category = 'network-error'; code = resource ? resource[1] : code; }
      else if (http) { category = 'http-error'; status = Number(http[1]); }
      else if (csp && directive(csp[1])) { category = 'csp'; cspDirective = csp[1]; }
    }
    return emit('console', {...location, type: ['log', 'debug', 'info', 'error', 'warning', 'assert'].includes(input.type) ? input.type : 'other',
      category, code, status, directive: cspDirective, textHash: digest(text), location: identity(input.url)});
  }
  function pageError(input) {
    return emit('page-error', {...scope(input), category: 'page-error', error: errorIdentity(input.message)});
  }
  function requestState(request) {
    const r = get(request), related = violations.filter(v => v.exactRequestId ?
      v.exactRequestId === r.requestId : candidates(v).includes(r.requestId));
    const csp = related.map(v => ({association: v.exactRequestId === r.requestId ? 'exact-request' : 'candidate-only',
      candidateRequestIds: candidates(v), ambiguous: !v.exactRequestId && candidates(v).length !== 1,
      disposition: v.disposition, isTrusted: v.isTrusted,
      effectiveDirective: v.effectiveDirective, violatedDirective: v.violatedDirective}));
    const code = r.failure?.code;
    const stage = kind => r.eventSequences.find(sequence => events[sequence - 1].kind === kind);
    const invocationBeforeFailure = stage('abort-invoked') < stage('request-failed');
    const typeDirectives = {stylesheet: ['style-src', 'style-src-elem'], font: ['font-src'],
      script: ['script-src', 'script-src-elem'], image: ['img-src'], media: ['media-src'],
      fetch: ['connect-src'], xhr: ['connect-src'], websocket: ['connect-src'],
      eventsource: ['connect-src'], manifest: ['manifest-src']};
    const relevantDirective = value => value === 'default-src' || (typeDirectives[r.resourceType] || []).includes(value);
    let classification = 'PENDING';
    if (r.status >= 400) classification = 'GENUINE_FAILURE';
    else if (r.failed) {
      const supported = csp.filter(v => !v.ambiguous && v.isTrusted === true && v.disposition === 'enforce' &&
        relevantDirective(v.effectiveDirective || v.violatedDirective));
      if (r.navigationCancellation && r.abortInvoked) classification = 'AMBIGUOUS';
      else if (r.abortSucceeded && invocationBeforeFailure && /^net::ERR_(?:FAILED|BLOCKED_BY_CLIENT(?:\.Inspector)?|ABORTED)$/.test(code || '')) classification = 'INTENTIONAL_ABORT';
      else if (r.abortInvoked && !invocationBeforeFailure) classification = 'AMBIGUOUS';
      else if (r.navigationCancellation && code === 'net::ERR_ABORTED') classification = 'NAVIGATION_CANCELLED';
      else if (supported.length && (code === 'csp' || /^net::ERR_(?:FAILED|BLOCKED_BY_CSP|BLOCKED_BY_CLIENT(?:\.Inspector)?)$/.test(code || ''))) classification = 'CSP_SUPPORTED';
      else if (!code || code === 'csp' || /^net::ERR_(?:FAILED|BLOCKED_BY_CSP|BLOCKED_BY_CLIENT(?:\.Inspector)?|ABORTED)$/.test(code)) classification = 'AMBIGUOUS';
      else classification = 'GENUINE_FAILURE';
    } else if (r.finished) classification = 'COMPLETED';
    return freeze({...r, eventSequences: [...r.eventSequences], csp, classification, observedOnly: true, suppressFailure: false});
  }
  // Boolean identity queries expose no raw URLs or HMAC key to policy consumers.
  function matchesRequest(request, expected) {
    const r = get(request);
    return !!expected && typeof expected.url === 'string' &&
      r.identity.urlHash === identity(expected.url).urlHash &&
      r.identity.urlHash === identity(read(request, 'url')).urlHash &&
      r.method === expected.method && r.resourceType === expected.resourceType &&
      read(request, 'method') === expected.method && read(request, 'resourceType') === expected.resourceType;
  }
  function navigationMatches(id, url) {
    const navigation = navigations.get(id);
    return !!navigation && typeof url === 'string' && navigation.document.urlHash === identity(url).urlHash;
  }
  function snapshot() {
    return freeze({events: [...events], requests: [...records.values()].map(r => ({...r, eventSequences: [...r.eventSequences]})),
      counts: {contexts: nextContext, pages: nextPage, frames: nextFrame, navigations: nextNavigation,
      requests: nextRequest, events: events.length, cspViolations: violations.length}});
  }
  return Object.freeze({contextId, pageId, navigationStarted, requestStarted, routeSeen, abortInvoked, abortSucceeded,
    abortFailed, requestFailed, requestFinished, responseReceived, navigationCancelled, cspViolation, consoleMessage,
    pageError, requestState, matchesRequest, navigationMatches, snapshot});
}

module.exports = {createBrowserDiagnostics};

/**
 * Pure native-CSP ledger. The adapter owns the dedicated public CDPSession,
 * enables capture before navigation, and passes actual page/frame/Request objects.
 * Playwright has no public CDP request ID for these failures (timing is zero).
 * Association therefore requires unique records in BOTH complete scoped ledgers;
 * it is never an alleged direct RequestID join and never a DOM violation.
 * Per-channel commit order is preserved; their relative delivery order may vary.
 * Restored/reused loaders (including BFCache) are unqualified and fail closed.
 */
let nativeObserverSerial = 0;
function createNativeCspObserver({context, page, frame, session, clock, sink = () => {}} = {}) {
  const {RUBIK_URL} = require('./Stage18BrowserResources.cjs');
  const invalid = () => { throw new TypeError('Stage18 native CSP: invalid input or lifecycle.'); };
  if (![context, page, frame, session].every(isNativeObject) || typeof clock !== 'function' || typeof sink !== 'function' ||
      typeof page.mainFrame !== 'function' || page.mainFrame() !== frame || page.context() !== context ||
      page.frames().length !== 1 || page.frames()[0] !== frame) invalid();
  const sessionId = 'native-session-' + ++nativeObserverSerial, key = randomBytes(32);
  const requests = new Map(), native = [], failures = [], responses = [], finishes = [], pwCommits = [], cdpCommits = [];
  const previouslyValid = new Set(), seenLoaders = new Set();
  let root = null, readyAt = null, phase = 'initial', pendingNavigation = false, fatal = null;
  let lastTime = -Infinity, sequence = 0;
  const now = () => { const time = clock(); if (!Number.isFinite(time) || time < 0 || time < lastTime) invalid(); lastTime = time; return time; };
  const id = value => typeof value === 'string' && value.length > 0 && value.length <= 512 && !/[\x00-\x20\x7f]/.test(value);
  const navigationId = value => typeof value === 'string' && /^navigation-[1-9][0-9]*$/.test(value);
  const hash = value => typeof value === 'string' ? createHmac('sha256', key).update(value).digest('hex') : null;
  const emit = (kind, extra = {}) => {
    const event = Object.freeze({kind, channel: 'cdp', sessionId, sequence: ++sequence, time: now(), ...extra});
    sink(event); return event.time;
  };
  function invalidate() {
    if (fatal === null) { fatal = 'NATIVE_CAPTURE_INVALID'; emit('native-invalid'); }
  }
  const live = () => { if (phase !== 'ready' || fatal) { invalidate(); return false; } return true; };
  function ready(tree) {
    if (phase !== 'initial' || !tree?.frame || tree.childFrames || tree.frame.url !== 'about:blank' ||
        !id(tree.frame.id) || !id(tree.frame.loaderId) || tree.frame.parentId) { invalidate(); return; }
    root = tree.frame.id; seenLoaders.add(tree.frame.loaderId);
    phase = 'ready'; readyAt = emit('native-ready', {frameHash: hash(root)});
  }
  function navigationPending() {
    if (!live()) return;
    pendingNavigation = true; emit('native-navigation-pending');
  }
  function playwrightCommitted(input) {
    if (!live()) return;
    if (!input || input.frame !== frame || typeof input.url !== 'string' || !navigationId(input.navigationId) ||
        pwCommits.some(c => c.navigationId === input.navigationId)) { invalidate(); return; }
    pendingNavigation = false;
    const commit = {url: input.url, navigationId: input.navigationId};
    commit.time = emit('native-playwright-commit', {navigationId: commit.navigationId, documentHash: hash(commit.url)});
    pwCommits.push(commit);
  }
  function requestStarted(request, {navigationId: currentNavigationId = null} = {}) {
    if (!live()) return;
    if (!isNativeObject(request) || requests.has(request) || currentNavigationId !== null && !navigationId(currentNavigationId)) { invalidate(); return; }
    try {
      const record = {request, url: request.url(), method: request.method(), type: request.resourceType(),
        navigationId: currentNavigationId, nav: pwCommits.length, pending: pendingNavigation, frame: request.frame()};
      if (record.frame !== frame || record.frame.page() !== page ||
          ![record.url, record.method, record.type].every(v => typeof v === 'string')) { invalidate(); return; }
      record.time = emit('native-playwright-request', {requestId: 'native-pw-' + (requests.size + 1), navigationId: currentNavigationId,
        urlHash: hash(record.url), mainFrame: true});
      requests.set(request, record);
    } catch { invalidate(); }
  }
  function nativeEvent(source, kind, event) {
    if (source !== session || !live()) { invalidate(); return; }
    if (kind === 'Page.frameNavigated') {
      const f = event?.frame;
      if (!f || f.id !== root || f.parentId || !id(f.loaderId) || typeof f.url !== 'string' ||
          event.type === 'BackForwardCacheRestore' || seenLoaders.has(f.loaderId)) { invalidate(); return; }
      seenLoaders.add(f.loaderId);
      const commit = {frameId: f.id, loaderId: f.loaderId, url: f.url};
      commit.time = emit('native-document-commit', {frameHash: hash(f.id), loaderHash: hash(f.loaderId), documentHash: hash(f.url)});
      commit.sequence = sequence;
      cdpCommits.push(commit); return;
    }
    if (!id(event?.requestId)) { invalidate(); return; }
    if (kind === 'Network.requestWillBeSent') {
      if (!event.request || typeof event.request.url !== 'string' || typeof event.request.method !== 'string' ||
          typeof event.type !== 'string' || event.frameId !== root || !id(event.loaderId) || typeof event.documentURL !== 'string') {
        invalidate(); return;
      }
      const record = {id: event.requestId, url: event.request.url, method: event.request.method, type: event.type,
        frameId: event.frameId, loaderId: event.loaderId, documentURL: event.documentURL,
        commit: cdpCommits.at(-1) || null,
        redirect: event.redirectResponse !== undefined, publicId: 'native-request-' + (native.length + 1)};
      record.time = emit('native-request-start', {nativeRequestId: record.publicId, requestHash: hash(record.id), urlHash: hash(record.url),
        frameHash: hash(record.frameId), loaderHash: hash(record.loaderId), documentHash: hash(record.documentURL)});
      record.sequence = sequence;
      native.push(record); return;
    }
    const record = {id: event.requestId, commit: cdpCommits.at(-1) || null};
    if (!native.some(n => n.id === record.id)) { invalidate(); return; }
    if (kind === 'Network.loadingFailed') {
      Object.assign(record, {type: event.type, blockedReason: event.blockedReason, errorText: event.errorText,
        canceled: event.canceled, cors: event.corsErrorStatus !== undefined});
      record.time = emit('native-request-failure', {requestHash: hash(record.id), csp: record.blockedReason === 'csp',
        emptyError: record.errorText === '', canceled: record.canceled === true, cors: record.cors});
      record.sequence = sequence;
      failures.push(record);
    } else if (kind === 'Network.responseReceived') {
      record.time = emit('native-response', {requestHash: hash(record.id)}); responses.push(record);
    } else if (kind === 'Network.loadingFinished') {
      record.time = emit('native-finished', {requestHash: hash(record.id)}); finishes.push(record);
    } else invalidate();
  }
  function proof(request, {deadline} = {}) {
    now();
    const record = requests.get(request);
    const reject = reason => Object.freeze({status: 'INVALID', channel: 'cdp', reason, sessionId});
    if (fatal || !record || phase !== 'ready' && !previouslyValid.has(request)) return reject('NATIVE_CAPTURE_INVALID');
    if (!Number.isFinite(deadline) || deadline < 0) invalid();
    const p = pwCommits[record.nav - 1], c = cdpCommits[record.nav - 1];
    const alreadyProved = previouslyValid.has(request);
    if (!p || !c || !alreadyProved && (pendingNavigation || record.nav !== pwCommits.length || pwCommits.length !== cdpCommits.length) ||
        record.pending || record.navigationId !== p.navigationId || p.url !== c.url ||
        c.frameId !== root || frame !== page.mainFrame() || phase === 'ready' && page.frames().length !== 1) return reject('NATIVE_DOCUMENT_MISMATCH');
    let current;
    try { current = {url: request.url(), method: request.method(), type: request.resourceType(), frame: request.frame(), failure: request.failure()?.errorText}; }
    catch { return reject('NATIVE_REQUEST_MISMATCH'); }
    if (record.url !== RUBIK_URL || record.method !== 'GET' || record.type !== 'stylesheet' || current.url !== record.url ||
        current.method !== record.method || current.type !== record.type || current.frame !== frame || current.failure !== 'csp') return reject('NATIVE_REQUEST_MISMATCH');
    // Same URL peers count regardless of method/type; descriptor mutation cannot
    // turn a second actual Request into an apparently unique denial.
    const peers = [...requests.values()].filter(r => r.nav === record.nav && r.url === record.url);
    const candidates = native.filter(n => n.frameId === c.frameId && n.loaderId === c.loaderId && n.url === record.url);
    if (peers.length !== 1 || peers[0] !== record || candidates.length !== 1) return reject('NATIVE_IDENTITY_AMBIGUOUS');
    const n = candidates[0], failed = failures.filter(f => f.id === n.id);
    if (n.documentURL !== p.url || n.method !== 'GET' || n.type !== 'Stylesheet' || n.redirect ||
        native.filter(other => other.id === n.id).length !== 1 || failed.length !== 1) return reject('NATIVE_REQUEST_MISMATCH');
    const f = failed[0];
    // Actual native commit object and internal event sequence prevent metadata
    // naming a future/restored document from adopting evidence from another epoch.
    if (n.commit !== c || f.commit !== c || !(c.sequence < n.sequence && n.sequence < f.sequence)) {
      return reject('NATIVE_DOCUMENT_MISMATCH');
    }
    if (f.type !== 'Stylesheet' || f.blockedReason !== 'csp' || f.errorText !== '' || f.canceled !== false || f.cors ||
        f.time < n.time || responses.some(e => e.id === n.id) || finishes.some(e => e.id === n.id)) return reject('NATIVE_FAILURE_CONTRADICTION');
    if ([readyAt, record.time, p.time, c.time, n.time, f.time].some(t => t > deadline)) return reject('NATIVE_EVIDENCE_LATE');
    // Early observational queries cannot grant retention across a navigation or
    // detach. The adapter invokes this only while sealing at the fixed deadline.
    if (lastTime >= deadline) previouslyValid.add(request);
    return Object.freeze({status: 'VALID', channel: 'cdp', reason: 'NATIVE_CDP_CSP', sessionId,
      nativeRequestId: n.publicId, navigationId: p.navigationId, receivedAt: f.time});
  }
  function closing() {
    assertSettled();
    phase = 'closing'; emit('native-closing');
  }
  function detached() {
    if (phase !== 'closing') { invalidate(); return; }
    phase = 'detached'; emit('native-detached');
  }
  function assertHealthy() { if (fatal) invalid(); }
  // Only stable adapter boundaries call this. Per-event health intentionally
  // tolerates the two channels delivering a new commit in either order.
  function assertSettled() {
    if (!live() || pendingNavigation || pwCommits.length !== cdpCommits.length ||
        pwCommits.some((commit, index) => commit.url !== cdpCommits[index].url)) {
      emit('native-stable-boundary-invalid', {reason: 'NATIVE_DOCUMENT_MISMATCH'}); invalidate(); invalid();
    }
  }
  function nativeCspConflict(request) {
    now();
    const record = requests.get(request), commit = record && cdpCommits[record.nav - 1];
    if (fatal || !record || !commit) return true;
    const candidates = native.filter(n => n.commit === commit && n.frameId === root && n.loaderId === commit.loaderId && n.url === record.url);
    return candidates.some(n => failures.some(f => f.id === n.id && f.blockedReason === 'csp') ||
      responses.some(e => e.id === n.id) || finishes.some(e => e.id === n.id));
  }
  return Object.freeze({ready, navigationPending, playwrightCommitted, requestStarted, nativeEvent, proof,
    invalidate, closing, detached, assertHealthy, assertSettled, nativeCspConflict});
}
function isNativeObject(value) { return value !== null && (typeof value === 'object' || typeof value === 'function'); }
module.exports.createNativeCspObserver = createNativeCspObserver;
