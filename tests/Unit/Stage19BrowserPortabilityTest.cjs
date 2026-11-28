'use strict';
const {test}=require('node:test'),assert=require('node:assert/strict');
const fs=require('node:fs'),path=require('node:path');

test('optional retained-harness helper cannot fall back to a private machine path',()=>{
 const saved=process.env.SAMASS_STAGE19_BROWSER_SOURCE;
 delete process.env.SAMASS_STAGE19_BROWSER_SOURCE;
 try {
  const {fixture}=require('../Support/Stage19BrowserOfflineFixture.cjs');
  assert.throws(()=>fixture(),/must be supplied explicitly/);
  assert.throws(()=>fixture(''),/must be supplied explicitly/);
 } finally {
  if(saved===undefined)delete process.env.SAMASS_STAGE19_BROWSER_SOURCE;
  else process.env.SAMASS_STAGE19_BROWSER_SOURCE=saved;
 }
});

test('published source security checks remain present; optional harness inputs are documented',()=>{
 const root=path.resolve(__dirname,'../..');
 for(const file of ['tests/Feature/Stage17AuthorizationBoundaryTest.php','tests/Feature/Stage18SellerBoundaryTest.php',
  'tests/Feature/Stage19ProductReadBoundaryTest.php','tests/Unit/AdminPresentationTest.php',
  'tests/Unit/Stage19ProductReadListTest.php','tests/Unit/Stage18BrowserResourcesTest.cjs',
  'tests/Unit/Stage18CsrfTransportTest.cjs'])assert(fs.existsSync(path.join(root,file)),file);
 const helper=fs.readFileSync(path.join(root,'tests/Support/Stage19BrowserOfflineFixture.cjs'),'utf8');
 assert(!helper.includes('.codex/backups'));
 const instructions=fs.readFileSync(path.join(root,'tests/README.md'),'utf8');
 assert(instructions.includes('SAMASS_STAGE19_BROWSER_SOURCE'));
 assert(instructions.includes('SAMASS_STAGE19_BROWSER_ORIGINAL'));
 assert(instructions.includes('not mandatory application-security tests'));
});
