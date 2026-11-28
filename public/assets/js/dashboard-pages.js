(() => {
'use strict';
const toggle=document.querySelector('[data-dashboard-menu]');
const mobile=matchMedia('(max-width:1000px)');
const sidebar=document.querySelector('.ds-sidebar');
const sync=()=>{const expanded=mobile.matches?document.body.classList.contains('ds-navigation-open'):!document.body.classList.contains('ds-sidebar-collapsed');toggle?.setAttribute('aria-expanded',String(expanded));if(sidebar)sidebar.inert=!expanded;};
const close=()=>{if(mobile.matches&&sidebar?.contains(document.activeElement))toggle?.focus();document.body.classList.remove('ds-navigation-open');sync();};
toggle?.addEventListener('click',()=>{document.body.classList.toggle(mobile.matches?'ds-navigation-open':'ds-sidebar-collapsed');sync();});
mobile.addEventListener('change',()=>{document.body.classList.remove('ds-navigation-open','ds-sidebar-collapsed');sync();});sync();
document.addEventListener('keydown',event=>{if(event.key==='Escape')close();});
document.querySelector('.ds-sidebar nav')?.addEventListener('click',event=>{if(event.target.closest('a'))close();});
const table=document.querySelector('[data-owned-table]'),search=document.querySelector('[data-owned-search]'),sort=document.querySelector('[data-owned-sort]');
if(table&&search&&sort){const rows=[...table.querySelectorAll('[data-owned-product]')],body=table.tBodies[0],empty=document.querySelector('[data-owned-empty]');
const apply=()=>{const query=search.value.trim().toLocaleLowerCase(document.documentElement.lang);let count=0;const ordered=[...rows];if(sort.value==='name')ordered.sort((a,b)=>a.dataset.name.localeCompare(b.dataset.name,document.documentElement.lang));if(sort.value==='quantity')ordered.sort((a,b)=>Number(a.dataset.quantity)-Number(b.dataset.quantity));ordered.forEach(row=>{row.hidden=!row.dataset.name.toLocaleLowerCase(document.documentElement.lang).includes(query);if(!row.hidden)count++;body.append(row);});empty.hidden=count>0||rows.length===0;};search.addEventListener('input',apply);sort.addEventListener('change',apply);}
})();
