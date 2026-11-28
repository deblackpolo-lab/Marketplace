(() => {
'use strict';
const root=document.querySelector('.sr-reference');if(!root)return;
root.querySelectorAll('[data-sr-tabs]').forEach(group=>{
 const tabs=[...group.querySelectorAll('[data-sr-tab]')].filter(t=>t.closest('[data-sr-tabs]')===group);
 const choose=tab=>{tabs.forEach(t=>{const active=t===tab;t.setAttribute('aria-selected',String(active));t.tabIndex=active?0:-1;const panel=document.getElementById(t.getAttribute('aria-controls'));if(panel&&panel.closest('[data-sr-tabs]')===group)panel.hidden=!active;});};
 tabs.forEach((tab,index)=>{tab.addEventListener('click',()=>choose(tab));tab.addEventListener('keydown',event=>{let next;if(event.key==='ArrowRight')next=(index+1)%tabs.length;if(event.key==='ArrowLeft')next=(index-1+tabs.length)%tabs.length;if(event.key==='Home')next=0;if(event.key==='End')next=tabs.length-1;if(next!==undefined){event.preventDefault();choose(tabs[next]);tabs[next].focus();}});});
});
root.querySelectorAll('[data-sr-list]').forEach(list=>{
 const rows=[...list.querySelectorAll('[data-sr-row]')],search=list.querySelector('[data-sr-search]'),status=list.querySelector('select[data-sr-status]'),rating=list.querySelector('select[data-sr-rating]'),sort=list.querySelector('select[data-sr-sort]'),count=list.querySelector('[data-sr-count]'),pager=list.querySelector('[data-sr-pagination]'),empty=list.querySelector('[data-sr-empty]');
 if(!rows.length||!pager)return;
 let page=1;const perPage=5;
 const paint=()=>{
  const query=(search?.value||'').trim().toLocaleLowerCase(document.documentElement.lang);
  const visible=rows.filter(row=>(!query||row.textContent.toLocaleLowerCase(document.documentElement.lang).includes(query))&&(!status||status.value==='all'||row.dataset.srStatus===status.value)&&(!rating||rating.value==='all'||row.dataset.srRating===rating.value));
  if(sort?.value==='name')visible.sort((a,b)=>a.dataset.srName.localeCompare(b.dataset.srName,document.documentElement.lang));
  else if(sort?.value==='amount')visible.sort((a,b)=>Number(a.dataset.srAmount)-Number(b.dataset.srAmount));
  else visible.sort((a,b)=>Number(a.dataset.srOrder)-Number(b.dataset.srOrder));
  const pages=Math.max(1,Math.ceil(visible.length/perPage));page=Math.min(page,pages);rows.forEach(row=>row.hidden=true);
  visible.forEach(row=>row.parentElement.append(row));visible.slice((page-1)*perPage,page*perPage).forEach(row=>row.hidden=false);
  if(empty)empty.hidden=visible.length!==0;
  count.textContent=root.dataset.srShowing+' '+(visible.length?(page-1)*perPage+1:0)+'–'+Math.min(page*perPage,visible.length)+' '+root.dataset.srOf+' '+visible.length+' '+root.dataset.srExamples;
  pager.replaceChildren();
  const add=(text,next,disabled,current=false)=>{const button=document.createElement('button');button.type='button';button.textContent=text;button.dataset.srPage=String(next);button.disabled=disabled;button.setAttribute('aria-label',text);if(current)button.setAttribute('aria-current','page');button.addEventListener('click',()=>{page=next;paint();});pager.append(button);};
  add(root.dataset.srPrev,page-1,page===1);for(let n=1;n<=pages;n++)add(String(n),n,false,n===page);add(root.dataset.srNext,page+1,page===pages);
 };
 [search,status,rating,sort].filter(Boolean).forEach(control=>control.addEventListener(control.tagName==='INPUT'?'input':'change',()=>{page=1;paint();}));paint();
});
root.querySelectorAll('.sr-anchor-tabs a').forEach(link=>link.addEventListener('click',()=>{link.parentElement.querySelectorAll('a').forEach(a=>a.removeAttribute('aria-current'));link.setAttribute('aria-current','location');}));
})();
