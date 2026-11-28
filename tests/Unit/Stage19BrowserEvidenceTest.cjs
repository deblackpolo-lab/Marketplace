'use strict';
const {test,after}=require('node:test'),assert=require('node:assert/strict');
const fs=require('node:fs'),crypto=require('node:crypto');
const {fixture,ORIGINAL,BASE}=require('../Support/Stage19BrowserOfflineFixture.cjs');
if(!process.env.SAMASS_STAGE19_BROWSER_SOURCE||!ORIGINAL)throw new Error('Optional retained Stage19C1 harness contracts are excluded from portable published checks. Explicit reviewed current/frozen source artifacts are required; see tests/README.md.');
let assertions=0;
const ok=value=>{assertions++;assert.ok(value);};
const eq=(a,b)=>{assertions++;assert.deepEqual(a,b);};
const throws=fn=>{assertions++;assert.throws(fn);};
const code=result=>result.primary?.error?.code||result.primary?.code;
const FONT='https://fonts.googleapis.com/css?family=Rubik:300,300i,400,400i,500,500i,700,700i,900,900i';
const fontScenario=extra=>({failedType:'stylesheet',failedUrl:FONT,failureCode:'net::ERR_BLOCKED_BY_CSP',preRouteFailure:true,
 violations:[{blockedURI:FONT,documentURI:BASE+'/client',effectiveDirective:'style-src-elem',violatedDirective:'style-src-elem',disposition:'enforce',isTrusted:true}],
 consoleMessage:'Refused '+FONT+' by Content Security Policy style-src',...extra});
after(()=>process.stdout.write('Stage19 offline coordinator assertions: '+assertions+'\n'));

test('exact STOP filename writes a canonical immutable receipt through the actual writer',()=>{
 const fx=fixture();fx.api.__offlineSave('STOP.json',{status:'STOP',primary:{failure_id:'fixture-failure-1'}});
 eq(fx.read('STOP.json').primary.failure_id,'fixture-failure-1');
 eq(fx.writes[0].options.flag,'wx');eq(fx.writes[0].options.flush,true);eq(fx.writes[0].options.mode,0o600);
});

test('actual coordinator retains failed stylesheet diagnostics before browser teardown',async()=>{
 const fx=fixture(undefined,{failedType:'stylesheet'}),result=await fx.run();
 eq(result.status,'STOP');ok(result.failure_evidence?.captured_before_teardown===true);
 const record=result.failure_evidence.snapshot.requests.find(r=>r.resourceType==='stylesheet');
 ok(record);eq(record.failure.code,'net::ERR_CONNECTION_REFUSED');
 ok(record.requestId&&record.contextId&&record.pageId&&record.frameId&&record.navigationId);
 ok(!JSON.stringify(result).includes('SENSITIVE_QUERY_SENTINEL'));
 const written=fx.writes.find(r=>r.name.endsWith('/STOP.json'));
 ok(written&&written.sequence<fx.actions.indexOf('context-close')+1);
});

test('successful local resource lifecycle completes the actual synthetic coordinator',async()=>{
 const fx=fixture(undefined,{completedTypes:['stylesheet','script','image','font']}),result=await fx.run();
 eq(result.status,'BROWSER_BATCH_PASS');eq(result.cases.length,6);
 eq(result.reconciliation.status,'PASS');eq(result.reconciliation.canonical_stop_present,false);
 eq(fx.requireNames.filter(n=>/^(?:node:)?(?:net|tls|http|https|mysql|sqlite|child_process)$/.test(n)),[]);
});

test('completed stylesheet script image and font callbacks remain completed in a later failure snapshot',async()=>{
 const types=['stylesheet','script','image','font'],fx=fixture(undefined,{completedTypes:types,consoleMessage:'synthetic subsequent failure'}),result=await fx.run();
 eq(code(result),'UNEXPECTED_CONSOLE_ERROR');
 for(const type of types){
  const record=result.failure_evidence.snapshot.requests.find(r=>r.resourceType===type);
  ok(record);eq(record.finished,true);eq(record.failed,false);eq(record.lifecyclePhase,'request-finished');eq(record.classification,'COMPLETED');
 }
});

