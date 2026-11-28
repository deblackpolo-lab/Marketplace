(() => {
    'use strict';
    document.querySelectorAll('.samass-homepage [data-hero-carousel]').forEach((hero) => {
        const slides = Array.from(hero.querySelectorAll('[data-hero-slide]'));
        const dots = Array.from(hero.querySelectorAll('[data-hero-dot]'));
        const action = hero.querySelector('[data-hero-link]');
        let actionDefinitions;
        try { actionDefinitions = JSON.parse(action?.dataset.heroActions || '[]'); }
        catch { return; }
        const controls = hero.querySelector('.hp-hero-controls');
        const rotation = hero.querySelector('[data-hero-rotation]');
        const region = hero.querySelector('.hp-hero-slides');
        if (slides.length !== 3 || dots.length !== slides.length || actionDefinitions.length !== slides.length || !action || !controls || !rotation || !region) return;

        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
        let current = 0;
        let desired = 0;
        let timer = null;
        let transitionTimer = null;
        let frame = null;
        let transitioning = false;
        let userPaused = reduced.matches;
        let focusPaused = false;
        let hovered = hero.matches(':hover');
        let onScreen = hero.getBoundingClientRect().bottom > 0 && hero.getBoundingClientRect().top < window.innerHeight;
        let rotationWasPaused = null;
        const interval = () => {
            const value = Number(hero.dataset.autoplayInterval);
            return Number.isFinite(value) && value >= 1000 && value <= 60000 ? value : 4000;
        };
        const stopTimer = () => { window.clearTimeout(timer); timer = null; };
        const mayRotate = () => !userPaused && !focusPaused && !hovered && onScreen && !document.hidden && !transitioning;
        const update = () => {
            const stopped = userPaused || focusPaused;
            rotation.setAttribute('aria-label', stopped ? rotation.dataset.labelPlay : rotation.dataset.labelPause);
            rotation.querySelector('[data-rotation-label]').textContent = stopped ? rotation.dataset.textPlay : rotation.dataset.textPause;
            region.setAttribute('aria-live', mayRotate() ? 'off' : 'polite');
            region.setAttribute('aria-busy', String(transitioning));
            hero.dataset.autoplayState = mayRotate() ? 'running' : 'paused';
        };
        const accessibility = () => {
            slides.forEach((slide, index) => {
            const selected = index === current;
            const active = selected && !transitioning;
            slide.inert = !active;
            slide.setAttribute('aria-hidden', String(!active));
            if (selected) {
                dots[index].setAttribute('aria-current', 'true');
                dots[index].setAttribute('aria-disabled', 'true');
            } else {
                dots[index].removeAttribute('aria-current');
                dots[index].removeAttribute('aria-disabled');
            }
            });
            action.href = actionDefinitions[current].url;
            action.querySelector('[data-hero-action-label]').textContent = actionDefinitions[current].label;
            action.dataset.heroAction = String(current);
            action.inert = transitioning;
            action.setAttribute('aria-hidden', String(transitioning));
            action.setAttribute('tabindex', transitioning ? '-1' : '0');
        };
        const schedule = () => {
            stopTimer();
            update();
            if (mayRotate()) timer = window.setTimeout(() => select((current + 1) % slides.length), interval());
        };
        const finish = () => {
            window.clearTimeout(transitionTimer);
            window.cancelAnimationFrame(frame);
            slides.forEach((slide, index) => {
                slide.classList.remove('is-entering', 'is-leaving');
                slide.classList.toggle('is-active', index === current);
            });
            transitioning = false;
            accessibility();
            if (desired !== current) select(desired);
            else schedule();
        };
        const select = (index) => {
            desired = (index + slides.length) % slides.length;
            stopTimer();
            if (transitioning) return;
            if (desired === current) { schedule(); return; }
            const outgoing = slides[current];
            const incoming = slides[desired];
            outgoing.classList.add('is-leaving');
            outgoing.classList.remove('is-active');
            incoming.classList.add('is-entering');
            current = desired;
            transitioning = true;
            accessibility();
            update();
            hero.dataset.activeSlide = String(current + 1);
            if (reduced.matches) {
                incoming.classList.add('is-active');
                finish();
                return;
            }
            // Commit the transparent incoming layer before starting its bounded arrival.
            incoming.getBoundingClientRect();
            frame = window.requestAnimationFrame(() => {
                incoming.classList.add('is-active');
                transitionTimer = window.setTimeout(finish, 450);
            });
        };
        hero.querySelectorAll('[data-hero-direction]').forEach((button) => button.addEventListener('click', () => select(desired + Number(button.dataset.heroDirection))));
        dots.forEach((button, index) => button.addEventListener('click', () => select(index)));
        hero.addEventListener('mouseenter', () => { hovered = true; schedule(); });
        hero.addEventListener('mouseleave', () => { hovered = false; schedule(); });
        hero.addEventListener('focusin', (event) => {
            if (event.target.matches(':focus-visible')) focusPaused = true;
            schedule();
        });
        // Keyboard focus stops rotation until explicit Resume; pointer hover pauses temporarily.
        rotation.addEventListener('pointerdown', () => { rotationWasPaused = userPaused || focusPaused; });
        rotation.addEventListener('click', () => {
            const wasPaused = rotationWasPaused === null ? userPaused || focusPaused : rotationWasPaused;
            rotationWasPaused = null;
            userPaused = !wasPaused;
            focusPaused = false;
            schedule();
        });
        document.addEventListener('visibilitychange', schedule);
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(([entry]) => { onScreen = entry.isIntersecting; schedule(); }).observe(hero);
        }
        reduced.addEventListener('change', () => {
            userPaused = true;
            focusPaused = false;
            desired = current;
            if (transitioning) finish();
            schedule();
        });
        accessibility();
        controls.hidden = false;
        hero.dataset.activeSlide = '1';
        hero.classList.add('is-enhanced');
        schedule();
    });
    document.querySelectorAll('.samass-homepage [data-carousel]').forEach((carousel) => {
        const rail = carousel.querySelector('[data-rail]');
        const buttons = carousel.querySelectorAll('[data-direction]');
        const refresh = () => buttons.forEach((button) => {
            button.disabled = Number(button.dataset.direction) < 0 ? rail.scrollLeft <= 2 : rail.scrollLeft + rail.clientWidth >= rail.scrollWidth - 2;
        });
        buttons.forEach((button) => button.addEventListener('click', () => {
            rail.scrollBy({ left: rail.clientWidth * Number(button.dataset.direction), behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' });
        }));
        rail.addEventListener('scroll', refresh, { passive: true });
        window.addEventListener('resize', refresh, { passive: true });
        refresh();
    });
    document.addEventListener('click', (event) => document.querySelectorAll('.samass-homepage .hp-category-directory[open]').forEach((menu) => {
        if (!menu.contains(event.target)) menu.open = false;
    }));
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        document.querySelectorAll('.samass-homepage .hp-category-directory[open]').forEach((menu) => { menu.open = false; menu.querySelector('summary').focus(); });
    });
})();
