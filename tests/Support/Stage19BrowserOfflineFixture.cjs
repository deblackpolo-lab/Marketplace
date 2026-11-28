'use strict';

// Strict VM transport doubles for the real retained/copied coordinator. No socket,
// browser, application bootstrap, private input, native connector or child process.
const fs=require('node:fs'),path=require('node:path'),crypto=require('node:crypto');
const vm=require('node:vm'),{EventEmitter}=require('node:events');
const ROOT=path.resolve(__dirname,'../..');
// Optional retained native-harness contracts require explicitly reviewed artifacts.
// They are not part of the portable published application-security test workflow.
const ORIGINAL=process.env.SAMASS_STAGE19_BROWSER_ORIGINAL;
const BASE='http://127.0.0.1:8046';
const sha=value=>crypto.createHash('sha256').update(value).digest('hex');
const normalize=value=>path.resolve(String(value)).replaceAll('\\','/');

function fixture(sourceFile=process.env.SAMASS_STAGE19_BROWSER_SOURCE,scenario={}){
 if(typeof sourceFile!=='string'||sourceFile.length===0)throw new Error('Optional retained-harness source must be supplied explicitly; see tests/README.md.');
 const source=fs.readFileSync(sourceFile,'utf8');
 const privateRoot=/const PRIVATE='([^']+)'/.exec(source)?.[1];
 if(!privateRoot)throw new Error('A literal private evidence root is required.');
 const files=new Map(),directories=new Set(),writes=[],actions=[],requireNames=[],readNames=[];
 const k=value=>normalize(value).toLowerCase();
 for(let folder=normalize(privateRoot);;folder=normalize(path.dirname(folder))){
  directories.add(k(folder));const parent=normalize(path.dirname(folder));if(parent===folder)break;
 }
 const put=(name,value)=>files.set(k(name),{name:normalize(name),bytes:Buffer.from(typeof value==='string'?value:JSON.stringify(value))});
 const full=name=>path.join(privateRoot,name);
 function stat(name){
  const isDir=directories.has(k(name)),isFile=files.has(k(name));
  if(!isDir&&!isFile){const error=new Error('ENOENT');error.code='ENOENT';throw error;}
  return {isDirectory:()=>isDir,isFile:()=>isFile,isSymbolicLink:()=>scenario.symlinkDirectory===normalize(name),nlink:1,ino:1,dev:1};
 }
 const fakeFs={
  constants:fs.constants,
  existsSync:name=>files.has(k(name))||directories.has(k(name)),
  readFileSync(name,encoding){readNames.push(normalize(name));const entry=files.get(k(name));if(!entry)throw Object.assign(new Error('ENOENT'),{code:'ENOENT'});return encoding?entry.bytes.toString(encoding):Buffer.from(entry.bytes);},
  writeFileSync(name,value,options={}){
   if((typeof options==='string'?null:options.flag)==='wx'&&files.has(k(name)))throw Object.assign(new Error('EEXIST'),{code:'EEXIST'});
   if(scenario.failStopWrite&&path.basename(String(name))==='STOP.json')throw Object.assign(new Error('EACCES'),{code:'EACCES'});
   put(name,value);writes.push({name:normalize(name),options,sequence:actions.push('write:'+path.basename(String(name)))});
  },
  lstatSync:stat,statSync:stat,
  readdirSync(folder){const prefix=k(folder)+'/';return [...files.values()].filter(e=>k(e.name).startsWith(prefix)&&!k(e.name).slice(prefix.length).includes('/')).map(e=>path.basename(e.name));},
  realpathSync(name){return scenario.redirectDirectory===normalize(name)?normalize(privateRoot+'-outside'):normalize(name);},
 };
 fakeFs.realpathSync.native=fakeFs.realpathSync;
 const pins={'C:/synthetic/source.js':sha('synthetic source')};
 put('C:/synthetic/source.js','synthetic source');
 const bundle=sha(JSON.stringify(pins));
 const binding={authorization:'owner-attachment-f6ac09ce-aafd-4705-8f6d-902d355eaa55',run_id:'75ff15acb98e488596bd31955ed90688',source_pins:pins,source_bundle_sha256:bundle};
 const proof={binding,receipt:{capture:{snapshot_finished_utc:new Date().toISOString(),purpose:'post21_read'},counts:{seller_product:0,product_stock_movement:0}}};
 put(full('web-proof-en-desktop.json'),proof);
 put(full('web-preflight-en-desktop.json'),{status:'WEB_PREFLIGHT_PASS',batch:'en-desktop',proof_file:'web-proof-en-desktop.json',proof_sha256:sha(JSON.stringify(proof)),source_bundle_sha256:bundle});
 put(full('browser-acceptance.json'),{security:'GO',qa:'GO',source_bundle_sha256:bundle});
 put(full('native-result.json'),{status:'NATIVE_READ_INTEGRATION_PASS'});
 put(full('postddl-archive.json'),{tables:{client:{columns:[{COLUMN_NAME:'id'},{COLUMN_NAME:'email'}],rows:[[{type:'integer',value:'4'},{type:'bytes',value:Buffer.from('fictional@example.test').toString('base64')}]]}}});
 // Seed only the VM's in-memory input names from the explicitly supplied source.
 // No input.json is read from disk and no user-specific backup location is known.
 for(const match of source.matchAll(/['"]([^'"\r\n]+\/input\.json)['"]/g))put(match[1],{fixture_passwords:{4:'synthetic-only-password'}});
 if(scenario.existingStop)put(full(scenario.stopName||'STOP.json'),scenario.existingStop);
 let activeResponseWaiter=null,time=0;
 const context={setDefaultTimeout(){},setDefaultNavigationTimeout(){},async route(pattern,handler){context.routeHandler=handler;},async addInitScript(){},async close(){actions.push('context-close');lateTeardownEvents();if(scenario.teardownFailure)throw new Error('SYNTHETIC_CONTEXT_CLOSE');}};
 const page=new EventEmitter();page._url='about:blank';page.context=()=>context;
 const frame={page:()=>page,url:()=>page._url,parentFrame:()=>null};
 page.mainFrame=()=>frame;page.frames=()=>[frame];page.url=()=>page._url;
 const requests=[];
 function request(url,type='document',method='GET',code=null,extra={}){
 const value={url,type,method,code,frame,...extra};
  const object={value,url:()=>value.url,resourceType:()=>value.type,method:()=>value.method,
   failure:()=>value.code===null?null:{errorText:value.code},frame:()=>value.frame,
   isNavigationRequest:()=>value.type==='document',redirectedFrom:()=>value.from||null,redirectedTo:()=>value.to||null,
   headers:()=>{throw new Error('Forbidden request headers read');},postData:()=>{throw new Error('Forbidden request body read');}};
  requests.push(object);return object;
 }
 function response(req,status){return {url:()=>req.url(),status:()=>status,request:()=>req,headers:()=>({'cache-control':'no-store, private',pragma:'no-cache','x-content-type-options':'nosniff','content-security-policy':"frame-ancestors 'none'"})};}
 function lateTeardownEvents(){
  if(!scenario.lateTeardownKind)return;
  const req=requests.at(-1);if(!req)throw new Error('Missing synthetic teardown request');
  if(scenario.lateTeardownKind==='duplicate-finished')page.emit('requestfinished',req);
  else if(scenario.lateTeardownKind==='duplicate-response')page.emit('response',response(req,200));
  else if(scenario.lateTeardownKind==='identity-mutation')req.value.url=BASE+'/client?token=SENSITIVE_TEARDOWN_SENTINEL';
  else throw new Error('Unknown synthetic teardown scenario');
 }
 async function issue(req,status=200){
  if(!req.value.missingRequestEvent)page.emit('request',req);
  // Native CSP may fail before interception; this emits that event order without a fake abort receipt.
  if(context.routeHandler&&!req.value.preRouteFailure)await context.routeHandler({request:()=>req,async continue(){actions.push('continue');},async abort(){actions.push('abort');req.value.code=req.value.code||'net::ERR_FAILED';req.value.failedEventEmitted=true;page.emit('requestfailed',req);}});
  if(req.value.mutateAfterStarted)req.value.url=BASE+'/assets/mutated.css?password=SENSITIVE_PATH_SENTINEL';
  if(req.value.code!==null||req.value.forceFailed){
   if(!req.value.failedEventEmitted)page.emit('requestfailed',req);
   if(req.value.contradictoryFinish)page.emit('requestfinished',req);
   return null;
  }
  const result=response(req,status);page.emit('response',result);page.emit('requestfinished',req);
  if(activeResponseWaiter&&activeResponseWaiter.predicate(result)){activeResponseWaiter.resolve(result);activeResponseWaiter=null;}
  return result;
 }
 page.goto=async url=>{
  page._url=url;const pathname=new URL(url).pathname;
  const result=await issue(request(url),pathname==='/client'&&scenario.documentStatus?scenario.documentStatus:pathname.endsWith('/1')||pathname.endsWith('/999999')?404:200);
  page.emit('framenavigated',frame);
  if(pathname==='/client')for(const type of scenario.completedTypes||[])await issue(request(BASE+'/assets/completed-'+type,type,'GET',null,{
   mutateAfterStarted:scenario.completedMutation,missingRequestEvent:scenario.completedMissingRequestEvent,
   from:scenario.completedUnobservedRedirect?request(BASE+'/assets/unobserved-prior',type):null}));
  if(scenario.failedType&&pathname==='/client'){
   let prior=null;
   if(scenario.redirect){prior=request(BASE+'/assets/css/helper.css','stylesheet');await issue(prior,302);}
   for(let index=0;index<(scenario.failedCopies||1);index++){
    const failed=request(scenario.failedUrl||BASE+'/assets/css/main.css?token=SENSITIVE_QUERY_SENTINEL',scenario.failedType,'GET',scenario.failureCode===undefined?'net::ERR_CONNECTION_REFUSED':scenario.failureCode,{forceFailed:scenario.missingDetails,preRouteFailure:scenario.preRouteFailure,contradictoryFinish:scenario.contradictoryFinish,mutateAfterStarted:scenario.identityMismatch,from:prior});
    if(prior)prior.value.to=failed;
    await issue(failed);
   }
  }
  if(pathname==='/client'&&scenario.consoleMessage)page.emit('console',{type:()=> 'error',text:()=>scenario.consoleMessage,location:()=>({url:BASE+'/assets/js/helper.js?token=SENSITIVE_CONSOLE_URL_SENTINEL'})});
  if(pathname==='/client'&&scenario.pageError)page.emit('pageerror',new Error(scenario.pageError));
  return result;
 };
 page.waitForLoadState=async()=>{
  if(scenario.lateStop&&page._url===BASE+'/client'&&actions.includes('fill'))put(full(scenario.stopName||'STOP.json'),{status:'STOP',primary:{failure_id:'external-failure-1',error:{code:'EXTERNAL_SYNTHETIC_STOP'}}});
 };page.waitForFunction=async()=>{};
 page.evaluate=async fn=>String(fn).includes('scrollWidth')?{viewport:1280,width:1280}:String(fn).includes("method:'HEAD'")?{status:200,body_length:0,headers:{'cache-control':'no-store, private',pragma:'no-cache','x-content-type-options':'nosniff','content-security-policy':"frame-ancestors 'none'"}}:(scenario.violations||[]);
 page.waitForResponse=predicate=>new Promise(resolve=>{activeResponseWaiter={predicate,resolve};});
 page.waitForURL=async predicate=>{if(!predicate(new URL(page._url)))throw new Error('Synthetic URL mismatch');};
 page.screenshot=async()=>{actions.push('screenshot');};
 page.locator=selector=>({async count(){return selector==='form'||selector==='#password'?1:0;},async innerText(){return selector==='h1'?'Your products':'No products are assigned to your store.';},async getAttribute(name){return name==='lang'?'en':BASE+(page._url.endsWith('/account')?'/Deconnexion_client':'/clientPost');},async fill(){actions.push('fill');},async click(){
  const logout=page._url.endsWith('/account'),post=logout?'/Deconnexion_client':'/clientPost';await issue(request(BASE+post,'document','POST'),302);page._url=BASE+(logout?'/client':'/account');await issue(request(page._url));
 }});
 context.newPage=async()=>page;
 const browser={async newContext(){return context;},async close(){actions.push('browser-close');if(scenario.stopDuringTeardown)put(full('STOP.json'),{status:'STOP',primary:{failure_id:'external-failure-2',error:{code:'TEARDOWN_SYNTHETIC_STOP'}}});if(scenario.browserTeardownFailure)throw new Error('SYNTHETIC_BROWSER_CLOSE');},async newBrowserCDPSession(){return {async send(){return {arguments:['synthetic','--enable-automation','--proxy-server=http://127.0.0.1:9','--proxy-bypass-list=<-loopback>;127.0.0.1:8046']};},async detach(){}};}};
 const launch=require('../Support/Stage18BrowserLaunch.cjs');
 const stdout=[],processDouble={stdout:{write:value=>stdout.push(value)},argv:['node',sourceFile,'en-desktop'],exitCode:0};
 const moduleDouble={exports:{}};
 function strictRequire(name){
  requireNames.push(name);
  if(name==='node:fs')return fakeFs;if(name==='node:path')return path;if(name==='node:crypto')return crypto;
  if(name.endsWith('/node_modules/playwright'))return {chromium:{async launch(){actions.push('browser-launch');return browser;}}};
  if(name.endsWith('/tests/Support/Stage18BrowserLaunch.cjs'))return launch;
  if(name.endsWith('/tests/Support/Stage18BrowserDiagnostics.cjs'))return require('../Support/Stage18BrowserDiagnostics.cjs');
  throw new Error('Forbidden VM import: '+name);
 }
 strictRequire.main={};
 const sandbox={require:strictRequire,module:moduleDouble,exports:moduleDouble.exports,process:processDouble,Buffer,URL,Date,console:{log(){throw new Error('Unexpected console log');}},performance:{now:()=>time++,timeOrigin:0},__dirname:path.dirname(sourceFile),__filename:sourceFile,__SAMASS_OFFLINE_FIXTURE__:scenario.disableOfflineFixture!==true};
 vm.runInNewContext(source+'\nmodule.exports.__offlineRun=run;module.exports.__offlineSave=save;',{...sandbox},{filename:sourceFile,timeout:3000,codeGeneration:{strings:false,wasm:false}});
 return {api:moduleDouble.exports,files,writes,actions,privateRoot,process:processDouble,stdout,requireNames,readNames,page,context,requests,request,issue,put(name,value){put(full(name),value);},read(name){const entry=files.get(k(full(name)));return entry?JSON.parse(entry.bytes.toString()):null;},async run(){await moduleDouble.exports.__offlineRun('en-desktop');return this.read('browser-en-desktop.json');}};
}
module.exports={fixture,ORIGINAL,ROOT,BASE,sha};
