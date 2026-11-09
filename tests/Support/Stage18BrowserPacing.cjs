'use strict';

// Pure admission accounting. The caller owns browser events, classification and I/O.
// A root request event is provisional: Playwright emits it before its route runs.
const DEFAULT_LIMITS = Object.freeze(Object.fromEntries(Object.entries({
  'seller.application': 10,
  'seller.profile': 60,
  'seller.review': 30,
  'auth.client-login.identity': 5,
  'auth.client-login.ip': 20,
  'auth.admin-login.identity': 5,
  'auth.admin-login.ip': 20,
}).map(([family, max]) => [family, Object.freeze({max, windowMs: 60000})])));

function createPacer({limits, clock, sleep, safetyMs = 1100} = {}) {
  const fail = message => { throw new Error('Stage18 pacing STOP: ' + message); };
  if (!limits || Object.keys(limits).sort().join('|') !== Object.keys(DEFAULT_LIMITS).sort().join('|')) fail('limiter families');
  for (const [family, expected] of Object.entries(DEFAULT_LIMITS)) {
    const limit = limits[family];
    if (!limit || Object.keys(limit).sort().join('|') !== 'max|windowMs' ||
        limit.max !== expected.max || limit.windowMs !== expected.windowMs) fail('configured limiter mismatch');
  }
  if (typeof clock !== 'function' || typeof sleep !== 'function' ||
      !Number.isSafeInteger(safetyMs) || safetyMs < 1000 || safetyMs > 10000) fail('clock/sleep/safety');
  // Copy inputs: later caller mutation must never widen a budget.
  const policies = Object.fromEntries(Object.entries(limits).map(([name, value]) => [name, {...value}]));
  const requests = new Map(), ledger = new Map();
  const stats = {observed: 0, attempts: 0, redirects: 0, waits: 0, waitMs: 0, expected429: 0};
  let lastClock = -1, fatal = null, queue = Promise.resolve();
  const now = () => {
    const value = clock();
    if (!Number.isSafeInteger(value) || value < 0 || value < lastClock) fail('nonmonotonic clock');
    lastClock = value;
    return value;
  };
  const check = () => { if (fatal) throw fatal; };
  const guarded = fn => {
    check();
    try { return fn(); } catch (error) { fatal = error; throw error; }
  };
  const normalizedKeys = keys => {
    if (!Array.isArray(keys) || keys.length === 0) fail('missing rate-limit key');
    const result = keys.map(key => {
      if (!key || !Object.hasOwn(policies, key.family) || typeof key.actor !== 'string' ||
          typeof key.ip !== 'string' || !key.ip || key.actor.length > 256 || key.ip.length > 64) fail('invalid rate-limit key');
      if (key.family.endsWith('.ip') ? key.actor !== '' : key.actor === '') fail('missing or misplaced actor');
      // Identity login limit is shared across IPs; the separate IP limit is not.
      if (key.family.endsWith('.identity') && key.ip !== '*') fail('login identity must be shared across IPs');
      return {family: key.family, id: JSON.stringify([key.family, key.actor, key.ip])};
    }).sort((a, b) => a.id.localeCompare(b.id));
    if (new Set(result.map(key => key.id)).size !== result.length) fail('duplicate key');
    const families = result.map(key => key.family).sort();
    if (families[0].startsWith('auth.')) {
      const prefix = families[0].replace(/\.(identity|ip)$/, '');
      if (families.join('|') !== prefix + '.identity|' + prefix + '.ip') fail('login requires both budgets');
    } else if (result.length !== 1) fail('seller requires one guard/actor/IP budget');
    return result;
  };
  const prune = (key, time) => {
    const span = policies[key.family].windowMs + safetyMs;
    // Unused redirect slots remain reserved even if a slow request crosses a window.
    const entries = (ledger.get(key.id) || []).filter(entry => entry.at === null || time - entry.at < span);
    ledger.set(key.id, entries);
    return entries;
  };

  function observe({id, parentId = null, keys}) {
    return guarded(() => {
      if (id === null || id === undefined || requests.has(id)) fail('duplicate or absent request ID');
      const normalized = normalizedKeys(keys), time = now();
      let chain = null;
      if (parentId !== null) {
        const parent = requests.get(parentId);
        if (!parent || !parent.chain || parent.chain.closed) fail('unreserved redirect');
        chain = parent.chain;
        if (JSON.stringify(normalized) !== JSON.stringify(chain.keys)) fail('redirect changed identity/IP/family');
        if (chain.remaining === 0 || parent.redirected) fail('redirect headroom exhausted');
        for (const key of normalized) {
          const slot = ledger.get(key.id).find(entry => entry.chain === chain && entry.at === null);
          if (!slot) fail('redirect reservation missing');
          slot.at = time;
        }
        parent.redirected = true;
        chain.remaining--;
        stats.attempts++;
        stats.redirects++;
      }
      requests.set(id, {keys: normalized, chain, responded: false, redirected: false, scheduled: false});
      stats.observed++;
    });
  }

  function before({id, redirectHeadroom = 0}) {
    const admission = queue.then(async () => {
      check();
      try {
        const request = requests.get(id);
        if (!request || request.chain || request.scheduled) fail('root must be observed exactly once before admission');
        request.scheduled = true;
        if (!Number.isSafeInteger(redirectHeadroom) || redirectHeadroom < 0 || redirectHeadroom > 2) fail('invalid redirect headroom');
        const cost = 1 + redirectHeadroom, start = now();
        const maxWaitMs = Math.max(...request.keys.map(key => policies[key.family].windowMs + safetyMs)) * 2;
        for (;;) {
          check();
          const time = now();
          let delay = 0;
          for (const key of request.keys) {
            const entries = prune(key, time), limit = policies[key.family];
            if (cost > limit.max) fail('chain exceeds configured maximum');
            const excess = entries.length + cost - limit.max;
            if (excess > 0) {
              const actual = entries.filter(entry => entry.at !== null).map(entry => entry.at).sort((a, b) => a - b);
              delay = Math.max(delay, actual.length >= excess ? actual[excess - 1] + limit.windowMs + safetyMs - time : 50);
            }
          }
          if (delay === 0) break;
          if (time - start + delay > maxWaitMs) fail('outstanding reservation did not complete');
          stats.waits++;
          stats.waitMs += delay;
          await sleep(delay);
          if (now() <= time) fail('sleep did not advance clock');
        }
        const time = now(), chain = {keys: request.keys, remaining: redirectHeadroom, closed: false};
        for (const key of request.keys) {
          const entries = prune(key, time);
          entries.push({at: time, chain});
          for (let i = 0; i < redirectHeadroom; i++) entries.push({at: null, chain});
        }
        request.chain = chain;
        stats.attempts++;
        return {waitMs: time - start, reserved: cost};
      } catch (error) { fatal = error; throw error; }
    });
    // Keep the queue settled, while fatal makes every later admission reject.
    queue = admission.catch(() => {});
    return admission;
  }

  function complete({id, status, expectedRateLimit = false}) {
    return guarded(() => {
      const request = requests.get(id);
      if (!request?.chain || request.responded || !Number.isSafeInteger(status) || status < 100 || status > 599 ||
          typeof expectedRateLimit !== 'boolean') fail('invalid or duplicate response');
      request.responded = true;
      if (status === 429 && !expectedRateLimit) fail('unexpected HTTP 429; no retry permitted');
      if (expectedRateLimit && status !== 429) fail('expected rate-limit security response missing');
      if (status === 429) stats.expected429++;
      if (![301, 302, 303, 307, 308].includes(status)) {
        request.chain.closed = true;
        for (const key of request.keys) {
          ledger.set(key.id, ledger.get(key.id).filter(entry => entry.chain !== request.chain || entry.at !== null));
        }
      }
    });
  }

  return Object.freeze({observe, before, complete,
    assertHealthy: check,
    // Two windows allow for outstanding in-flight reservations; browser timeouts
    // must exceed this bound plus normal network/action time, rather than 30s.
    requiredTimeoutMs: 2 * (60000 + safetyMs) + 30000,
    snapshot: () => guarded(() => ({...stats, pendingRedirectSlots: [...ledger.values()].flat().filter(entry => entry.at === null).length})),
  });
}

module.exports = {DEFAULT_LIMITS, createPacer};
