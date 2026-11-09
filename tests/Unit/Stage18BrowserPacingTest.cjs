'use strict';

const {test, after} = require('node:test');
const assert = require('node:assert/strict');
const {DEFAULT_LIMITS, createPacer} = require('../Support/Stage18BrowserPacing.cjs');
let assertions = 0;
const eq = (actual, expected) => { assertions++; assert.deepEqual(actual, expected); };
const ok = value => { assertions++; assert.ok(value); };
const throws = (fn, pattern = /Stage18 pacing STOP/) => { assertions++; assert.throws(fn, pattern); };
const rejects = async (fn, pattern = /Stage18 pacing STOP/) => { assertions++; await assert.rejects(fn, pattern); };
after(() => process.stdout.write('Stage18 pure pacing assertions: ' + assertions + '\n'));

const seller = (family = 'seller.review', actor = '1', ip = '127.0.0.1') => [{family, actor, ip}];
const login = (actor, ip = '127.0.0.1', guard = 'admin') => [
  {family: 'auth.' + guard + '-login.identity', actor, ip: '*'},
  {family: 'auth.' + guard + '-login.ip', actor: '', ip},
];
function fixture(options = {}) {
  let time = 0;
  const delays = [];
  const pacer = createPacer({limits: DEFAULT_LIMITS, clock: () => time,
    sleep: async delay => { delays.push(delay); time += delay; }, ...options});
  return {pacer, delays, time: () => time, advance: value => { time += value; }};
}
async function attempt(fx, id, keys = seller(), status = 200, redirectHeadroom = 0) {
  fx.pacer.observe({id, keys});
  const admission = await fx.pacer.before({id, redirectHeadroom});
  fx.pacer.complete({id, status});
  return admission;
}

test('exact installed application budgets are represented without widening them', () => {
  eq(Object.fromEntries(Object.entries(DEFAULT_LIMITS).map(([name, value]) => [name, value.max])), {
    'seller.application': 10, 'seller.profile': 60, 'seller.review': 30,
    'auth.client-login.identity': 5, 'auth.client-login.ip': 20,
    'auth.admin-login.identity': 5, 'auth.admin-login.ip': 20,
  });
  ok(Object.values(DEFAULT_LIMITS).every(value => value.windowMs === 60000));
  const fx = fixture();
  ok(fx.pacer.requiredTimeoutMs > 120000);
});

test('root request event is provisional until paced route admission', async () => {
  const fx = fixture();
  fx.pacer.observe({id: 'root', keys: seller()});
  eq(fx.pacer.snapshot().observed, 1);
  eq(fx.pacer.snapshot().attempts, 0);
  fx.advance(15000);
  await fx.pacer.before({id: 'root', redirectHeadroom: 1});
  fx.pacer.complete({id: 'root', status: 302});
  fx.advance(1);
  fx.pacer.observe({id: 'tail', parentId: 'root', keys: seller()});
  fx.pacer.complete({id: 'tail', status: 422});
  eq(fx.pacer.snapshot(), {observed: 2, attempts: 2, redirects: 1, waits: 0, waitMs: 0, expected429: 0, pendingRedirectSlots: 0});
});

test('redirect headroom is admitted BEFORE an unintercepted tail can exceed the limit', async () => {
  const fx = fixture();
  for (let i = 0; i < 29; i++) await attempt(fx, 'earlier-' + i);
  fx.pacer.observe({id: 'en-root', keys: seller()});
  const grant = await fx.pacer.before({id: 'en-root', redirectHeadroom: 1});
  eq(grant, {waitMs: 61100, reserved: 2});
  eq(fx.pacer.snapshot().pendingRedirectSlots, 1);
  fx.pacer.complete({id: 'en-root', status: 302});
  fx.pacer.observe({id: 'canonical-tail', parentId: 'en-root', keys: seller()});
  fx.pacer.complete({id: 'canonical-tail', status: 200});
  eq(fx.pacer.snapshot().attempts, 31);
  eq(fx.pacer.snapshot().redirects, 1);
  eq(fx.delays, [61100]);
});

