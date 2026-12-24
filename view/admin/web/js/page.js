(() => {
    'use strict';
    const form = document.getElementById('page-form');
    if (!form) return;
    const result = form.querySelector('[data-search-result]');
    const value = (name) => form.elements[name]?.value.trim() ?? '';
    const cut = (text, length) => (text.length > length ? `${text.slice(0, length).replace(/\s+\S*$/, '')} …` : text);
    const checked = (name) => form.querySelector(`input[type=checkbox][name="${name}"]`)?.checked ?? true;
    const limits = { meta_title: 60, meta_description: 155 };
    const groups = [...form.querySelectorAll('details.cms-group')];
    const stateOf = (group) => JSON.stringify([...group.querySelectorAll('[name]')].map((input) => (input.type === 'checkbox' ? input.checked : input.multiple ? [...input.selectedOptions].map((option) => option.value) : input.value)).concat(group.id === 'group-content' ? value('sections') : []));
    const initial = new Map(groups.map((group) => [group, stateOf(group)]));
    function update() {
        for (const group of groups) group.querySelector('.cms-group__changed').toggleAttribute('hidden', stateOf(group) === initial.get(group));
        for (const [name, limit] of Object.entries(limits)) {
            const count = form.querySelector(`[data-count="${name}"]`), length = value(name).length;
            if (!count) continue;
            count.textContent = length ? `Now ${length}.` : '';
            count.classList.toggle('is-long', length > limit);
        }
        const path = value('identifier');
        result.querySelector('.cms-result__url').textContent = result.dataset.site + (path === 'home' ? '' : path);
        result.querySelector('.cms-result__title').textContent = cut(value('meta_title') || value('title') || 'Page title', limits.meta_title);
        result.querySelector('.cms-result__text').textContent = checked('is_indexed') ? cut(value('meta_description') || 'Without a description the search engine picks a fragment of the page.', limits.meta_description) : 'This page asks search engines not to list it.';
        result.classList.toggle('is-off', !checked('is_indexed'));
    }
    form.addEventListener('input', update);
    form.addEventListener('reset', () => setTimeout(update));
    update();

    const more = document.querySelector('.cms-save details');
    document.addEventListener('click', (event) => { if (!more?.contains(event.target)) more?.removeAttribute('open'); });
    more?.addEventListener('keydown', (event) => { if (event.key === 'Escape') { more.open = false; more.querySelector('summary').focus(); } });
})();
