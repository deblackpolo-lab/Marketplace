'use strict';
const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path'),crypto=require('node:crypto'),D=require('./data.cjs'),{page,out,root}=require('./render.cjs');
const sha=s=>crypto.createHash('sha256').update(s).digest('hex');
const before=JSON.stringify(D),reports=[];
for(const key of ['customer-account','seller-dashboard','seller-management','admin-dashboard',...Object.keys(require('../../resources/views/auth/stage16/admin/definitions.json')).map(p=>'admin-'+p),...require('./seller-data.cjs').pages.filter(p=>p!=='dashboard').map(p=>'seller-'+p),...['orders','wishlist','addresses','details','password','notifications','support','order','order-100439','order-100421','order-100403','orders-empty','addresses-empty'].map(p=>'customer-'+p)])for(const lang of ['en','fr']){
 const a=page(key,lang),b=page(key,lang);assert.equal(a,b,'Deterministic HTML');assert(/SAMPLE DATA (?:—|&mdash;) VISUAL PREVIEW ONLY/.test(a));assert(a.includes('<html lang="'+lang+'"'));if(!/^(?:seller-(promotions|reviews|store)|admin-(reviews|promotions|banners|content|settings|roles|audit|backup))/.test(key))assert(a.includes('FCFA'));assert(!/\bGH[₵¢]|GHC/.test(a));assert(!/<form\b|style=|on(?:click|submit)=|name=["']_token/.test(a));const external=[...a.matchAll(/https?:\/\/[^"'<>\s]+/g)].map(m=>m[0]).filter(u=>u!=='http://www.w3.org/2000/svg');for(const u of external)assert(/^http:\/\/127\.0\.0\.1:8052\/(?:en|fr)(?:\/(?:boutique|shops|contact-us|shopping-cart))?$/.test(u),'Unapproved outgoing URL');
 for(const email of a.match(/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]+/g)||[])assert(email.endsWith('@example.invalid'));
 for(const m of a.matchAll(/\bsrc="([^"]+)"/g)){if(m[1]==='/preview.js')continue;const relative=m[1].startsWith('/storage/')?'storage/app/public/'+m[1].slice(9):'public'+m[1];assert(fs.existsSync(path.join(root,relative)),relative);}
 for(const m of a.matchAll(/<button\b([^>]*)>/g)){assert(/\bdisabled\b|\bdata-ad-campaign-tab\b|\bdata-ad-chart-tab\b|\bdata-ad-menu\b|\bdata-ad-close\b|\bdata-ad-subtoggle\b|\bdata-ad-reset\b|\bdata-ad-details\b|\bdata-menu\b|\bdata-seller-menu\b|\bdata-seller-close\b|\bdata-seller-brand\b|\bdata-sr-tab\b|\bdata-order-filter\b/.test(m[1]),'Unexpected enabled action');}
 assert.equal(fs.readFileSync(path.join(out,key+'-'+lang+'.html'),'utf8'),a);
 if(key.startsWith('customer-')){
  for(const native of a.matchAll(/href="(http:\/\/127\.0\.0\.1:8052[^"]*)"/g))assert(new URL(native[1]).pathname==='/'+lang||new URL(native[1]).pathname.startsWith('/'+lang+'/'),'Wrong outgoing language');
  assert(a.includes('aria-describedby="pv-search-help"'));assert(a.includes('id="pv-search-help"'));
  const aside=a.match(/<aside class="pv-account-sidebar">([\s\S]*?)<\/aside>/)[1];
  const nav=aside.match(/<nav[^>]*>([\s\S]*?)<\/nav>/)[1];
  const links=[...nav.matchAll(/<a\b[^>]*href="([^"]+)"/g)].map(m=>m[1]);
  assert.equal(links.length,8);assert.equal(new Set(links).size,8);
  assert.equal((nav.match(/aria-current="page"/g)||[]).length,1);
  for(const href of links)assert(fs.existsSync(path.join(out,href.slice(1))));
 }
 if(key.startsWith('seller-')){
  const canonical=key==='seller-management'?'products':key.slice(7);
  const links=[...a.matchAll(/<a\b([^>]*data-seller-destination="([^"]+)"[^>]*)>/g)];
  assert.equal(links.length,10);assert.equal(new Set(links.map(m=>m[2])).size,10);
  for(const link of links){assert(link[1].includes('href="/seller-'+link[2]+'-'+lang+'.html"'));assert(link[1].includes('title="'));assert(link[1].includes('aria-label="'));}
  const active=links.filter(m=>m[1].includes('aria-current="page"'));assert.equal(active.length,1);assert.equal(active[0][2],canonical);
  assert(a.includes('data-seller-menu'));assert(a.includes('aria-controls="seller-navigation"'));assert(a.includes('data-seller-close'));
  if(canonical==='products')assert(!a.includes('id="sample-orders"'),'Products and Orders are separate');
  if(canonical==='orders')assert(!a.includes('id="sample-products"'),'Orders and Products are separate');
 }
 if(key.startsWith('admin-')){const links=[...a.matchAll(/<a\b([^>]*data-admin-destination="([^"]+)"[^>]*)>/g)];assert.equal(links.length,20);assert.equal(new Set(links.map(m=>m[2])).size,20);const active=links.filter(m=>m[1].includes('aria-current="page"'));assert.equal(active.length,1);assert.equal(active[0][2],key.slice(6));assert(a.includes('data-ad-menu'));assert(a.includes('aria-controls="admin-navigation"'));}
 reports.push({page:key,lang,deterministic_sha256:sha(a),forms:0,source:'fictional-only',business_actions_disabled:true});
}
assert.equal(before,JSON.stringify(D),'Rendering cannot mutate fixture data');
assert.equal(new Set(D.products.map(p=>p.id)).size,D.products.length);
assert(D.products.every(p=>p.id.startsWith('PV-')&&p.sku.startsWith('DEMO-')));
assert(D.orders.every(o=>o.id.startsWith('SAMPLE-')));
assert.equal(D.sellerDistribution.reduce((a,b)=>a+b),156);assert.equal(D.adminDistribution.reduce((a,b)=>a+b),4862);
assert.equal(D.labels?Object.values(D.labels).filter(v=>v.length!==2).length:1,0);
fs.writeFileSync(path.join(out,'../offline-validation.json'),JSON.stringify({pages:reports,database_connections:0,passed:true},null,2));console.log(JSON.stringify({fixture_checks:reports.length,passed:true,database_connections:0}));
