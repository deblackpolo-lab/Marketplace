'use strict';
const fs=require('fs'),path=require('path'),{adminFragment,out}=require('./render.cjs'),model=require('./admin-data.cjs');
const definitions=require('../../resources/views/auth/stage16/admin/definitions.json');
const output={};
for(const lang of ['en','fr']){output['admin-dashboard-'+lang]=adminFragment(lang);for(const [page,spec]of Object.entries(definitions))output['admin-'+page+'-'+lang]={model:model(page,lang,spec)};}
fs.writeFileSync(path.join(out,'admin-content.json'),JSON.stringify(output));
console.log(JSON.stringify({admin_content:Object.keys(output).length,database_connections:0}));