test('two automatic tails inherit the same budget through canonical and unrated login targets', async () => {
  const fx = fixture(), keys = seller('seller.application', 'guest');
  fx.pacer.observe({id: 'en-seller', keys});
  eq(await fx.pacer.before({id: 'en-seller', redirectHeadroom: 2}), {waitMs: 0, reserved: 3});
  fx.pacer.complete({id: 'en-seller', status: 302});
  fx.pacer.observe({id: 'canonical-seller', parentId: 'en-seller', keys});
  fx.pacer.complete({id: 'canonical-seller', status: 302});
  // The adapter conservatively inherits the original keys for an unrated final
  // login page too, so it can safely complete and release the entire chain.
  fx.pacer.observe({id: 'login-page', parentId: 'canonical-seller', keys});
  fx.pacer.complete({id: 'login-page', status: 200});
  eq(fx.pacer.snapshot().attempts, 3);
  eq(fx.pacer.snapshot().redirects, 2);
  eq(fx.pacer.snapshot().pendingRedirectSlots, 0);
  eq(fx.delays, []);
});

// Sanitized retained reviewer trace: 31 attempts, nine canonical redirect tails,
// 48 seconds, first unauthorized403 and final unexpected429. No IDs or credentials
// beyond the approved fictional reviewer and application fixture indices.
const retainedTrace = [
  [0, '/en/admin/seller/applications', 302], [0, '/admin/seller/applications', 403],
  [0, '/en/admin/seller/applications', 302], [1, '/admin/seller/applications', 200],
  [1, '/en/admin/seller/applications/1', 302], [1, '/admin/seller/applications/1', 200],
  [2, '/en/admin/seller/applications/2', 302], [2, '/admin/seller/applications/2', 200],
  [3, '/en/admin/seller/applications/3', 302], [3, '/admin/seller/applications/3', 200],
  [3, '/en/admin/seller/applications/4', 302], [4, '/admin/seller/applications/4', 200],
  [4, '/fr/admin/seller/applications/4', 200],
  [5, '/en/admin/seller/applications/1', 302], [5, '/admin/seller/applications/1', 200],
  [5, '/admin/seller/applications/1/decision', 422],
  [6, '/en/admin/seller/applications/2', 302], [6, '/admin/seller/applications/2', 200],
  [6, '/admin/seller/applications/2/suspend', 422],
  [44, '/fr/admin/seller/applications', 403], [44, '/fr/admin/seller/applications', 200],
  [44, '/fr/admin/seller/applications/1', 200], [45, '/fr/admin/seller/applications/2', 200],
  [45, '/fr/admin/seller/applications/3', 200], [46, '/fr/admin/seller/applications/4', 200],
  [46, '/en/admin/seller/applications/4', 302], [46, '/admin/seller/applications/4', 200],
  [47, '/fr/admin/seller/applications/1', 200], [47, '/fr/admin/seller/applications/1/decision', 422],
  [48, '/fr/admin/seller/applications/2', 200], [48, '/fr/admin/seller/applications/2/suspend', 429],
];

test('retained 31-attempt/48s trace reproduces old undercount then passes redirect-aware scheduling', async () => {
  eq(retainedTrace.length, 31);
  eq(retainedTrace.at(-1)[0] - retainedTrace[0][0], 48);
  eq(retainedTrace.filter(row => row[2] === 302).length, 9);
  eq(retainedTrace.filter((row, index) => index === 0 || retainedTrace[index - 1][2] !== 302).length, 22);
  eq(retainedTrace.filter(row => row[2] === 403).length, 2);
  eq(retainedTrace.filter(row => row[2] === 422).length, 3);
  eq(retainedTrace.at(-1)[2], 429);
  // Server's fixed first-hit minute includes all31, so old route-only22 is unsafe.
  ok(retainedTrace.length > DEFAULT_LIMITS['seller.review'].max);
  const fx = fixture(), sentAt = [];
  for (const [index, [seconds, path, status]] of retainedTrace.entries()) {
    fx.advance(Math.max(0, seconds * 1000 - fx.time()));
    const parentId = index > 0 && retainedTrace[index - 1][2] === 302 ? index - 1 : null;
    // Both languages and separate reviewer contexts use actual same family/ID/IP.
    const keys = seller();
    fx.pacer.observe({id: index, parentId, keys});
    if (parentId === null) await fx.pacer.before({id: index, redirectHeadroom: status === 302 ? 1 : 0});
    sentAt.push(fx.time());
    ok(sentAt.filter(time => fx.time() - time < 60000).length <= 30);
    ok(path.includes('/admin/seller/applications'));
    // The repaired schedule predicts422 for the previously rate-limited validation.
    // This is pure scheduling evidence, not a native response claim.
    fx.pacer.complete({id: index, status: status === 429 ? 422 : status});
  }
  eq(fx.pacer.snapshot().attempts, 31);
  eq(fx.pacer.snapshot().redirects, 9);
  eq(fx.pacer.snapshot().observed, 31);
  eq(fx.pacer.snapshot().waits, 1);
  eq(fx.pacer.snapshot().pendingRedirectSlots, 0);
  eq(fx.delays, [13100]);
  eq(fx.time(), 61100);
});