for(const resourceType of ['script','image','font'])test('failed '+resourceType+' retains its actual event identity and code',async()=>{
 const fx=fixture(undefined,{failedType:resourceType}),result=await fx.run();
 eq(result.status,'STOP');eq(code(result),'UNEXPECTED_FAILED_REQUEST');
 const snapshot=result.failure_evidence.snapshot;
 const record=snapshot.requests.find(r=>r.resourceType===resourceType);
 ok(record);eq(record.failure.code,'net::ERR_CONNECTION_REFUSED');eq(record.isNavigationRequest,false);
 eq(record.lifecyclePhase,'request-failed');ok(record.requestId&&record.contextId&&record.pageId);
 ok(snapshot.events.every((event,i,events)=>Number.isFinite(event.time)&&event.time>=0&&(i===0||event.time>=events[i-1].time)));
 ok(!JSON.stringify(result).includes('SENSITIVE_QUERY_SENTINEL'));
});

test('intentional same-request network denial records abort evidence but never clears NETWORK_SCOPE',async()=>{
 const fx=fixture(undefined,{failedType:'stylesheet',failedUrl:'https://blocked.example.test/private?token=SENSITIVE_QUERY_SENTINEL',failureCode:'net::ERR_FAILED'}),result=await fx.run();
 eq(result.status,'STOP');eq(code(result),'NETWORK_SCOPE');
 const record=result.failure_evidence.snapshot.requests.find(r=>r.resourceType==='stylesheet');
 eq(record.routeSeen,true);eq(record.abortInvoked,true);eq(record.abortSucceeded,true);eq(record.failed,true);
 eq(record.classification,'INTENTIONAL_ABORT');
 const frozen=fx.read('STOP.json'),initial=frozen.failure_evidence.snapshot.requests.find(r=>r.resourceType==='stylesheet');
 eq(frozen.primary.failure_id,result.primary.failure_id);
 eq(frozen.primary,result.primary);
 eq(initial.abortInvoked,false);eq(initial.abortSucceeded,false);
 eq(result.failure_evidence.first_capture_utc,frozen.failure_evidence.captured_utc);
 ok(result.failure_evidence.snapshot.events.length>frozen.failure_evidence.snapshot.events.length);
 ok(!JSON.stringify(result).includes('SENSITIVE_QUERY_SENTINEL'));
});

test('genuine unexpected transport failure retains stable primary identity in STOP and final report',async()=>{
 const fx=fixture(undefined,{failedType:'stylesheet',failureCode:'net::ERR_CONNECTION_RESET'}),result=await fx.run();
 eq(result.status,'STOP');eq(code(result),'UNEXPECTED_FAILED_REQUEST');ok(result.primary.failure_id);
 eq(fx.read('STOP.json').primary.failure_id,result.primary.failure_id);eq(result.reconciliation.primary_match,true);
});

test('redirect links bind actual request objects rather than URL resemblance',async()=>{
 const fx=fixture(undefined,{failedType:'stylesheet',redirect:true}),result=await fx.run();
 eq(result.status,'STOP');const records=result.failure_evidence.snapshot.requests;
 const end=records.find(r=>r.resourceType==='stylesheet'&&r.failed),start=records.find(r=>r.requestId===end.redirectedFrom.requestId);
 ok(start);eq(start.redirectedTo.requestId,end.requestId);ok(start.requestId!==end.requestId);
});

test('mutated request identity is retained as untrusted and cannot produce acceptance',async()=>{
 const fx=fixture(undefined,{failedType:'stylesheet',identityMismatch:true}),result=await fx.run();
 eq(result.status,'STOP');const record=result.failure_evidence.snapshot.requests.find(r=>r.resourceType==='stylesheet');
 eq(record.identityStable,false);ok(!JSON.stringify(result).includes('SENSITIVE_PATH_SENTINEL'));
});

test('missing failure details remain unexpected and explicitly unavailable',async()=>{
 const fx=fixture(undefined,{failedType:'stylesheet',failureCode:null,missingDetails:true}),result=await fx.run();
 eq(result.status,'STOP');const record=result.failure_evidence.snapshot.requests.find(r=>r.resourceType==='stylesheet');
 eq(record.failure.available,false);eq(record.failure.code,null);ok(record.classification!=='COMPLETED');
});

test('contradictory failed-and-finished lifecycle fails closed with retained collector error',async()=>{
 const fx=fixture(undefined,{failedType:'stylesheet',contradictoryFinish:true}),result=await fx.run();
 eq(result.status,'STOP');ok(result.failure_evidence.snapshot.collector_errors.length>0);
});

test('unknown failure prose is opaque and never leaks sensitive values',async()=>{
 const fx=fixture(undefined,{failedType:'script',failureCode:'fetch failed with password=SENSITIVE_REASON_SENTINEL'}),result=await fx.run();
 eq(result.status,'STOP');const record=result.failure_evidence.snapshot.requests.find(r=>r.resourceType==='script');
 eq(record.failure.code,null);ok(/^[a-f0-9]{64}$/.test(record.failure.rawHash));
 ok(!JSON.stringify(result).includes('SENSITIVE_REASON_SENTINEL'));
});

