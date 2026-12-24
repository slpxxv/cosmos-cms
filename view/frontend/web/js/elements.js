(() => {
    'use strict';
    const open = (tab) => {
        for (const item of tab.closest('[role=tablist]').querySelectorAll('[role=tab]')) {
            item.setAttribute('aria-selected', String(item === tab));
            item.tabIndex = item === tab ? 0 : -1;
            document.getElementById(item.getAttribute('aria-controls')).hidden = item !== tab;
        }
    };
    document.addEventListener('click', (event) => {
        const tab = event.target.closest('.cms-tabs [role=tab]'), arrow = event.target.closest('[data-cms-slide]');
        if (tab) open(tab);
        if (arrow) {
            const slides = arrow.closest('.cms-slider').querySelector('.cms-slides'), by = Number(arrow.dataset.cmsSlide);
            const last = slides.scrollWidth - slides.clientWidth, next = Math.round(slides.scrollLeft / slides.clientWidth + by) * slides.clientWidth;
            slides.scrollTo({ left: next < 0 ? last : next > last + 1 ? 0 : next, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        }
    });
    document.addEventListener('keydown', (event) => {
        const tab = event.target.closest?.('.cms-tabs [role=tab]'), by = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
        if (!tab || !by) return;
        const tabs = [...tab.parentElement.querySelectorAll('[role=tab]')], next = tabs[(tabs.indexOf(tab) + by + tabs.length) % tabs.length];
        event.preventDefault();
        open(next);
        next.focus();
    });
})();