test('403,419,422 and released unused headroom never refund actual attempts', async () => {
  const fx = fixture();
  for (let i = 0; i < 10; i++) await attempt(fx, i, seller('seller.application', '4'), [403, 419, 422][i % 3], 2);
  // Conservative headroom can pace earlier than actual maximum, never later.
  ok(fx.delays.length > 0);
  eq(fx.pacer.snapshot().attempts, 10);
  eq(fx.pacer.snapshot().pendingRedirectSlots, 0);
});

test('actual reviewer identity shares budget across language/context, other actor/IP/family are separate', async () => {
  const fx = fixture();
  for (let i = 0; i < 30; i++) await attempt(fx, 'en-desktop-' + i);
  eq((await attempt(fx, 'other-reviewer', seller('seller.review', '2'))).waitMs, 0);
  eq((await attempt(fx, 'other-ip', seller('seller.review', '1', '127.0.0.2'))).waitMs, 0);
  eq((await attempt(fx, 'profile-family', seller('seller.profile', '1'))).waitMs, 0);
  eq((await attempt(fx, 'fr-mobile-same-reviewer')).waitMs, 61100);
});

test('application10/profile60/review30 budgets and actual60000ms windows are respected', async () => {
  for (const [family, maximum] of [['seller.application', 10], ['seller.profile', 60], ['seller.review', 30]]) {
    const fx = fixture();
    for (let i = 0; i < maximum; i++) eq((await attempt(fx, i, seller(family))).waitMs, 0);
    fx.advance(59999);
    eq((await attempt(fx, 'must-wait', seller(family))).waitMs, 1101);
    eq(fx.delays, [1101]);
  }
});

test('login5 identity budget is shared across EN/FR and IPs; IP20 across identities', async () => {
  for (const guard of ['client', 'admin']) {
    const fx = fixture();
    for (let i = 0; i < 5; i++) await attempt(fx, i, login('opaque-fictional-identity', i % 2 ? '127.0.0.2' : '127.0.0.1', guard));
    eq((await attempt(fx, 'fr-sixth', login('opaque-fictional-identity', '127.0.0.3', guard))).waitMs, 61100);
    const ipFx = fixture();
    for (let i = 0; i < 20; i++) await attempt(ipFx, i, login('opaque-' + i, '127.0.0.1', guard));
    eq((await attempt(ipFx, 'new-identity', login('opaque-new', '127.0.0.1', guard))).waitMs, 61100);
  }
});

test('slow redirect keeps provisional capacity beyond an expired root window', async () => {
  const fx = fixture();
  fx.pacer.observe({id: 'slow-root', keys: seller()});
  await fx.pacer.before({id: 'slow-root', redirectHeadroom: 1});
  fx.pacer.complete({id: 'slow-root', status: 302});
  fx.advance(70000);
  for (let i = 0; i < 29; i++) await attempt(fx, i);
  fx.pacer.observe({id: 'late-tail', parentId: 'slow-root', keys: seller()});
  fx.pacer.complete({id: 'late-tail', status: 200});
  eq(fx.delays, []);
  eq((await attempt(fx, 'after-tail')).waitMs, 61100);
});

test('concurrent route admissions serialize so two chains cannot claim same final slots', async () => {
  const fx = fixture();
  for (let i = 0; i < 28; i++) await attempt(fx, i);
  for (const id of ['root-a', 'root-b']) fx.pacer.observe({id, keys: seller()});
  const first = fx.pacer.before({id: 'root-a', redirectHeadroom: 1});
  const second = fx.pacer.before({id: 'root-b', redirectHeadroom: 1});
  eq((await first).waitMs, 0);
  // Do not leave a phantom headroom slot; only final actual response releases it.
  fx.pacer.complete({id: 'root-a', status: 200});
  ok((await second).waitMs >= 61100);
  fx.pacer.complete({id: 'root-b', status: 200});
  eq(fx.pacer.snapshot().attempts, 30);
});

