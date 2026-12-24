(() => {
    'use strict';
    const cfg = JSON.parse(document.getElementById('pb-data').textContent);
    const byId = (id) => document.getElementById(id);
    const root = byId('pb'), stage = byId('pb-stage'), tree = byId('pb-tree'), settings = byId('pb-settings'), statusLine = byId('pb-status');
    const types = Object.fromEntries(cfg.types.map((type) => [type.code, type]));
    const el = (tag, props = {}, ...children) => {
        const node = Object.assign(document.createElement(tag), props);
        node.append(...children);
        return node;
    };

    // ---- state: a list of nodes; a row keeps its elements in children, each with a column number
    let counter = 0, selected = null, errors = {}, drag = null, revision = cfg.revision, saving = false;
    const adopt = (node) => ({ ...node, uid: `n${++counter}`, data: { ...node.data }, children: node.children.map(adopt) });
    let nodes = cfg.nodes.map(adopt), past = [], future = [], lastKey = null;
    let saved = JSON.stringify(nodes);
    const dirty = () => JSON.stringify(nodes) !== saved;
    const all = () => nodes.flatMap((node) => [node, ...node.children]);
    const get = (uid) => all().find((node) => node.uid === uid) ?? null;
    const parentOf = (uid) => nodes.find((node) => node.children.some((child) => child.uid === uid)) ?? null;
    const columnsOf = (node) => types[node.type]?.container ? (node.data.layout || '1').split('-').length : 0;
    const columnOf = (parent, child) => Math.min(child.column, columnsOf(parent) - 1);
    const inColumn = (parent, column) => parent.children.filter((child) => columnOf(parent, child) === column);
    const nestable = (code) => types[code] && !types[code].container && !types[code].standalone;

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
        to.push(JSON.stringify(nodes));
        nodes = JSON.parse(from.pop());
        lastKey = null;
        if (!get(selected)) selected = null;
        draw();
        drawSettings();
        schedule(0);
    }

    const slug = (text) => text.toLowerCase().normalize('NFD').replace(/[^a-z0-9]+/g, '-').replace(/^[^a-z]+|-+$/g, '').slice(0, 56);
    function freeAnchor(base, except) {
        const used = new Set(all().filter((node) => node !== except).map((node) => node.anchor));
        let anchor = base || 'element', n = 2;
        while (used.has(anchor)) anchor = `${base || 'element'}-${n++}`;
        return anchor;
    }

    function create(code) {
        const type = types[code], data = {};
        for (const field of type.fields) data[field.name] = type.defaults[field.name] ?? (field.type === 'select' && field.required ? field.options[0]?.[0] : null) ?? (field.type === 'toggle' ? '0' : '');
        return { uid: `n${++counter}`, type: code, name: type.label, anchor: freeAnchor(slug(type.label)), auto: true, active: true, column: 0, data, children: [] };
    }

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
        const parent = parentOf(node.uid), list = parent ? inColumn(parent, columnOf(parent, node)) : nodes;
        return `${node.name}: position ${list.indexOf(node) + 1} of ${list.length}${parent ? `, ${parent.name}, column ${columnOf(parent, node) + 1}` : ''}`;
    }

    function add(code, place) {
        const node = create(code);
        if (!place) {
            const current = selected && get(selected), parent = current && parentOf(current.uid);
            const next = (list, item) => list[list.indexOf(item) + 1]?.uid ?? null;
            if (nestable(code) && parent) place = { parent: parent.uid, column: columnOf(parent, current), before: next(inColumn(parent, columnOf(parent, current)), current) };
            else if (nestable(code) && current && columnsOf(current)) {
                const empty = Array.from({ length: columnsOf(current) }, (_, i) => i).find((i) => !inColumn(current, i).length);
                place = { parent: current.uid, column: empty ?? 0, before: null };
            } else place = { parent: null, column: 0, before: current ? next(nodes, parent ?? current) : null };
        }
        change(null, () => { put(node, place); selected = node.uid; });
        drawSettings();
        reveal = true;
        say(`Added ${describe(node)}`);
    }

    function relocate(uid, place) {
        if (place.before === uid) return;
        const before = JSON.stringify(nodes);
        const node = get(uid);
        change(null, () => { take(uid); put(node, place); selected = uid; });
        if (JSON.stringify(nodes) === before) { past.pop(); draw(); return; }
        drawSettings();
        reveal = true;
        say(`Moved ${describe(node)}`);
    }

    // one step up or down; at the end of a column the element goes on to the next one, then out of the row
    function step(uid, by) {
        const node = get(uid), parent = parentOf(uid), list = parent ? inColumn(parent, columnOf(parent, node)) : nodes, at = list.indexOf(node), to = at + by;
        if (to >= 0 && to < list.length) return relocate(uid, { parent: parent?.uid ?? null, column: node.column, before: by < 0 ? list[to].uid : list[to + 1]?.uid ?? null });
        if (!parent) return;
        const column = columnOf(parent, node) + by;
        if (column >= 0 && column < columnsOf(parent)) return relocate(uid, { parent: parent.uid, column, before: by > 0 ? inColumn(parent, column)[0]?.uid ?? null : null });
        relocate(uid, { parent: null, column: 0, before: by < 0 ? parent.uid : nodes[nodes.indexOf(parent) + 1]?.uid ?? null });
    }
    const canStep = (node, by) => Boolean(parentOf(node.uid)) || Boolean(nodes[nodes.indexOf(node) + by]);

    function act(name, uid) {
        const node = get(uid);
        if (!node) return;
        if (name === 'up') step(uid, -1);
        if (name === 'down') step(uid, 1);
        if (name === 'hide') { change(null, () => { node.active = !node.active; }); drawSettings(); say(node.active ? `${node.name} is visible` : `${node.name} is hidden`); }
        if (name === 'delete') { change(null, () => { take(uid); selected = null; }); drawSettings(); say(`Deleted ${node.name}. Undo brings it back.`); }
        if (name === 'copy') {
            const copy = (item) => ({ ...structuredClone(item), uid: `n${++counter}`, children: item.children.map(copy) });
            const twin = copy(node);
            change(null, () => {
                const list = parentOf(uid)?.children ?? nodes;
                list.splice(list.indexOf(node) + 1, 0, twin);
                for (const item of [twin, ...twin.children]) item.anchor = freeAnchor(item.anchor, item);
                selected = twin.uid;
            });
            drawSettings();
            reveal = true;
            say(`Added ${describe(twin)}`);
        }
    }

    function select(uid, scroll = false) {
        if (selected !== uid) { selected = uid; lastKey = null; draw(); drawSettings(); }
        if (scroll) showOnStage();
    }

    // ---- left: elements and structure
    const groups = {};
    for (const type of cfg.types) (groups[type.group] ??= []).push(type);
    for (const [name, list] of Object.entries(groups)) {
        byId('pb-types').append(el('h2', { className: 'pb__heading', textContent: name }), el('div', { className: 'pb__types' }, ...list.map((type) => {
            const button = el('button', { type: 'button', className: 'pb__type', textContent: type.label, draggable: true, title: 'Drag onto the page, or click to add' });
            button.addEventListener('click', () => add(type.code));
            dragSource(button, () => ({ code: type.code }));
            return button;
        })));
    }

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
    const dragged = () => drag && (drag.code ?? get(drag.uid)?.type);
    function clearMarks() {
        tree.querySelectorAll('.drop-before, .drop-after, .drop-in').forEach((item) => item.classList.remove('drop-before', 'drop-after', 'drop-in'));
        frame?.contentDocument?.getElementById('pb-drop')?.remove();
    }

    const failed = (node) => Object.keys(errors).some((key) => key.startsWith(`${node.uid}.`));
    function treeItem(node, parent) {
        const button = el('button', { type: 'button', textContent: node.name || types[node.type]?.label || node.type, draggable: true, title: types[node.type]?.label ?? 'The module of this element is disabled' });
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
            if (!drag || (parent && !nestable(dragged()))) return null;
            const box = row.getBoundingClientRect(), after = event.clientY > box.top + box.height / 2;
            const list = parent ? inColumn(parent, columnOf(parent, node)) : nodes;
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
        const count = columnsOf(node);
        if (count) {
            item.append(el('ol', {}, ...Array.from({ length: count }, (_, column) => {
                const label = el('div', { className: 'pb__column', textContent: `Column ${column + 1}` });
                label.addEventListener('dragover', (event) => {
                    clearMarks();
                    if (!nestable(dragged())) return;
                    event.preventDefault();
                    label.classList.add('drop-in');
                });
                label.addEventListener('drop', (event) => { event.preventDefault(); drop({ parent: node.uid, column, before: inColumn(node, column)[0]?.uid ?? null }); });
                return el('li', {}, label, el('ol', {}, ...inColumn(node, column).map((child) => treeItem(child, node))));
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
        byId('pb-save').disabled = saving || !dirty();
        if (!saving) status(dirty() ? 'Unsaved changes' : '');
        mark();
    }
    function status(text, error = false) {
        statusLine.textContent = text;
        statusLine.classList.toggle('is-error', error);
    }

    // ---- right: settings of the selected element
    let media = null;
    function drawSettings() {
        const node = selected && get(selected);
        if (!node) {
            settings.replaceChildren(el('p', { className: 'muted', textContent: nodes.length ? 'Choose an element on the page to change it, or drag a new one from the left.' : 'The page is empty. Drag the first element from the left.' }));
            return;
        }
        const type = types[node.type];
        const button = (name, label, disabled = false) => {
            const item = el('button', { type: 'button', className: 'btn btn--small', textContent: label, disabled });
            item.addEventListener('click', () => { act(name, node.uid); settings.querySelector(`[data-act="${name}"]`)?.focus(); });
            item.dataset.act = name;
            return item;
        };
        const nameField = control({ name: '#name', label: 'Name', type: 'text', required: true, comment: 'Shown in the structure. A theme may use it in the menu.' }, node.name, (value) => {
            node.name = value;
            if (node.auto && slug(value)) {
                node.anchor = freeAnchor(slug(value), node);
                const input = settings.querySelector('[data-field="#anchor"]');
                if (input) input.value = node.anchor;
            }
        }, node);
        const anchorField = control({ name: '#anchor', label: 'Anchor', type: 'text', required: true, comment: 'The part of the address after "#". Unique on the page.' }, node.anchor, (value) => { node.anchor = value; node.auto = false; }, node);
        const fields = (type?.fields ?? []).map((field) => control(field, node.data[field.name] ?? '', (value) => { node.data[field.name] = value; }, node));
        const advanced = el('details', { open: Boolean(type?.standalone) }, el('summary', { textContent: 'Name and anchor' }), nameField, anchorField);
        settings.replaceChildren(
            el('h2', { textContent: type?.label ?? node.type }),
            el('div', { className: 'pb__actions' }, button('up', '↑ Up', !canStep(node, -1)), button('down', '↓ Down', !canStep(node, 1)), button('copy', 'Duplicate'), button('hide', node.active ? 'Hide' : 'Show'), button('delete', 'Delete')),
            ...(type ? [] : [el('p', { textContent: 'The module of this element is disabled. The page cannot be saved until it is enabled or the element is deleted.' })]),
            ...(type?.standalone ? [advanced, ...fields] : [...fields, advanced]),
        );
    }

    function control(field, value, write, node) {
        const id = `pb-f-${field.name.replace('#', '')}`, box = el('div', { className: 'pb__field' });
        const update = (next) => change(`${node.uid}:${field.name}`, () => write(next));
        const label = el('label', { htmlFor: id, textContent: field.label + (field.required ? ' *' : '') });
        let input;
        if (field.type === 'select' || field.type === 'toggle') {
            const options = field.type === 'toggle' ? [['0', 'No'], ['1', 'Yes']] : field.options;
            input = el('select', { className: 'select' }, ...(field.type === 'select' && !options.some(([key]) => key === value) ? [el('option', { value: '', textContent: '—' })] : []), ...options.map(([key, text]) => el('option', { value: key, textContent: text })));
            input.value = value || (field.type === 'toggle' ? '0' : '');
            input.addEventListener('change', () => { update(input.value); if (types[node.type]?.container) draw(); });
            box.append(label, input);
        } else if (field.type === 'color') {
            input = el('input', { type: 'color', value: value || '#ffffff' });
            const clear = el('button', { type: 'button', className: 'btn', textContent: value ? 'Clear' : 'Not set', disabled: !value });
            input.addEventListener('input', () => { update(input.value); clear.disabled = false; clear.textContent = 'Clear'; });
            clear.addEventListener('click', () => { update(''); clear.disabled = true; clear.textContent = 'Not set'; });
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
        const address = el('input', { className: 'input input--small', placeholder: 'https://… then Enter', hidden: true });
        address.setAttribute('aria-label', 'Link address');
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
        const html = tool('HTML', 'Edit HTML', () => {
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
            tool('B', 'Bold', () => run('bold')), tool('I', 'Italic', () => run('italic')), tool('H3', 'Heading', () => run('formatBlock', 'h3')), tool('¶', 'Paragraph', () => run('formatBlock', 'p')),
            tool('•', 'List', () => run('insertUnorderedList')), tool('1.', 'Numbered list', () => run('insertOrderedList')),
            tool('Link', 'Link', () => { range = getSelection().rangeCount ? getSelection().getRangeAt(0).cloneRange() : null; address.hidden = false; address.value = ''; address.focus(); }),
            tool('✕', 'Clear formatting', () => { run('removeFormat'); run('unlink'); }), html, address), area, source];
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
        const grid = el('div', { className: 'pb__images' }), note = el('small', { textContent: 'Loading…' });
        const list = () => {
            note.textContent = media.length ? '' : 'The media library has no images yet.';
            grid.replaceChildren(...media.map((image) => {
                const item = el('button', { type: 'button', title: image.name }, el('img', { src: image.url, alt: image.name, loading: 'lazy' }));
                item.setAttribute('aria-pressed', String(image.id === value));
                item.addEventListener('click', () => { value = image.id === value ? '' : image.id; update(value); list(); });
                return item;
            }));
        };
        const load = async () => { media = await (await fetch(cfg.urls.media, { headers: { Accept: 'application/json' } })).json(); list(); };
        const file = el('input', { type: 'file', accept: 'image/jpeg,image/png,image/webp,image/gif' });
        file.setAttribute('aria-label', 'Upload an image');
        file.addEventListener('change', async () => {
            const body = new FormData(), known = new Set((media ?? []).map((image) => image.id));
            body.append('files[]', file.files[0]);
            note.textContent = 'Uploading…';
            try {
                await fetch(cfg.urls.upload, { method: 'POST', body, headers: { 'X-CSRF-TOKEN': cfg.token } });
                await load();
                const fresh = media.find((image) => !known.has(image.id));
                if (fresh) { value = fresh.id; update(value); list(); } else note.textContent = 'The file was not accepted. Use JPEG, PNG, WebP or GIF within the size limit.';
            } catch { note.textContent = 'Uploading failed.'; }
            file.value = '';
        });
        media ? list() : load().catch(() => { note.textContent = 'The images could not be loaded.'; });
        return el('div', {}, grid, file, note);
    }

    // ---- middle: the real page, drawn by the server from the unsaved state
    const WIDTH = { desktop: 1280, tablet: 820, phone: 390 };
    let device = 'desktop', frame = null, scale = 1, timer, sequence = 0, shown = null, reveal = false;
    const payload = () => JSON.stringify({ revision, nodes });
    const headers = { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': cfg.token };
    const uidOf = (element) => all().find((node) => node.anchor === element?.dataset.cmsId)?.uid ?? null;
    const onStage = (uid) => { const node = get(uid); return node && frame?.contentDocument?.querySelector(`[data-cms-id="${CSS.escape(node.anchor)}"]`); };
    const topLevel = (doc) => [...doc.querySelectorAll('[data-cms-id]')].filter((item) => !item.parentElement.closest('[data-cms-id]'));

    function schedule(delay = 350) {
        clearTimeout(timer);
        timer = setTimeout(refresh, delay);
    }
    async function refresh() {
        const mine = ++sequence;
        try {
            const response = await fetch(cfg.urls.preview, { method: 'POST', headers, body: payload() });
            if (mine !== sequence) return;
            if (!response.ok) throw new Error(response.status);
            show(await response.text());
        } catch (error) {
            if (mine === sequence) status(['401', '419'].includes(error.message) ? 'You were signed out. Sign in in another tab, then try again.' : 'The preview could not be drawn.', true);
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
        const old = frame, fresh = el('iframe', { title: 'Page preview', className: 'is-loading', srcdoc: html });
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
        const width = device === 'desktop' ? Math.max(WIDTH.desktop, stage.clientWidth) : WIDTH[device];
        scale = Math.min(1, stage.clientWidth / width);
        stage.querySelectorAll('iframe').forEach((item) => Object.assign(item.style, { width: `${width}px`, height: `${stage.clientHeight / scale}px`, transform: `scale(${scale})`, marginLeft: `${-width * scale / 2}px` }));
        mark();
    }

    const STAGE_CSS = `body{min-height:100vh}[data-cms-id]{cursor:pointer}
        [data-cms-id]:hover:not(:has([data-cms-id]:hover)){outline:2px dashed #0f9d8f;outline-offset:-2px}
        [data-cms-id].pb-on{outline:3px solid #0f9d8f!important;outline-offset:-3px}
        [data-cms-column]{min-height:4rem}[data-cms-column]:empty{outline:2px dashed #8a8d95;outline-offset:-2px}
        #pb-tag,#pb-drop{all:initial;position:fixed;z-index:2147483000;box-sizing:border-box}
        #pb-tag{display:flex;gap:2px;padding:3px;background:#0a5f57;border-radius:5px;transform-origin:0 0;font:600 12px system-ui}
        #pb-tag *{all:unset;box-sizing:border-box;padding:4px 8px;border-radius:3px;color:#fff;cursor:pointer;white-space:nowrap}
        #pb-tag [draggable]{cursor:grab;-webkit-user-drag:element}#pb-tag button:hover,#pb-tag button:focus-visible{background:#0f9d8f}#pb-tag button[disabled]{opacity:.4;cursor:default}
        #pb-drop{height:6px;background:#0f9d8f;border-radius:3px;pointer-events:none;box-shadow:0 0 0 2px #fff}`;

    function wire(doc) {
        doc.head.append(Object.assign(doc.createElement('style'), { textContent: STAGE_CSS }));
        doc.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            const button = event.target.closest('#pb-tag [data-act]');
            if (button) { act(button.dataset.act, selected); return; }
            if (event.target.closest('#pb-tag')) return;
            const uid = uidOf(event.target.closest('[data-cms-id]'));
            if (uid) select(uid);
        }, true);
        doc.addEventListener('submit', (event) => event.preventDefault(), true);
        doc.addEventListener('keydown', shortcuts);
        doc.addEventListener('scroll', mark, { passive: true });
        doc.addEventListener('dragover', (event) => {
            const target = spot(doc, event);
            if (!target) { clearMarks(); return; }
            event.preventDefault();
            let line = doc.getElementById('pb-drop');
            if (!line) { line = doc.createElement('div'); line.id = 'pb-drop'; doc.body.append(line); }
            Object.assign(line.style, { left: `${target.left}px`, width: `${target.width}px`, top: `${Math.min(doc.defaultView.innerHeight - 8, Math.max(2, target.top - 3))}px` });
        });
        doc.addEventListener('dragleave', (event) => { if (!event.relatedTarget) clearMarks(); });
        doc.addEventListener('drop', (event) => { event.preventDefault(); drop(spot(doc, event)?.place); });
    }
    function spot(doc, event) {
        const code = dragged();
        if (!code) return null;
        const at = event.target.nodeType === 1 ? event.target : event.target.parentElement;
        const cell = nestable(code) ? at.closest('[data-cms-column]') : null;
        const items = cell ? [...cell.children].filter((item) => item.dataset.cmsId) : topLevel(doc);
        const next = items.find((item) => { const box = item.getBoundingClientRect(); return event.clientY < box.top + box.height / 2; });
        const box = (next ?? items.at(-1) ?? cell ?? doc.body).getBoundingClientRect();
        // hidden elements are not on the stage, so the place is found in the state
        const place = cell ? { parent: uidOf(cell.closest('[data-cms-id]')), column: Number(cell.dataset.cmsColumn) } : { parent: null, column: 0 };
        place.before = next ? uidOf(next) : null;
        return { place, left: box.left, width: box.width, top: next || !items.length ? box.top : box.bottom };
    }
    function mark() {
        const doc = frame && !frame.dataset.loading ? frame.contentDocument : null;
        if (!doc?.body) return;
        doc.querySelectorAll('.pb-on').forEach((item) => item.classList.remove('pb-on'));
        const target = selected && onStage(selected), node = selected && get(selected);
        let tag = doc.getElementById('pb-tag');
        if (!target) { tag?.remove(); return; }
        target.classList.add('pb-on');
        const key = `${selected}:${node.name}:${canStep(node, -1)}:${canStep(node, 1)}`;
        if (tag?.dataset.key !== key) {
            tag?.remove();
            tag = doc.createElement('div');
            tag.id = 'pb-tag';
            tag.dataset.key = key;
            const handle = Object.assign(doc.createElement('span'), { textContent: `⠿ ${node.name}`, draggable: true, title: 'Drag to move' });
            dragSource(handle, () => ({ uid: node.uid }));
            tag.append(handle, ...[['up', '↑', 'Move up'], ['down', '↓', 'Move down'], ['copy', '⧉', 'Duplicate'], ['hide', '◌', 'Hide'], ['delete', '✕', 'Delete']].map(([name, text, title]) => {
                const item = Object.assign(doc.createElement('button'), { type: 'button', textContent: text, title });
                item.dataset.act = name;
                item.setAttribute('aria-label', title);
                item.disabled = (name === 'up' && !canStep(node, -1)) || (name === 'down' && !canStep(node, 1));
                return item;
            }));
            doc.body.append(tag);
        }
        const box = target.getBoundingClientRect(), win = doc.defaultView, height = 34 / scale;
        const top = box.top >= height ? box.top - height : Math.max(4, box.top + 4);
        Object.assign(tag.style, { display: box.bottom < 0 || box.top > win.innerHeight ? 'none' : 'flex', left: `${Math.max(4, box.left)}px`, top: `${top}px`, transform: `scale(${1 / scale})` });
    }

    // ---- saving
    async function save() {
        if (saving || !dirty()) return;
        saving = true;
        const sent = JSON.stringify(nodes);
        byId('pb-save').disabled = true;
        status('Saving…');
        let message = null;
        try {
            const response = await fetch(cfg.urls.save, { method: 'PUT', headers, body: payload() });
            const body = await response.json().catch(() => ({}));
            if (response.ok) {
                revision = body.revision;
                saved = sent;
                errors = {};
            } else if (response.status === 422) {
                errors = body.errors ?? {};
                const first = Object.keys(errors)[0];
                message = first ? `Not saved. ${errors[first][0]}` : `Not saved. ${body.message}`;
                if (first && get(first.split('.')[0])) { selected = first.split('.')[0]; reveal = true; settle(); }
            } else message = response.status === 409 ? 'Not saved: this page was changed in another window. Copy your changes and reload.' : [401, 419].includes(response.status) ? 'Not saved: you were signed out. Sign in in another tab, then save again.' : 'Not saved: the server returned an error.';
        } catch { message = 'Not saved: no connection to the server.'; }
        saving = false;
        lastKey = null;
        draw();
        drawSettings();
        if (message) status(message, true); else if (!dirty()) status('Saved and published');
    }

    function shortcuts(event) {
        if (!(event.metaKey || event.ctrlKey)) return;
        const key = event.key.toLowerCase();
        if (key === 's') { event.preventDefault(); save(); }
        if (key === 'z' && !event.target.closest?.('input, textarea, [contenteditable="true"]')) { event.preventDefault(); event.shiftKey ? travel(future, past) : travel(past, future); }
    }
    document.addEventListener('keydown', shortcuts);
    addEventListener('beforeunload', (event) => { if (dirty()) event.preventDefault(); });
    byId('pb-undo').addEventListener('click', () => travel(past, future));
    byId('pb-redo').addEventListener('click', () => travel(future, past));
    byId('pb-save').addEventListener('click', save);
    byId('pb-panels').addEventListener('click', (event) => event.currentTarget.setAttribute('aria-pressed', String(root.classList.toggle('is-wide'))));
    root.querySelectorAll('[data-device]').forEach((button) => button.addEventListener('click', () => {
        device = button.dataset.device;
        root.querySelectorAll('[data-device]').forEach((item) => item.setAttribute('aria-pressed', String(item === button)));
        fit();
    }));
    new ResizeObserver(fit).observe(stage);
    draw();
    drawSettings();
    refresh();
})();
