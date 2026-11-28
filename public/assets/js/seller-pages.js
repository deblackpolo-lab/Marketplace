(() => {
'use strict';
const body=document.body;if(!body.classList.contains('seller-shell'))return;
const toggle=document.querySelector('[data-seller-menu]'),side=document.querySelector('#seller-navigation'),backdrop=document.querySelector('[data-seller-close]'),mobile=matchMedia('(max-width:1000px)');
if(!toggle||!side)return;
const toggles=[...document.querySelectorAll('[data-seller-menu],[data-seller-brand]')];
let collapsed=false;try{collapsed=sessionStorage.getItem('samassSellerSidebar')==='collapsed';}catch{}
const update=()=>{
 const open=body.classList.contains('ds-navigation-open');
 body.classList.toggle('ds-sidebar-collapsed',!mobile.matches&&collapsed);
 side.inert=mobile.matches&&!open;
 const expanded=mobile.matches?open:!collapsed;
 const action=mobile.matches?(open?toggle.dataset.close:toggle.dataset.open):(collapsed?toggle.dataset.expand:toggle.dataset.collapse);
 toggles.forEach(control=>{control.setAttribute('aria-expanded',String(expanded));control.setAttribute('aria-label',(control.hasAttribute('data-seller-brand')?'Samass Market — ':'')+action);control.title=action;});
 if(backdrop)backdrop.hidden=!(mobile.matches&&open);
};
const close=()=>{const wasOpen=body.classList.contains('ds-navigation-open');body.classList.remove('ds-navigation-open');update();if(wasOpen)toggle.focus();};
toggles.forEach(control=>control.addEventListener('click',()=>{if(mobile.matches){const open=!body.classList.contains('ds-navigation-open');body.classList.toggle('ds-navigation-open',open);update();if(open)side.querySelector('[aria-current="page"]')?.focus();else toggle.focus();}else{collapsed=!collapsed;try{sessionStorage.setItem('samassSellerSidebar',collapsed?'collapsed':'expanded');}catch{}update();}}));
backdrop?.addEventListener('click',close);
document.addEventListener('keydown',event=>{
 if(event.key==='Escape'&&mobile.matches){close();return;}
 if(event.key==='Tab'&&mobile.matches&&body.classList.contains('ds-navigation-open')){
  const nodes=[...side.querySelectorAll('a[href],button:not(:disabled),summary')].filter(n=>n.getClientRects().length&&!n.closest('[inert]'));
  const first=nodes[0],last=nodes.at(-1);if(!first)return;
  if(event.shiftKey&&document.activeElement===first){event.preventDefault();last.focus();}
  else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first.focus();}
 }
});
side.addEventListener('click',event=>{if(event.target.closest('a')&&mobile.matches)close();});
mobile.addEventListener('change',()=>{const inside=side.contains(document.activeElement);body.classList.remove('ds-navigation-open');update();if(mobile.matches&&inside)toggle.focus();});
update();
// Existing owner-page DTO filtering/sorting only; no request or inventory mutation.
const table=document.querySelector('[data-owned-table]'),search=document.querySelector('[data-owned-search]'),sort=document.querySelector('[data-owned-sort]');
if(table&&search&&sort){
 const rows=[...table.querySelectorAll('[data-owned-product]')],tbody=table.tBodies[0],empty=document.querySelector('[data-owned-empty]');
 const apply=()=>{const q=search.value.trim().toLocaleLowerCase(document.documentElement.lang);let count=0;const ordered=[...rows];if(sort.value==='name')ordered.sort((a,b)=>a.dataset.name.localeCompare(b.dataset.name,document.documentElement.lang));if(sort.value==='quantity')ordered.sort((a,b)=>Number(a.dataset.quantity)-Number(b.dataset.quantity));ordered.forEach(row=>{row.hidden=!row.dataset.name.toLocaleLowerCase(document.documentElement.lang).includes(q);if(!row.hidden)count++;tbody.append(row);});if(empty)empty.hidden=count>0||rows.length===0;};
 search.addEventListener('input',apply);sort.addEventListener('change',apply);
}
})();