test('unexpected429 is fatal and a rejected state-changing request is never retried', async () => {
  const fx = fixture();
  fx.pacer.observe({id: 'single-post', keys: seller()});
  await fx.pacer.before({id: 'single-post'});
  throws(() => fx.pacer.complete({id: 'single-post', status: 429}), /unexpected HTTP 429; no retry permitted/);
  throws(() => fx.pacer.observe({id: 'automatic-retry', keys: seller()}), /unexpected HTTP 429/);
  await rejects(() => fx.pacer.before({id: 'single-post'}), /unexpected HTTP 429/);
  eq(fx.delays, []);
});

test('explicit rate-limit security response is distinguished without retry or cache reset', async () => {
  const fx = fixture();
  fx.pacer.observe({id: 'explicit-security-case', keys: seller()});
  await fx.pacer.before({id: 'explicit-security-case'});
  fx.pacer.complete({id: 'explicit-security-case', status: 429, expectedRateLimit: true});
  eq(fx.pacer.snapshot().expected429, 1);
  eq(fx.pacer.snapshot().attempts, 1);
  eq(Object.keys(fx.pacer).sort(), ['assertHealthy', 'before', 'complete', 'observe', 'requiredTimeoutMs', 'snapshot']);
  eq(fx.delays, []);
});

test('wrong actor, IP, family and absent/exhausted redirect headroom fail closed', async () => {
  for (const keys of [seller('seller.review', '2'), seller('seller.review', '1', '127.0.0.2'), seller('seller.profile')]) {
    const fx = fixture();
    fx.pacer.observe({id: 'root', keys: seller()});
    await fx.pacer.before({id: 'root', redirectHeadroom: 1});
    throws(() => fx.pacer.observe({id: 'bad-tail', parentId: 'root', keys}), /redirect changed identity/);
  }
  const absent = fixture();
  throws(() => absent.pacer.observe({id: 'tail', parentId: 'missing-root', keys: seller()}), /unreserved redirect/);
  const exhausted = fixture();
  exhausted.pacer.observe({id: 'root', keys: seller()});
  await exhausted.pacer.before({id: 'root'});
  throws(() => exhausted.pacer.observe({id: 'tail', parentId: 'root', keys: seller()}), /headroom exhausted/);
});

test('bad limits, missing login budget, mutable configuration, duplicate events and broken clocks are rejected', async () => {
  for (const limits of [undefined, {}, {...DEFAULT_LIMITS, 'seller.review': {max: 31, windowMs: 60000}},
    {...DEFAULT_LIMITS, 'seller.review': {max: 30, windowMs: 48000}},
    {...DEFAULT_LIMITS, 'seller.review': {max: '30', windowMs: 60000}},
    {...DEFAULT_LIMITS, 'seller.review': {max: 30, windowMs: NaN}},
    {...DEFAULT_LIMITS, extra: {max: 1, windowMs: 60000}}]) {
    throws(() => fixture({limits}));
  }
  throws(() => createPacer({limits: DEFAULT_LIMITS}));
  throws(() => fixture({safetyMs: 0}));
  const badLogin = fixture();
  throws(() => badLogin.pacer.observe({id: 1, keys: [login('opaque')[0]]}), /both budgets/);
  const duplicate = fixture();
  duplicate.pacer.observe({id: 1, keys: seller()});
  throws(() => duplicate.pacer.observe({id: 1, keys: seller()}), /duplicate/);
  const mutation = JSON.parse(JSON.stringify(DEFAULT_LIMITS)), fx = fixture({limits: mutation});
  mutation['seller.review'].max = 999;
  for (let i = 0; i < 30; i++) await attempt(fx, i);
  eq((await attempt(fx, 30)).waitMs, 61100);
  const clockFx = fixture();
  await attempt(clockFx, 1); clockFx.advance(-1);
  throws(() => clockFx.pacer.observe({id: 2, keys: seller()}), /nonmonotonic/);
  const badSleep = fixture({sleep: async () => {}});
  for (let i = 0; i < 30; i++) await attempt(badSleep, i);
  badSleep.pacer.observe({id: 30, keys: seller()});
  await rejects(() => badSleep.pacer.before({id: 30}), /sleep did not advance/);
});
