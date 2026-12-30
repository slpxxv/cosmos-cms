(() => {
    'use strict';
    const cfg = JSON.parse(document.getElementById('pb-data').textContent);
    const byId = (id) => document.getElementById(id);
    // the texts of this file in the language of the administrator; the English text is the key
    const t = (text, values = {}) => (cfg.texts[text] ?? text).replace(/:([a-z]+)/g, (found, name) => values[name] ?? found);
    const root = byId('pb'), form = root.closest('form'), output = byId('cms-sections'), stage = byId('pb-stage'), tree = byId('pb-tree'), settings = byId('pb-settings'), statusLine = byId('pb-status');
    const types = Object.fromEntries(cfg.types.map((type) => [type.code, type]));
    const el = (tag, props = {}, ...children) => {
        const node = Object.assign(document.createElement(tag), props);
        node.append(...children);
        return node;
    };

    const ICONS = {
        find: '<circle cx="10.5" cy="10.5" r="6"/><path d="m15 15 5 5"/>', desktop: '<rect x="5" y="5" width="14" height="10" rx="1"/><path d="M3 18.5h18"/>', phone: '<rect x="7.5" y="3" width="9" height="18" rx="1.5"/><path d="M11 6h2"/>',
        undo: '<path d="M9 6 4.5 10.5 9 15M5 10.5h9a5 5 0 0 1 0 10h-3"/>', redo: '<path d="m15 6 4.5 4.5L15 15M19 10.5h-9a5 5 0 0 0 0 10h3"/>', shrink: '<path d="M20 4l-6 6M14 5v5h5M4 20l6-6M5 14h5v5"/>',
        grip: '<path d="M9 6h.01M15 6h.01M9 12h.01M15 12h.01M9 18h.01M15 18h.01" stroke-width="3"/>', gear: '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>', parent: '<path d="M12 19V6M6 11l6-6 6 6M5 21h14"/>',
        up: '<path d="M12 19V5M6 11l6-6 6 6"/>', down: '<path d="M12 5v14M6 13l6 6 6-6"/>', copy: '<rect x="8" y="8" width="12" height="12" rx="1"/><path d="M16 8V4H4v12h4"/>', hide: '<path d="M4 4l16 16M9.5 5.6A10 10 0 0 1 21 12a13 13 0 0 1-2 2.800M6.500 7A13 13 0 0 0 3 12c2 4 5.500 6 9 6a9 9 0 0 0 4-1"/>',
        delete: '<path d="M5 7h14M10 7V4h4v3M7 7l1 13h8l1-13"/>', more: '<path d="M12 5v14M5 12h14"/>', close: '<path d="m6 6 12 12M18 6 6 18"/>',
    };
    const svg = (name, doc = document) => {
        const icon = doc.createElementNS('http://www.w3.org/2000/svg', 'svg');
        icon.setAttribute('viewBox', '0 0 24 24');
        icon.setAttribute('aria-hidden', 'true');
        icon.innerHTML = ICONS[name] ?? name;
        return icon;
    };
    root.querySelectorAll('[data-icon]').forEach((item) => item.replaceWith(svg(item.dataset.icon)));

    // ---- state: a tree of nodes; an element with places keeps others in children, each with the number of its place
    let counter = 0, selected = null, errors = {}, drag = null, editing = null;
    const adopt = (node) => ({ ...node, uid: `n${++counter}`, data: { ...node.data }, children: (node.children ?? []).map(adopt) });
    const walk = (node) => [node, ...node.children.flatMap(walk)];
    const original = cfg.nodes.map(adopt), clean0 = JSON.stringify(original);
    let nodes = original, past = [], future = [], lastKey = null;
    if (cfg.sent) {
        // a refused save: the elements keep the numbers that the errors refer to
        nodes = cfg.sent;
        errors = cfg.errors;
        counter = Math.max(counter, ...nodes.flatMap(walk).map((node) => Number(String(node.uid).slice(1)) || 0));
    }
    const dirty = () => Boolean(cfg.sent) || JSON.stringify(nodes) !== clean0;
    const all = () => nodes.flatMap(walk);
    const get = (uid) => all().find((node) => node.uid === uid) ?? null;
    const parentOf = (uid) => all().find((node) => node.children.some((child) => child.uid === uid)) ?? null;
    const parentsOf = (uid) => { const list = []; for (let node = parentOf(uid); node; node = parentOf(node.uid)) list.unshift(node); return list; };
    function slotsOf(node) {
        const slots = types[node.type]?.slots;
        if (!slots) return [];
        const parts = slots.field ? (node.data[slots.field] || '').split(slots.separator).map((part) => part.trim()).filter(Boolean) : [];
        return parts.length ? parts.map((part, i) => (slots.separator === '\n' ? part : `${slots.label} ${i + 1}`)) : [slots.label];
    }
    const columnOf = (parent, child) => Math.max(0, Math.min(child.column, slotsOf(parent).length - 1));
    const inColumn = (parent, column) => parent.children.filter((child) => columnOf(parent, child) === column);
    const listOf = (node) => { const parent = parentOf(node.uid); return parent ? inColumn(parent, columnOf(parent, node)) : nodes; };
    // item is {code} for a new element or {uid} for one that moves with everything inside it
    function fits(item, parentUid) {
        const codes = item.uid ? walk(get(item.uid)).map((node) => node.type) : [item.code], [code] = codes;
        if (!parentUid) return true;
        const parent = get(parentUid), chain = [...parentsOf(parentUid), parent], slots = types[parent.type]?.slots;
        return Boolean(slots && types[code]) && !types[code].top && (!slots.accepts || slots.accepts.includes(code)) && !chain.some((node) => node.uid === item.uid || codes.includes(node.type));
    }

    function change(key, mutate) {
        if (key === null || key !== lastKey) {
            past.push(JSON.stringify(nodes));
            if (past.length > 100) past.shift();
        }
        lastKey = key;
        future = [];
        mutate();
        if (selected && !get(selected)) selected = null;
        draw();
        schedule();
    }

    function travel(from, to) {
        if (!from.length) return;
        editing?.stop();
        to.push(JSON.stringify(nodes));
        nodes = JSON.parse(from.pop());
        lastKey = null;
        if (!get(selected)) selected = null;
        draw();
        drawSettings();
        schedule(0);
    }

    const slug = (text) => text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/\u0142/g, 'l').replace(/[^a-z0-9]+/g, '-').replace(/^[^a-z]+|-+$/g, '').slice(0, 56);
    function freeAnchor(base, except) {
        const used = new Set(all().filter((node) => node !== except).map((node) => node.anchor));
        let anchor = base || 'element', n = 2;
        while (used.has(anchor)) anchor = `${base || 'element'}-${n++}`;
        return anchor;
    }

    function create(code) {
        const type = types[code], data = {};
        for (const field of type.fields) data[field.name] = type.defaults[field.name] ?? (field.type === 'select' && field.required ? field.options[0]?.[0] : null) ?? (field.type === 'toggle' ? '0' : '');
        return { uid: `n${++counter}`, type: code, name: type.label, anchor: slug(type.label) || 'element', auto: true, active: true, column: 0, data, children: (type.slots?.starts ?? []).map(create) };
    }
    const settleAnchors = (node) => { for (const item of walk(node)) item.anchor = freeAnchor(item.anchor, item); };

    // place = {parent: uid|null, column, before: uid|null}
    function put(node, place) {
        const parent = place.parent && get(place.parent), list = parent ? parent.children : nodes;
        node.column = parent ? place.column : 0;
        const at = place.before ? list.findIndex((item) => item.uid === place.before) : -1;
        list.splice(at < 0 ? list.length : at, 0, node);
    }
    function take(uid) {
        const list = parentOf(uid)?.children ?? nodes;
        return list.splice(list.findIndex((node) => node.uid === uid), 1)[0];
    }

    let liveTimer;
    function say(text) {
        clearTimeout(liveTimer);
        byId('pb-live').textContent = '';
        liveTimer = setTimeout(() => { byId('pb-live').textContent = text; }, 300);
    }
    function describe(node) {
        const parent = parentOf(node.uid), list = listOf(node);
        return `${t(':name: position :position of :total', { name: node.name, position: list.indexOf(node) + 1, total: list.length })}${parent ? `, ${parent.name}` : ''}`;
    }

    const after = (node) => { const parent = parentOf(node.uid), list = listOf(node); return { parent: parent?.uid ?? null, column: parent ? columnOf(parent, node) : 0, before: list[list.indexOf(node) + 1]?.uid ?? null }; };
    function add(code, place) {
        const node = create(code);
        if (!place) {
            let current = selected && get(selected);
            if (current && fits({ code }, current.uid)) {
                const empty = slotsOf(current).findIndex((_, i) => !inColumn(current, i).length);
                place = { parent: current.uid, column: Math.max(0, empty), before: null };
            }
            while (current && !place) {
                const next = after(current);
                if (fits({ code }, next.parent)) place = next;
                current = parentOf(current.uid);
            }
            place ??= { parent: null, column: 0, before: null };
        }
        change(null, () => { put(node, place); settleAnchors(node); selected = node.uid; });
        drawSettings();
        reveal = true;
        say(t('Added: :what', { what: describe(node) }));
    }

    function relocate(uid, place) {
        if (place.before === uid) return;
        const before = JSON.stringify(nodes);
        const node = get(uid);
        change(null, () => { take(uid); put(node, place); selected = uid; });
        if (JSON.stringify(nodes) === before) { past.pop(); draw(); return; }
        drawSettings();
        reveal = true;
        say(t('Moved: :what', { what: describe(node) }));
    }

    // one step up or down; at the end of its place the element goes on to the next one, then out of the parent
    function stepPlace(node, by) {
        const parent = parentOf(node.uid), list = listOf(node), to = list.indexOf(node) + by;
        if (to >= 0 && to < list.length) return { parent: parent?.uid ?? null, column: parent ? columnOf(parent, node) : 0, before: by < 0 ? list[to].uid : list[to + 1]?.uid ?? null };
        if (!parent) return null;
        const column = columnOf(parent, node) + by;
        if (column >= 0 && column < slotsOf(parent).length) return { parent: parent.uid, column, before: by > 0 ? inColumn(parent, column)[0]?.uid ?? null : null };
        const place = after(parent);
        if (by < 0) place.before = parent.uid;
        return fits({ uid: node.uid }, place.parent) ? place : null;
    }
    const canStep = (node, by) => stepPlace(node, by) !== null;
    function step(uid, by) {
        const place = stepPlace(get(uid), by);
        if (place) relocate(uid, place);
    }

    function act(name, uid) {
        const node = get(uid);
        if (!node) return;
        if (name === 'settings') { panel = true; drawSettings(); settings.querySelector('input, select, textarea, [contenteditable]')?.focus(); }
        if (name === 'parent') select(parentOf(uid)?.uid ?? uid);
        if (name === 'more') add(types[node.type].slots.accepts[0], { parent: uid, column: 0, before: null });
        if (name === 'up') step(uid, -1);
        if (name === 'down') step(uid, 1);
        if (name === 'hide') { change(null, () => { node.active = !node.active; }); drawSettings(); say(t(node.active ? ':name is visible' : ':name is hidden', { name: node.name })); }
        if (name === 'delete') { change(null, () => { take(uid); selected = null; }); drawSettings(); say(t('Deleted: :name. Undo brings it back.', { name: node.name })); }
        if (name === 'copy') {
            const copy = (item) => ({ ...structuredClone(item), uid: `n${++counter}`, children: item.children.map(copy) });
            const twin = copy(node);
            change(null, () => {
                const list = parentOf(uid)?.children ?? nodes;
                list.splice(list.indexOf(node) + 1, 0, twin);
                settleAnchors(twin);
                selected = twin.uid;
            });
            drawSettings();
            reveal = true;
            say(t('Added: :what', { what: describe(twin) }));
        }
    }

    function select(uid, scroll = false) {
        if (selected !== uid) {
            editing?.stop();
            selected = uid; lastKey = null; draw(); drawSettings(); }
        if (scroll) showOnStage();
    }

    // ---- left: elements and structure
    const groups = {};
    for (const type of cfg.types) if (type.listed) (groups[type.group] ??= []).push(type);
    for (const [name, list] of Object.entries(groups)) {
        byId('pb-types').append(el('details', { className: 'pb__group', open: true }, el('summary', { textContent: name }), el('div', { className: 'pb__types' }, ...list.map((type) => {
            const button = el('button', { type: 'button', className: 'pb__type', draggable: true, title: t('Drag onto the page, or click to add') }, svg(type.icon), type.label);
            button.addEventListener('click', () => add(type.code));
            dragSource(button, () => ({ code: type.code }));
            return button;
        }))));
    }
    byId('pb-find').addEventListener('input', (event) => {
        const words = event.target.value.trim().toLowerCase();
        let found = 0;
        for (const group of byId('pb-types').children) {
            let shownHere = 0;
            for (const button of group.querySelectorAll('.pb__type')) { button.hidden = !button.textContent.toLowerCase().includes(words); button.style.display = button.hidden ? 'none' : ''; shownHere += button.hidden ? 0 : 1; }
            group.hidden = !shownHere;
            if (words) group.open = true;
            found += shownHere;
        }
        byId('pb-none').hidden = found > 0;
    });

    function dragSource(element, start) {
        element.addEventListener('dragstart', (event) => {
            drag = start();
            event.dataTransfer.effectAllowed = 'copyMove';
            event.dataTransfer.setData('text/plain', '');
            event.stopPropagation();
        });
        element.addEventListener('dragend', endDrag);
    }
    function endDrag() {
        drag = null;
        clearMarks();
    }
    function drop(place) {
        const current = drag;
        endDrag();
        if (!current || !place) return;
        current.uid ? relocate(current.uid, place) : add(current.code, place);
    }
    function clearMarks() {
        tree.querySelectorAll('.drop-before, .drop-after, .drop-in').forEach((item) => item.classList.remove('drop-before', 'drop-after', 'drop-in'));
        frame?.contentDocument?.getElementById('pb-drop')?.remove();
    }

    const failed = (node) => Object.keys(errors).some((key) => key.startsWith(`${node.uid}.`));
    function treeItem(node, parent) {
        const button = el('button', { type: 'button', textContent: node.name || types[node.type]?.label || node.type, draggable: true, title: types[node.type]?.label ?? t('The module of this element is disabled') });
        button.dataset.uid = node.uid;
        if (node.uid === selected) button.setAttribute('aria-current', 'true');
        button.addEventListener('click', () => select(node.uid, true));
        button.addEventListener('keydown', (event) => {
            if (!event.altKey || !['ArrowUp', 'ArrowDown'].includes(event.key)) return;
            event.preventDefault();
            step(node.uid, event.key === 'ArrowUp' ? -1 : 1);
            tree.querySelector(`[data-uid="${node.uid}"]`)?.focus();
        });
        dragSource(button, () => ({ uid: node.uid }));
        const row = el('div', { className: ['pb__node', node.uid === selected && 'is-selected', !node.active && 'is-hidden', failed(node) && 'has-error'].filter(Boolean).join(' ') }, button);
        const where = (event) => {
            if (!drag || !fits(drag, parent?.uid ?? null)) return null;
            const box = row.getBoundingClientRect(), after = event.clientY > box.top + box.height / 2;
            const list = listOf(node);
            return { after, place: { parent: parent?.uid ?? null, column: parent ? columnOf(parent, node) : 0, before: after ? list[list.indexOf(node) + 1]?.uid ?? null : node.uid } };
        };
        row.addEventListener('dragover', (event) => {
            const target = where(event);
            clearMarks();
            if (!target) return;
            event.preventDefault();
            row.classList.add(target.after ? 'drop-after' : 'drop-before');
        });
        row.addEventListener('drop', (event) => { event.preventDefault(); drop(where(event)?.place); });
        const item = el('li', {}, row);
        const slots = slotsOf(node);
        if (slots.length) {
            item.append(el('ol', {}, ...slots.map((name, column) => {
                const label = el('div', { className: 'pb__column', textContent: name || (inColumn(node, column).length ? '' : t('Empty')) });
                label.addEventListener('dragover', (event) => {
                    clearMarks();
                    if (!drag || !fits(drag, node.uid)) return;
                    event.preventDefault();
                    label.classList.add('drop-in');
                });
                label.addEventListener('drop', (event) => { event.preventDefault(); drop({ parent: node.uid, column, before: inColumn(node, column)[0]?.uid ?? null }); });
                return el('li', {}, ...(label.textContent ? [label] : []), el('ol', {}, ...inColumn(node, column).map((child) => treeItem(child, node))));
            })));
        }
        return item;
    }

    function draw() {
        const focused = document.activeElement?.dataset?.uid;
        tree.replaceChildren(...nodes.map((node) => treeItem(node, null)));
        if (focused) tree.querySelector(`[data-uid="${focused}"]`)?.focus({ preventScroll: true });
        byId('pb-undo').disabled = !past.length;
        byId('pb-redo').disabled = !future.length;
        byId('pb-keep').disabled = !nodes.length;
        const next = dirty() ? JSON.stringify({ revision: cfg.revision, nodes }) : '';
        if (output.value !== next) {
            output.value = next;
            output.dispatchEvent(new Event('input', { bubbles: true }));
        }
        if (!statusLine.classList.contains('is-error')) status(dirty() ? t('Changed. Close Page Builder and save the page to publish.') : '');
        mark();
    }
    function status(text, error = false) {
        statusLine.textContent = text;
        statusLine.classList.toggle('is-error', error);
    }

    // ---- right: settings of the selected element
    let media = null, panel = false;
    function drawSettings() {
        const node = selected && get(selected);
        settings.hidden = !node || !panel;
        if (!node) { panel = false; return; }
        const type = types[node.type];
        const button = (name, label, disabled = false) => {
            const item = el('button', { type: 'button', className: 'btn btn--small', textContent: label, disabled });
            item.addEventListener('click', () => { act(name, node.uid); settings.querySelector(`[data-act="${name}"]`)?.focus(); });
            item.dataset.act = name;
            return item;
        };
        const nameField = control({ name: '#name', label: t('Name'), type: 'text', required: true, comment: t('Shown in the structure. A theme may use it in the menu.') }, node.name, (value) => {
            node.name = value;
            if (node.auto && slug(value)) {
                node.anchor = freeAnchor(slug(value), node);
                const input = settings.querySelector('[data-field="#anchor"]');
                if (input) input.value = node.anchor;
            }
        }, node);
        const anchorField = control({ name: '#anchor', label: t('Anchor'), type: 'text', required: true, comment: t('The part of the address after "#". Unique on the page.') }, node.anchor, (value) => { node.anchor = value; node.auto = false; }, node);
        const fields = (type?.fields ?? []).map((field) => control(field, node.data[field.name] ?? '', (value) => { node.data[field.name] = value; }, node));
        const advanced = el('details', { className: 'pb__more', open: Boolean(type?.standalone) }, el('summary', { textContent: t('Name and anchor') }), nameField, anchorField);
        const parents = parentsOf(node.uid), shut = el('button', { type: 'button', className: 'pb__icon' }, svg('close'));
        shut.setAttribute('aria-label', t('Close settings'));
        shut.addEventListener('click', () => { panel = false; drawSettings(); });
        settings.replaceChildren(
            el('div', { className: 'pb__head' }, el('h2', { textContent: type?.label ?? node.type }), shut),
            ...(parents.length ? [el('p', { className: 'pb__path' }, ...parents.flatMap((parent) => {
                const link = el('button', { type: 'button', textContent: parent.name });
                link.addEventListener('click', () => select(parent.uid, true));
                return [link, ' › '];
            }), node.name)] : []),
            el('div', { className: 'pb__actions' }, button('up', `↑ ${t('Up')}`, !canStep(node, -1)), button('down', `↓ ${t('Down')}`, !canStep(node, 1)), button('copy', t('Duplicate')), button('hide', node.active ? t('Hide') : t('Show')), button('delete', t('Delete'))),
            ...(type ? [] : [el('p', { textContent: t('The module of this element is disabled. The page cannot be saved until it is enabled or the element is deleted.') })]),
            ...(type?.standalone ? [advanced, ...fields] : [...fields, advanced]),
        );
    }

    function control(field, value, write, node) {
        const id = `pb-f-${field.name.replace('#', '')}`, box = el('div', { className: 'pb__field' });
        const update = (next) => change(`${node.uid}:${field.name}`, () => write(next));
        const label = el('label', { htmlFor: id, textContent: field.label + (field.required ? ' *' : '') });
        let input;
        if (field.type === 'select' || field.type === 'toggle') {
            const options = field.type === 'toggle' ? [['0', t('No')], ['1', t('Yes')]] : field.options;
            input = el('select', { className: 'select' }, ...(field.type === 'select' && !options.some(([key]) => key === value) ? [el('option', { value: '', textContent: '—' })] : []), ...options.map(([key, text]) => el('option', { value: key, textContent: text })));
            input.value = value || (field.type === 'toggle' ? '0' : '');
            input.addEventListener('change', () => { update(input.value); });
            box.append(label, input);
        } else if (field.type === 'color') {
            input = el('input', { type: 'color', value: value || '#ffffff' });
            const clear = el('button', { type: 'button', className: 'btn', textContent: value ? t('Clear') : t('Not set'), disabled: !value });
            input.addEventListener('input', () => { update(input.value); clear.disabled = false; clear.textContent = t('Clear'); });
            clear.addEventListener('click', () => { update(''); clear.disabled = true; clear.textContent = t('Not set'); });
            box.append(label, el('div', { className: 'pb__color' }, input, clear));
        } else if (field.type === 'image') {
            box.append(el('span', { className: 'pb__label', textContent: field.label }), images(value, update));
        } else if (field.type === 'richtext') {
            box.append(el('span', { className: 'pb__label', id: `${id}-label`, textContent: field.label }), ...rich(value, update, `${id}-label`));
        } else {
            const long = ['textarea', 'code'].includes(field.type);
            input = el(long ? 'textarea' : 'input', { className: `input${field.type === 'code' ? ' is-code' : ''}`, value });
            if (!long) input.type = ['number', 'email'].includes(field.type) ? field.type : 'text';
            if (field.type === 'code') input.spellcheck = false;
            input.addEventListener('input', () => update(input.value));
            box.append(label, input);
        }
        if (input) { input.id = id; input.dataset.field = field.name; }
        if (field.comment) box.append(el('small', { textContent: field.comment }));
        const problem = errors[`${node.uid}.${field.name}`];
        if (problem) {
            box.append(el('small', { className: 'pb__error', id: `${id}-error`, textContent: problem.join(' ') }));
            input?.setAttribute('aria-invalid', 'true');
            input?.setAttribute('aria-describedby', `${id}-error`);
        }
        return box;
    }

    function rich(value, update, labelledBy) {
        const area = el('div', { className: 'pb__rich', contentEditable: 'true', innerHTML: clean(value) });
        area.setAttribute('role', 'textbox');
        area.setAttribute('aria-multiline', 'true');
        area.setAttribute('aria-labelledby', labelledBy);
        const source = el('textarea', { className: 'input is-code', hidden: true, value, spellcheck: false });
        source.setAttribute('aria-label', 'HTML');
        const run = (command, argument) => { area.focus(); document.execCommand(command, false, argument); update(area.innerHTML); };
        const tool = (text, title, action) => {
            const item = el('button', { type: 'button', className: 'btn btn--small', textContent: text, title });
            item.setAttribute('aria-label', title);
            item.addEventListener('mousedown', (event) => event.preventDefault());
            item.addEventListener('click', action);
            return item;
        };
        const address = el('input', { className: 'input input--small', placeholder: t('https://… then Enter'), hidden: true });
        address.setAttribute('aria-label', t('Link address'));
        let range = null;
        address.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter' && event.key !== 'Escape') return;
            event.preventDefault();
            address.hidden = true;
            area.focus();
            const selection = getSelection();
            if (range) { selection.removeAllRanges(); selection.addRange(range); }
            if (event.key === 'Enter' && /^(https?:\/\/|mailto:|tel:|\/|#)/i.test(address.value)) run('createLink', address.value);
        });
        const html = tool('HTML', t('Edit HTML'), () => {
            source.hidden = !source.hidden;
            area.hidden = !source.hidden;
            if (source.hidden) area.innerHTML = clean(source.value); else source.value = area.innerHTML;
            html.setAttribute('aria-pressed', String(!source.hidden));
        });
        area.addEventListener('input', () => update(area.innerHTML));
        area.addEventListener('focus', () => document.execCommand('defaultParagraphSeparator', false, 'p'));
        area.addEventListener('paste', (event) => { event.preventDefault(); document.execCommand('insertText', false, event.clipboardData.getData('text/plain')); });
        source.addEventListener('input', () => update(source.value));
        return [el('div', { className: 'pb__tools' },
            tool('B', t('Bold'), () => run('bold')), tool('I', t('Italic'), () => run('italic')), tool('H3', t('Heading'), () => run('formatBlock', 'h3')), tool('¶', t('Paragraph'), () => run('formatBlock', 'p')),
            tool('•', t('List'), () => run('insertUnorderedList')), tool('1.', t('Numbered list'), () => run('insertOrderedList')),
            tool(t('Link'), t('Link'), () => { range = getSelection().rangeCount ? getSelection().getRangeAt(0).cloneRange() : null; address.hidden = false; address.value = ''; address.focus(); }),
            tool('✕', t('Clear formatting'), () => { run('removeFormat'); run('unlink'); }), html, address), area, source];
    }
    // the editor itself must not run what the HTML contains
    function clean(html) {
        const doc = new DOMParser().parseFromString(html, 'text/html');
        doc.querySelectorAll('script, iframe, object, embed, link, meta, base, form').forEach((item) => item.remove());
        doc.querySelectorAll('*').forEach((item) => [...item.attributes].forEach((attribute) => {
            if (/^on/i.test(attribute.name) || /^\s*javascript:/i.test(attribute.value)) item.removeAttribute(attribute.name);
        }));
        return doc.body.innerHTML;
    }

    function images(value, update) {
        const grid = el('div', { className: 'pb__images' }), note = el('small', { textContent: t('Loading…') });
        const list = () => {
            note.textContent = media.length ? '' : t('The media library has no images yet.');
            grid.replaceChildren(...media.map((image) => {
                const item = el('button', { type: 'button', title: image.name }, el('img', { src: image.url, alt: image.name, loading: 'lazy' }));
                item.setAttribute('aria-pressed', String(image.id === value));
                item.addEventListener('click', () => { value = image.id === value ? '' : image.id; update(value); list(); });
                return item;
            }));
        };
        const load = async () => { media = await (await fetch(cfg.urls.media, { headers: { Accept: 'application/json' } })).json(); list(); };
        const file = el('input', { type: 'file', accept: 'image/jpeg,image/png,image/webp,image/gif' });
        file.setAttribute('aria-label', t('Upload an image'));
        file.addEventListener('change', async () => {
            const body = new FormData(), known = new Set((media ?? []).map((image) => image.id));
            body.append('files[]', file.files[0]);
            note.textContent = t('Uploading…');
            try {
                await fetch(cfg.urls.upload, { method: 'POST', body, headers: { 'X-CSRF-TOKEN': cfg.token } });
                await load();
                const fresh = media.find((image) => !known.has(image.id));
                if (fresh) { value = fresh.id; update(value); list(); } else note.textContent = t('The file was not accepted. Use JPEG, PNG, WebP or GIF within the size limit.');
            } catch { note.textContent = t('Uploading failed.'); }
            file.value = '';
        });
        media ? list() : load().catch(() => { note.textContent = t('The images could not be loaded.'); });
        return el('div', {}, grid, file, note);
    }

    // ---- middle: the real page, drawn by the server from the unsaved state
    const WIDTH = { desktop: 1280, phone: 390 };
    let device = 'desktop', frame = null, scale = 1, timer, sequence = 0, shown = null, reveal = false;
    const payload = () => JSON.stringify({ page: cfg.page, title: form.elements.title?.value, heading: form.elements.heading?.value, layout: form.elements.layout?.value, nodes });
    const headers = { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': cfg.token };
    const uidOf = (element) => all().find((node) => node.anchor === element?.dataset.cmsId)?.uid ?? null;
    const onStage = (uid) => { const node = get(uid); return node && frame?.contentDocument?.querySelector(`[data-cms-id="${CSS.escape(node.anchor)}"]`); };
    const topLevel = (doc) => [...doc.querySelectorAll('[data-cms-id]')].filter((item) => !item.parentElement.closest('[data-cms-id]'));

    function schedule(delay = 350) {
        clearTimeout(timer);
        if (editing) return;
        timer = setTimeout(refresh, delay);
    }
    async function refresh() {
        const mine = ++sequence;
        try {
            const response = await fetch(cfg.urls.preview, { method: 'POST', headers, body: payload() });
            if (mine !== sequence || editing) return;
            if (!response.ok) throw new Error(response.status);
            show(await response.text());
        } catch (error) {
            if (mine === sequence) status(['401', '419'].includes(error.message) ? t('You were signed out. Sign in in another tab, then try again.') : t('The preview could not be drawn.'), true);
        }
    }
    // everything except the contents of the top-level elements; while it stays the same, the page is patched, not reloaded
    function shell(doc) {
        const copy = doc.cloneNode(true);
        topLevel(copy).forEach((item) => { item.innerHTML = ''; });
        copy.querySelectorAll('script[type="application/ld+json"], meta').forEach((item) => item.remove());
        return copy.documentElement.outerHTML;
    }
    function show(html) {
        const doc = new DOMParser().parseFromString(html, 'text/html'), next = { shell: shell(doc), parts: topLevel(doc).map((item) => item.innerHTML) };
        const live = frame && !frame.dataset.loading && shown?.shell === next.shell ? topLevel(frame.contentDocument) : [];
        if (live.length === next.parts.length && live.length) {
            next.parts.forEach((part, i) => { if (part !== shown.parts[i]) live[i].innerHTML = part; });
            shown = next;
            mark();
            settle();
            return;
        }
        shown = next;
        const old = frame, fresh = el('iframe', { title: t('Page preview'), className: 'is-loading', srcdoc: html });
        fresh.dataset.loading = '1';
        frame = fresh;
        fresh.addEventListener('load', () => {
            if (frame !== fresh) { fresh.remove(); return; }
            delete fresh.dataset.loading;
            const win = fresh.contentWindow, top = old?.contentWindow?.scrollY ?? 0;
            wire(fresh.contentDocument);
            win.document.documentElement.style.scrollBehavior = 'auto';
            win.scrollTo(0, top);
            mark();
            settle();
            setTimeout(() => {
                fresh.classList.remove('is-loading');
                stage.querySelectorAll('iframe').forEach((item) => { if (item !== fresh && item !== frame) item.remove(); });
            }, old ? 400 : 0);
        });
        stage.append(fresh);
        fit();
    }
    function settle() {
        if (reveal) { reveal = false; showOnStage(); }
    }
    function showOnStage() {
        const target = onStage(selected);
        if (!target) return;
        const win = frame.contentWindow, box = target.getBoundingClientRect();
        if (box.top < 0 || box.top > win.innerHeight * .6) win.scrollTo({ top: win.scrollY + box.top - (box.height > win.innerHeight ? 0 : 80), behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    }
    function fit() {
        if (!stage.clientWidth) return;
        const width = device === 'desktop' ? Math.max(WIDTH.desktop, stage.clientWidth) : WIDTH[device];
        scale = Math.min(1, stage.clientWidth / width);
        stage.querySelectorAll('iframe').forEach((item) => Object.assign(item.style, { width: `${width}px`, height: `${stage.clientHeight / scale}px`, transform: `scale(${scale})`, marginLeft: `${-width * scale / 2}px` }));
        mark();
    }

    const STAGE_CSS = `body{min-height:100vh}[data-cms-id]{cursor:pointer}
        [data-cms-id]:hover:not(:has([data-cms-id]:hover)){outline:2px dashed #0f9d8f;outline-offset:-2px}
        [data-cms-id].pb-on{outline:3px solid #0f9d8f!important;outline-offset:-3px}
        [data-cms-edit]{cursor:text}[contenteditable]{outline:2px solid #0f9d8f!important;outline-offset:2px}
        [data-cms-column]{min-height:4rem}[data-cms-flow=x]{min-height:0}[data-cms-column]:empty{min-height:4rem;outline:2px dashed #8a8d95;outline-offset:-2px}
        [data-cms-column]:empty::after{content:${JSON.stringify(t('Drag elements here'))};display:grid;place-items:center;min-height:4rem;font:14px system-ui;opacity:.7}
        #pb-tag,#pb-drop{all:initial;position:fixed;z-index:2147483000;box-sizing:border-box}
        #pb-tag{display:flex;gap:1px;padding:3px;background:#1a1b1f;border-radius:17px;transform-origin:0 0}
        #pb-tag :is(button,span){all:unset;box-sizing:border-box;display:flex;align-items:center;gap:4px;height:28px;padding:0 7px;border-radius:14px;color:#fff;font:600 12px system-ui;cursor:pointer;white-space:nowrap}
        #pb-tag svg{all:unset;display:block;width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
        #pb-tag [draggable]{padding-right:10px;cursor:grab;-webkit-user-drag:element}#pb-tag button:is(:hover,:focus-visible){background:#0f7d72}#pb-tag button[disabled]{opacity:.35;cursor:default}
        #pb-drop{background:#0f9d8f;border-radius:3px;pointer-events:none;box-shadow:0 0 0 2px #fff}`;

    function wire(doc) {
        doc.head.append(Object.assign(doc.createElement('style'), { textContent: STAGE_CSS }));
        doc.addEventListener('click', (event) => {
            if (playing) { playing = false; return; }
            // the parts of the page that only change what is shown keep working
            const control = event.target.closest('.cms-tabs [role=tab], [data-cms-slide]');
            event.preventDefault();
            if (!control) event.stopPropagation();
            const button = event.target.closest('#pb-tag [data-act]');
            if (button) { act(button.dataset.act, selected); return; }
            if (event.target.closest('#pb-tag') || editing?.area.contains(event.target)) return;
            const uid = uidOf(event.target.closest('[data-cms-id]'));
            if (uid) select(uid);
            const area = event.target.closest('[data-cms-edit]');
            if (uid && area) edit(doc, area, uid, event);
        }, true);
        doc.addEventListener('dblclick', (event) => { if (event.target.closest('[data-cms-id]') && !editing && !event.target.closest('#pb-tag')) act('settings', selected); });
        doc.addEventListener('submit', (event) => event.preventDefault(), true);
        doc.addEventListener('keydown', shortcuts);
        doc.addEventListener('scroll', mark, { passive: true });
        doc.addEventListener('dragover', (event) => {
            const tab = event.target.closest?.('.cms-tabs [role=tab][aria-selected=false]');
            if (drag && tab) { playing = true; tab.click(); }
            const target = spot(doc, event);
            if (!target) { clearMarks(); return; }
            event.preventDefault();
            let line = doc.getElementById('pb-drop');
            if (!line) { line = doc.createElement('div'); line.id = 'pb-drop'; doc.body.append(line); }
            Object.assign(line.style, { left: `${target.left}px`, width: `${target.width}px`, height: `${target.height}px`, top: `${Math.min(doc.defaultView.innerHeight - 8, Math.max(2, target.top))}px` });
        });
        doc.addEventListener('dragleave', (event) => { if (!event.relatedTarget) clearMarks(); });
        doc.addEventListener('drop', (event) => { event.preventDefault(); drop(spot(doc, event)?.place); });
    }
    let playing = false;
    // typing on the page itself; the preview waits until it ends
    function edit(doc, area, uid, event) {
        const name = area.dataset.cmsEdit, field = types[get(uid).type].fields.find((item) => item.name === name), html = field?.type === 'richtext';
        if (!field) return;
        const input = () => change(`${uid}:${name}`, () => { get(uid).data[name] = html ? area.innerHTML : area.textContent.replace(/\s+/g, ' '); });
        const keys = (e) => { if (e.key === 'Escape' || (e.key === 'Enter' && !html)) { e.preventDefault(); e.stopPropagation(); editing?.stop(); } };
        const paste = (e) => { e.preventDefault(); doc.execCommand('insertText', false, e.clipboardData.getData('text/plain')); };
        const stop = () => {
            if (editing?.area !== area) return;
            editing = null;
            area.removeEventListener('input', input);
            area.removeEventListener('keydown', keys);
            area.removeEventListener('paste', paste);
            area.removeEventListener('blur', stop);
            area.removeAttribute('contenteditable');
            lastKey = null;
            drawSettings();
            schedule(0);
        };
        area.setAttribute('contenteditable', 'true');
        editing = { area, stop };
        area.focus({ preventScroll: true });
        const at = doc.caretPositionFromPoint?.(event.clientX, event.clientY) ?? doc.caretRangeFromPoint?.(event.clientX, event.clientY);
        if (at) doc.getSelection().collapse(at.offsetNode ?? at.startContainer, at.offset ?? at.startOffset);
        area.addEventListener('input', input);
        area.addEventListener('keydown', keys);
        area.addEventListener('paste', paste);
        area.addEventListener('blur', stop);
    }
    function spot(doc, event) {
        if (!drag) return null;
        const at = event.target.nodeType === 1 ? event.target : event.target.parentElement;
        let cell = at.closest('[data-cms-column]');
        while (cell) {
            const owner = cell.closest('[data-cms-id]'), box = owner.getBoundingClientRect(), edge = 10 / scale;
            // the edge of an element means "before" or "after" it
            const inside = event.clientY > box.top + edge && event.clientY < box.bottom - edge;
            if (fits(drag, uidOf(owner)) && (inside || cell.dataset.cmsFlow === 'x')) break;
            cell = owner.parentElement.closest('[data-cms-column]');
        }
        const across = cell?.dataset.cmsFlow === 'x';
        const items = cell ? [...cell.children].filter((item) => item.dataset.cmsId) : topLevel(doc);
        const next = items.find((item) => { const box = item.getBoundingClientRect(); return across ? event.clientX < box.left + box.width / 2 : event.clientY < box.top + box.height / 2; });
        const box = (next ?? items.at(-1) ?? cell ?? doc.body).getBoundingClientRect();
        // hidden elements are not on the stage, so the place is found in the state
        const place = cell ? { parent: uidOf(cell.closest('[data-cms-id]')), column: Number(cell.dataset.cmsColumn) } : { parent: null, column: 0 };
        place.before = next ? uidOf(next) : null;
        return across && items.length
            ? { place, left: (next ? box.left : box.right) - 3, width: 6, top: box.top, height: box.height }
            : { place, left: box.left, width: box.width, top: (next || !items.length ? box.top : box.bottom) - 3, height: 6 };
    }
    function mark() {
        const doc = frame && !frame.dataset.loading ? frame.contentDocument : null;
        if (!doc?.body) return;
        doc.querySelectorAll('.pb-on').forEach((item) => item.classList.remove('pb-on'));
        const target = selected && onStage(selected), node = selected && get(selected);
        let tag = doc.getElementById('pb-tag');
        if (!target) { tag?.remove(); return; }
        const closed = target.closest('[role=tabpanel][hidden]');
        if (closed) { playing = true; doc.getElementById(closed.getAttribute('aria-labelledby')).click(); }
        target.classList.add('pb-on');
        const parent = parentOf(selected), extra = types[node.type]?.slots?.accepts;
        const key = `${selected}:${node.name}:${parent?.uid}:${canStep(node, -1)}:${canStep(node, 1)}`;
        if (tag?.dataset.key !== key) {
            tag?.remove();
            tag = doc.createElement('div');
            tag.id = 'pb-tag';
            tag.dataset.key = key;
            const handle = Object.assign(doc.createElement('span'), { draggable: true, title: t('Drag to move') });
            handle.append(svg('grip', doc), node.name);
            dragSource(handle, () => ({ uid: node.uid }));
            tag.append(handle, ...[['settings', 'gear', t('Settings')], ...(parent ? [['parent', 'parent', t('Select: :name', { name: parent.name })]] : []), ...(extra ? [['more', 'more', t('Add: :name', { name: types[extra[0]]?.label ?? '' })]] : []), ['up', 'up', t('Move up')], ['down', 'down', t('Move down')], ['copy', 'copy', t('Duplicate')], ['hide', 'hide', t('Hide')], ['delete', 'delete', t('Delete')]].map(([name, icon, title]) => {
                const item = Object.assign(doc.createElement('button'), { type: 'button', title });
                item.append(svg(icon, doc));
                item.dataset.act = name;
                item.setAttribute('aria-label', title);
                item.disabled = (name === 'up' && !canStep(node, -1)) || (name === 'down' && !canStep(node, 1));
                return item;
            }));
            doc.body.append(tag);
        }
        const box = target.getBoundingClientRect(), win = doc.defaultView, height = 38 / scale;
        const top = box.top >= height ? box.top - height : Math.max(4, box.top + 4);
        Object.assign(tag.style, { display: box.bottom < 0 || box.top > win.innerHeight ? 'none' : 'flex', left: `${Math.max(4, Math.min(box.left, win.innerWidth - tag.offsetWidth / scale - 4))}px`, top: `${top}px`, transform: `scale(${1 / scale})` });
    }

    // ---- full screen
    const REOPEN = 'cosmos.cms.builder';
    const beside = () => { const list = []; for (let item = root; item !== document.body; item = item.parentElement) list.push(...[...item.parentElement.children].filter((other) => other !== item && !['SCRIPT', 'STYLE'].includes(other.tagName))); return list; };
    let asleep = [];
    function open() {
        if (root.classList.contains('is-open')) return;
        root.classList.add('is-open');
        asleep = beside().filter((item) => !item.inert);
        asleep.forEach((item) => { item.inert = true; });
        document.documentElement.style.overflow = 'hidden';
        byId('pb-close').focus();
        mark();
    }
    function close() {
        editing?.stop();
        root.classList.remove('is-open');
        asleep.forEach((item) => { item.inert = false; });
        document.documentElement.style.overflow = '';
        selected = null;
        device = 'desktop';
        showDevice();
        draw();
        drawSettings();
        byId('pb-open').focus();
    }
    function showDevice() {
        root.querySelectorAll('[data-device]').forEach((item) => item.setAttribute('aria-pressed', String(item.dataset.device === device)));
        stage.classList.toggle('is-phone', device === 'phone');
        fit();
    }

    // ---- templates
    const dialog = byId('pb-dialog');
    const dialogButton = (label, primary, action) => { const item = el('button', { type: 'button', className: `btn${primary ? ' btn--primary' : ''}`, textContent: label }); item.addEventListener('click', action); return item; };
    async function ask(url, options = {}) {
        const response = await fetch(url, { headers, ...options });
        const body = await response.json().catch(() => null);
        if (!response.ok) throw new Error(response.status === 422 ? Object.values(body?.errors ?? {})[0]?.[0] ?? body?.message : [401, 419].includes(response.status) ? t('You were signed out. Sign in in another tab, then try again.') : t('The server returned an error.'));
        return body;
    }
    function showDialog(title, ...content) {
        const heading = el('h2', { id: 'pb-dialog-title', textContent: title });
        dialog.setAttribute('aria-labelledby', heading.id);
        dialog.replaceChildren(heading, ...content);
        if (!dialog.open) dialog.showModal();
    }
    byId('pb-keep').addEventListener('click', () => {
        const name = el('input', { className: 'input', maxLength: 191 }), problem = el('p', { className: 'pb__error', role: 'alert' });
        name.setAttribute('aria-label', t('Template name'));
        const keep = async () => {
            if (!name.value.trim()) { problem.textContent = t('Give the template a name.'); name.focus(); return; }
            try {
                await ask(cfg.urls.templates, { method: 'POST', body: JSON.stringify({ name: name.value, nodes }) });
                dialog.close();
                status(t('Template ":name" was saved.', { name: name.value.trim() }));
            } catch (error) { problem.textContent = error.message; }
        };
        name.addEventListener('keydown', (event) => { if (event.key === 'Enter') keep(); });
        showDialog(t('Save as Template'), el('label', { className: 'pb__label', textContent: t('Name') }), name, problem, el('div', { className: 'pb__end' }, dialogButton(t('Cancel'), false, () => dialog.close()), dialogButton(t('Save'), true, keep)));
        name.focus();
    });
    byId('pb-apply').addEventListener('click', async () => {
        const problem = el('p', { className: 'pb__error', role: 'alert' }), list = el('ul', { className: 'pb__list' }), end = el('div', { className: 'pb__end' }, dialogButton(t('Close'), false, () => dialog.close()));
        const note = el('p', { className: 'muted', textContent: t('Loading…') });
        showDialog(t('Apply Template'), note, list, problem, end);
        const load = async () => {
            const templates = await ask(cfg.urls.templates);
            note.textContent = templates.length ? t('The template replaces everything on the page. Undo brings it back.') : t('There are no templates yet. Build a page and choose Save as Template.');
            list.replaceChildren(...templates.map((template) => {
                const count = template.nodes.flatMap(function deep(node) { return [node, ...node.children.flatMap(deep)]; }).length;
                const remove = dialogButton(t('Delete'), false, async () => {
                    if (remove.textContent === t('Delete')) { remove.textContent = t('Really delete?'); return; }
                    try { await ask(`${cfg.urls.templates}/${template.id}`, { method: 'DELETE' }); await load(); } catch (error) { problem.textContent = error.message; }
                });
                return el('li', {}, el('span', {}, template.name, el('small', { textContent: t('Elements: :count', { count }) })), remove, dialogButton(t('Apply'), true, () => {
                    change(null, () => { nodes = template.nodes.map(adopt); selected = null; });
                    drawSettings();
                    dialog.close();
                    say(t('Applied: :name', { name: template.name }));
                }));
            }));
        };
        load().catch((error) => { note.textContent = ''; problem.textContent = error.message; });
    });

    function shortcuts(event) {
        if (event.key === 'Escape' && root.classList.contains('is-open') && !dialog.open) {
            event.preventDefault();
            if (panel) { panel = false; drawSettings(); } else close();
            return;
        }
        if (!(event.metaKey || event.ctrlKey)) return;
        const key = event.key.toLowerCase();
        if (key === 's') { event.preventDefault(); editing?.stop(); form.requestSubmit(byId('cms-save')); }
        if (key === 'z' && root.classList.contains('is-open') && !event.target.closest?.('input, textarea') && !event.target.isContentEditable) { event.preventDefault(); event.shiftKey ? travel(future, past) : travel(past, future); }
    }
    document.addEventListener('keydown', shortcuts);
    // the builder stands inside the page form, which Enter would send
    root.addEventListener('keydown', (event) => { if (event.key === 'Enter' && event.target.matches('input')) event.preventDefault(); });
    form.addEventListener('submit', () => { if (root.classList.contains('is-open')) sessionStorage.setItem(REOPEN, location.pathname); });
    form.addEventListener('reset', () => { nodes = JSON.parse(clean0); cfg.sent = null; errors = {}; past = []; future = []; selected = null; status(''); draw(); drawSettings(); schedule(0); });
    for (const name of ['title', 'heading', 'layout']) form.elements[name]?.addEventListener('input', () => schedule());
    byId('pb-undo').addEventListener('click', () => travel(past, future));
    byId('pb-redo').addEventListener('click', () => travel(future, past));
    byId('pb-open').addEventListener('click', open);
    byId('pb-close').addEventListener('click', close);
    stage.addEventListener('click', open);
    root.querySelectorAll('[data-device]').forEach((button) => button.addEventListener('click', () => { device = button.dataset.device; showDevice(); }));
    new ResizeObserver(fit).observe(stage);

    draw();
    refresh();
    const broken = Object.keys(errors)[0];
    if (sessionStorage.getItem(REOPEN) === location.pathname || broken) open();
    sessionStorage.removeItem(REOPEN);
    if (broken) {
        selected = get(broken.split('.')[0])?.uid ?? null;
        panel = reveal = true;
        status(t('Not saved. :error', { error: errors[broken][0] }), true);
        draw();
    }
    drawSettings();
})();