test('native-shaped CSP observations remain diagnostic and an unexpected directive stops the actual coordinator',async()=>{
 const fx=fixture(undefined,{violations:[{blockedURI:'https://blocked.example.test/private?token=SENSITIVE_CSP_SENTINEL',effectiveDirective:'script-src-elem',violatedDirective:'script-src-elem',disposition:'enforce',isTrusted:true}]}),result=await fx.run();
 eq(result.status,'STOP');eq(code(result),'UNEXPECTED_CSP_VIOLATION');
 ok(result.failure_evidence.snapshot.events.some(event=>event.kind==='csp-violation'));
 ok(!JSON.stringify(result).includes('SENSITIVE_CSP_SENTINEL'));
});

test('the prior exact font policy is unchanged and diagnostic csp text never becomes a new acceptance code',async()=>{
 const fx=fixture(undefined,fontScenario({failureCode:'csp'})),result=await fx.run();
 eq(result.status,'STOP');eq(code(result),'UNEXPECTED_FAILED_REQUEST');
 const record=result.failure_evidence.snapshot.requests.find(r=>r.resourceType==='stylesheet');eq(record.failure.code,'csp');
 ok(result.failure_evidence.snapshot.events.some(event=>event.kind==='csp-violation'));
});

test('one exact pre-route font failure with one actual-document CSP receipt preserves the prior acceptance policy',async()=>{
 const fx=fixture(undefined,fontScenario()),result=await fx.run();eq(result.status,'BROWSER_BATCH_PASS');eq(result.cases.length,6);
});

test('two same-URL font Request objects cannot borrow a single ambiguous CSP receipt',async()=>{
 const fx=fixture(undefined,fontScenario({failedCopies:2})),result=await fx.run();eq(result.status,'STOP');eq(code(result),'UNEXPECTED_FAILED_REQUEST');
 ok(result.failure_evidence.snapshot.requests.filter(r=>r.resourceType==='stylesheet').every(r=>r.classification!=='CSP_SUPPORTED'));
});

test('a font CSP receipt from a different actual document cannot support acceptance',async()=>{
 const options=fontScenario();options.violations[0].documentURI=BASE+'/unrelated-document';
 const fx=fixture(undefined,options),result=await fx.run();eq(result.status,'STOP');eq(code(result),'UNEXPECTED_FAILED_REQUEST');
});

test('a missing actual document URI cannot be fabricated from the current page for font acceptance',async()=>{
 const options=fontScenario();delete options.violations[0].documentURI;
 const fx=fixture(undefined,options),result=await fx.run();eq(result.status,'STOP');eq(code(result),'UNEXPECTED_FAILED_REQUEST');
});

for(const [flag,field] of [['completedMutation','identityStable'],['completedMissingRequestEvent','requestEventSeen'],['completedUnobservedRedirect','detailsComplete']])test('successful-looking completed resource fails closed for '+flag,async()=>{
 const fx=fixture(undefined,{completedTypes:['stylesheet'],[flag]:true}),result=await fx.run();
 eq(result.status,'STOP');const record=result.failure_evidence.snapshot.requests.find(r=>r.resourceType==='stylesheet');
 ok(record);eq(record[field],false);
});

test('actual console callback preserves opaque observations and stops unexpected errors',async()=>{
 const fx=fixture(undefined,{consoleMessage:'password=SENSITIVE_CONSOLE_MESSAGE_SENTINEL'}),result=await fx.run();
 eq(result.status,'STOP');eq(code(result),'UNEXPECTED_CONSOLE_ERROR');
 ok(result.failure_evidence.snapshot.events.some(event=>event.kind==='console'));
 ok(!JSON.stringify(result).includes('SENSITIVE_CONSOLE_MESSAGE_SENTINEL'));ok(!JSON.stringify(result).includes('SENSITIVE_CONSOLE_URL_SENTINEL'));
});

test('actual page-error callback latches opaque primary diagnostics before the teardown sentinel',async()=>{
 const fx=fixture(undefined,{pageError:'password=SENSITIVE_PAGE_ERROR_SENTINEL'}),result=await fx.run();
 eq(result.status,'STOP');ok(result.failure_evidence.snapshot.events.some(event=>event.kind==='page-error'));
 eq(fx.read('STOP.json').primary.failure_id,result.primary.failure_id);ok(!JSON.stringify(result).includes('SENSITIVE_PAGE_ERROR_SENTINEL'));
});

