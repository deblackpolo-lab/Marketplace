(() => {
    'use strict';
    document.querySelectorAll('[data-sm-sort]').forEach(select => {
        const grid = select.closest('.sm-results').querySelector('[data-sm-grid]');
        if (!grid) return;
        const original = [...grid.querySelectorAll('[data-sm-product]')];
        select.addEventListener('change', () => {
            const cards = [...original];
            if (select.value === 'price-asc') cards.sort((a,b) => Number(a.dataset.price)-Number(b.dataset.price));
            if (select.value === 'price-desc') cards.sort((a,b) => Number(b.dataset.price)-Number(a.dataset.price));
            if (select.value === 'name') cards.sort((a,b) => a.dataset.name.localeCompare(b.dataset.name, document.documentElement.lang));
            cards.forEach(card => grid.append(card));
        });
    });
    const form = document.querySelector('[data-shop-search]'), shopGrid = document.querySelector('[data-shop-grid]');
    if (form && shopGrid) {
        const cards = [...shopGrid.children], input=form.querySelector('input'), sort=document.querySelector('[data-shop-sort]');
        const filter = () => { const query=input.value.trim().toLocaleLowerCase(document.documentElement.lang); let visible=0; cards.forEach(card => {card.hidden=!card.dataset.shopName.toLocaleLowerCase(document.documentElement.lang).includes(query); if(!card.hidden) visible++;}); document.querySelector('[data-shop-empty]').hidden=visible!==0; };
        form.addEventListener('submit', event => {event.preventDefault();filter();});
        input.addEventListener('input',filter);
        sort.addEventListener('change',()=>{const ordered=[...cards];if(sort.value==='name')ordered.sort((a,b)=>a.dataset.shopName.localeCompare(b.dataset.shopName));ordered.forEach(card=>shopGrid.append(card));});
    }
    document.querySelectorAll('[data-gallery-thumbnail]').forEach(button => button.addEventListener('click', () => {
        const gallery=button.closest('.sm-gallery'), image=button.querySelector('img');
        gallery.querySelector('[data-gallery-main]').src=image.src;
        gallery.querySelectorAll('[data-gallery-thumbnail]').forEach(other => other.setAttribute('aria-pressed',String(other===button)));
    }));
    document.querySelectorAll('.sm-auth-form input[type="password"]').forEach(input => {
        const section=input.closest('.sm-auth-form'), wrapper=document.createElement('div'), button=document.createElement('button');
        wrapper.className='sm-password-field';
        input.before(wrapper); wrapper.append(input);
        button.type='button'; button.setAttribute('aria-label',section.dataset.showPassword); button.setAttribute('aria-pressed','false');
        const svg=document.createElementNS('http://www.w3.org/2000/svg','svg'), use=document.createElementNS('http://www.w3.org/2000/svg','use');
        svg.classList.add('hp-icon'); svg.setAttribute('viewBox','0 0 24 24'); svg.setAttribute('aria-hidden','true'); use.setAttribute('href','#hp-icon-eye'); svg.append(use); button.append(svg); wrapper.append(button);
        button.addEventListener('click',()=>{const show=input.type==='password';input.type=show?'text':'password';button.setAttribute('aria-pressed',String(show));button.setAttribute('aria-label',show?section.dataset.hidePassword:section.dataset.showPassword);});
    });
})();
