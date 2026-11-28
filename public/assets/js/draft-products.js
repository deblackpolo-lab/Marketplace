(() => {
'use strict';
// Presentation only: no network requests, submission interception or stock writes.
const navigation=document.querySelector('[data-dp-tabs]');
if(navigation){
    const tabs=[...navigation.querySelectorAll('a[href^="#draft-"]')];
    const panels=tabs.map(tab=>document.getElementById(tab.hash.slice(1)));
    if(tabs.length&&panels.every(Boolean)){
        navigation.setAttribute('role','tablist');
        const select=(hash,focus=false)=>{let selected=tabs.findIndex(tab=>tab.hash===hash);if(selected<0)selected=0;
            tabs.forEach((tab,i)=>{tab.id='tab-'+panels[i].id;tab.setAttribute('role','tab');tab.setAttribute('aria-controls',panels[i].id);tab.setAttribute('aria-selected',String(i===selected));tab.tabIndex=i===selected?0:-1;panels[i].setAttribute('role','tabpanel');panels[i].setAttribute('aria-labelledby',tab.id);panels[i].hidden=i!==selected;});
            if(focus)tabs[selected].focus();
        };
        tabs.forEach((tab,i)=>{tab.addEventListener('click',event=>{event.preventDefault();history.replaceState(null,'',tab.hash);select(tab.hash);});tab.addEventListener('keydown',event=>{const keys={ArrowRight:(i+1)%tabs.length,ArrowLeft:(i+tabs.length-1)%tabs.length,Home:0,End:tabs.length-1};if(Object.hasOwn(keys,event.key)){event.preventDefault();const target=tabs[keys[event.key]];history.replaceState(null,'',target.hash);select(target.hash,true);}});});
        addEventListener('hashchange',()=>select(location.hash));select(location.hash);
    }
}
document.querySelectorAll('[data-dp-upload]').forEach(form=>{
    const input=form.querySelector('input[type="file"]'),mode=form.querySelector('[name="replace_id"]'),label=form.querySelector('[data-dp-file-name]');
    if(!input||!mode||!label)return;const empty=label.textContent;
    input.addEventListener('change',()=>{label.textContent=input.files?.[0]?.name||empty;});
    document.querySelectorAll('[data-dp-replace]').forEach(button=>button.addEventListener('click',()=>{if([...mode.options].some(option=>option.value===button.dataset.dpReplace)){mode.value=button.dataset.dpReplace;input.focus();}}));
});
document.querySelectorAll('[data-dp-stock]').forEach(form=>{
    const input=form.querySelector('[name="delta"]'),preview=form.querySelector('[data-dp-projection]'),output=form.querySelector('[data-dp-projected]');
    const raw=form.dataset.currentStock;if(!input||!preview||!output||!/^\d+$/.test(raw))return;
    const current=Number(raw),limit=2147483647;if(!Number.isSafeInteger(current)||current<0||current>limit)return;
    preview.hidden=false;
    const update=()=>{const text=input.value;let value=output.dataset.empty,tone='neutral';
        if(text!==''){
            if(!/^-?[1-9][0-9]{0,9}$/.test(text)||Math.abs(Number(text))>limit){value=output.dataset.invalid;tone='invalid';}
            else {const next=current+Number(text);if(next<0){value=output.dataset.negative;tone='invalid';}else if(next>limit){value=output.dataset.limit;tone='invalid';}else{value=String(next);tone=Number(text)>0?'positive':'negative';}}
        }
        output.textContent=value;output.dataset.tone=tone;
    };
    input.addEventListener('input',update);update();
});
})();