test('actual HTTP500 callback remains primary when navigation subsequently rejects its status',async()=>{
 const fx=fixture(undefined,{documentStatus:500}),result=await fx.run();
 eq(result.status,'STOP');eq(code(result),'HTTP_SERVER_FAILURE');
 eq(fx.read('STOP.json').primary.failure_id,result.primary.failure_id);ok(result.secondary.length>0);
});

test('untrusted uppercase error codes and messages remain opaque in the actual safe-error consumer',()=>{
 const fx=fixture(),value=fx.api.safeError({name:'Error',code:'SENSITIVE_CODE_SENTINEL',message:'password=SENSITIVE_MESSAGE_SENTINEL'});
 eq(value.code,null);ok(!JSON.stringify(value).includes('SENSITIVE_CODE_SENTINEL'));ok(!JSON.stringify(value).includes('SENSITIVE_MESSAGE_SENTINEL'));
});

for(const limit of ['requests','events','elapsed'])test('actual observation adapter retains bounded sanitized evidence after its '+limit+' limit',()=>{
 const fx=fixture();let now=0;
 const evidence=fx.api.createRequestEvidence({context:fx.context,page:fx.page,now:()=>now});
 evidence.request(fx.request(BASE+'/client'));
 if(limit==='requests')for(let i=0;i<260;i++)evidence.request(fx.request(BASE+'/assets/bounded-'+i,'stylesheet'));
 if(limit==='events')for(let i=0;i<2050;i++)evidence.console('synthetic bounded event',BASE+'/client','error');
 if(limit==='elapsed'){now=120001;evidence.console('SENSITIVE_EXPIRED_EVENT_SENTINEL',BASE+'/client','error');}
 const snapshot=evidence.snapshot();eq(evidence.healthy(),false);
 ok(snapshot.requests.length<=256);ok(snapshot.events.length<=2048);ok(snapshot.collector_errors.length>0&&snapshot.collector_errors.length<=16);
 ok(snapshot.collector_errors.some(entry=>entry.error.code==='DIAGNOSTIC_LIMIT'));ok(!JSON.stringify(snapshot).includes('SENSITIVE_EXPIRED_EVENT_SENTINEL'));
});

test('offline copy rejects unqualified execution before browser or private login input access',async()=>{
 const fx=fixture(undefined,{disableOfflineFixture:true}),result=await fx.run();
 eq(result.status,'STOP');eq(code(result),'OFFLINE_SCOPE_NO_LIVE_AUTHORITY');
 eq(fx.actions.filter(a=>a==='browser-launch').length,0);
 eq(fx.readNames.filter(n=>n.endsWith('/stage18c-final21-20261109T101340Z/input.json')),[]);
});

test('primary resource failure survives separate context and browser teardown errors',async()=>{
 const fx=fixture(undefined,{failedType:'stylesheet',teardownFailure:true,browserTeardownFailure:true}),result=await fx.run();
 eq(result.status,'STOP');eq(code(result),'UNEXPECTED_FAILED_REQUEST');
 eq(fx.read('STOP.json').primary.failure_id,result.primary.failure_id);ok(result.secondary.length>=2);
 eq(result.failure_evidence.captured_before_teardown,true);
});

test('unsafe, traversal, absolute and Windows STOP aliases cannot write an evidence file',()=>{
 const fx=fixture();
 for(const name of ['../STOP.json','C:/STOP.json','/STOP.json','x\\STOP.json','STOP.JSON','stop.json','Stop.json','STOP.json.','STOP.json ','STOP.json\0','..','evidence/stop.json'])throws(()=>fx.api.__offlineSave(name,{status:'STOP'}));
 eq(fx.writes.length,0);
});

test('Windows reserved device basenames are rejected without issuing any filesystem write',()=>{
 const fx=fixture();
 for(const name of ['con.json','nul.json','aux.json','prn.json',...Array.from({length:9},(_,i)=>'com'+(i+1)+'.json'),...Array.from({length:9},(_,i)=>'lpt'+(i+1)+'.json')]){
  throws(()=>fx.api.__offlineSave(name,{synthetic:true}));eq(fx.writes.length,0);
 }
});

test('canonical private directory aliases are rejected before evidence creation',()=>{
 const options={},fx=fixture(undefined,options);options.redirectDirectory=fx.privateRoot.replaceAll('\\','/');
 throws(()=>fx.api.__offlineSave('browser-checkpoint.json',{status:'STOP'}));eq(fx.writes.length,0);
});

test('linked private evidence directory is rejected before writing',()=>{
 const options={},fx=fixture(undefined,options);options.symlinkDirectory=fx.privateRoot.replaceAll('\\','/');
 throws(()=>fx.api.__offlineSave('browser-checkpoint.json',{status:'STOP'}));eq(fx.writes.length,0);
});

test('existing frozen STOP bytes are never overwritten',()=>{
 const frozen={status:'STOP',primary:{failure_id:'frozen-first-failure'}},fx=fixture(undefined,{existingStop:frozen});
 throws(()=>fx.api.__offlineSave('STOP.json',{status:'STOP',primary:{failure_id:'replacement'}}));
 eq(fx.read('STOP.json'),frozen);
});

test('failed STOP persistence remains STOP and records the missing receipt without false PASS',async()=>{
 const fx=fixture(undefined,{failedType:'stylesheet',failStopWrite:true}),result=await fx.run();
 eq(result.status,'STOP');eq(result.reconciliation.canonical_stop_present,false);ok(result.secondary.length>0);
 eq(fx.read('STOP.json'),null);
});

test('wrong-case existing STOP is discovered and preserved rather than renamed or ignored',async()=>{
 const frozen={status:'STOP',primary:{failure_id:'wrong-case-first'}},fx=fixture(undefined,{existingStop:frozen,stopName:'stop.json'}),result=await fx.run();
 eq(result.status,'STOP');eq(result.reconciliation.status,'STOP');eq(fx.read('stop.json'),frozen);
 eq(fx.actions.filter(a=>a==='browser-launch').length,0);
});

test('a STOP file falsely claiming PASS is preserved as conflicting evidence and never accepted',async()=>{
 const frozen={status:'BROWSER_BATCH_PASS',primary:{failure_id:'invalid-pass-receipt'}},fx=fixture(undefined,{existingStop:frozen}),result=await fx.run();
 eq(result.status,'STOP');eq(result.reconciliation.status,'STOP');eq(fx.read('STOP.json'),frozen);
 eq(fx.actions.filter(a=>a==='browser-launch').length,0);
});

test('a late on-disk STOP cannot yield an otherwise successful browser PASS',async()=>{
 const fx=fixture(undefined,{lateStop:true}),result=await fx.run();
 eq(result.status,'STOP');eq(result.reconciliation.status,'STOP');ok(fx.read('STOP.json'));
});

test('a STOP arriving during teardown is reconciled before final PASS is written',async()=>{
 const fx=fixture(undefined,{stopDuringTeardown:true}),result=await fx.run();
 eq(result.status,'STOP');eq(result.reconciliation.status,'STOP');eq(fx.read('STOP.json').primary.failure_id,'external-failure-2');
});

for(const kind of ['duplicate-finished','duplicate-response','identity-mutation'])test('late teardown '+kind+' cannot survive final reconciliation as PASS',async()=>{
 const fx=fixture(undefined,{lateTeardownKind:kind}),result=await fx.run();
 eq(result.status,'STOP');eq(result.reconciliation.status,'STOP');eq(fx.process.exitCode,2);
 eq(fx.read('STOP.json').primary.failure_id,result.primary.failure_id);
 const snapshot=result.failure_evidence.snapshot;
 if(kind==='identity-mutation')ok(snapshot.requests.some(record=>record.identityStable===false));
 else ok(snapshot.collector_errors.length>0);
 ok(!JSON.stringify(result).includes('SENSITIVE_TEARDOWN_SENTINEL'));
});

test('a pre-existing PASS report is preserved and cannot make the current failed report write look successful',async()=>{
 const fx=fixture(),frozen={status:'BROWSER_BATCH_PASS',provenance:'frozen-prior-report'};
 fx.put('browser-en-desktop.json',frozen);await fx.run();
 eq(fx.read('browser-en-desktop.json'),frozen);eq(JSON.parse(fx.stdout.join('')).status,'STOP');eq(fx.process.exitCode,2);
 ok(fx.read('STOP.json').primary.failure_id);eq(fx.read('STOP.json').primary.error.code,'EEXIST');
});

test('the original frozen writer and capture defects remain reproducible without mutating history',async()=>{
 const stopPath=ORIGINAL.replace(/browser\.cjs$/,'STOP.json');
 const digest=file=>crypto.createHash('sha256').update(fs.readFileSync(file)).digest('hex');
 const before=[digest(ORIGINAL),digest(stopPath)],original=fixture(ORIGINAL,{failedType:'stylesheet'});
 assert.throws(()=>original.api.__offlineSave('STOP.json',{status:'STOP'}),/EVIDENCE_NAME/);assertions++;
 const result=await original.run();eq(result.status,'STOP');eq(result.failure_evidence,undefined);
 eq([digest(ORIGINAL),digest(stopPath)],before);
});
