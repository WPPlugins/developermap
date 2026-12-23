(function () {
    'use strict';
    const { __, _n, sprintf } = window.wp.i18n;
    const app = document.getElementById('pl-app');
    if (!app) return;
    const M = window.StevedesignDeveloperMapModel;
    const $ = id => document.getElementById('pl-' + id);
    const storage = $('document');
    let data;
    try { data = JSON.parse(storage.value); }
    catch (_) { $('feedback').textContent = __('The plan could not be read. Reload the page before editing.', 'developermap'); return; }
    const initial = JSON.stringify(data);
    const history = new M.History();
    const svg = $('svg');
    let selected = null, selectedPoint = null, mode = 'select', draft = [], cursor = null, drag = null;
    let dirty = false, submitting = false, fieldBefore = null, suppressClick = false;
    const region = () => data.regions.find(item => item.id === selected);
    function element(tag, className, text) {
        const el = document.createElement(tag);
        if (className) el.className = className;
        if (text !== undefined) el.textContent = text;
        return el;
    }
    function feedback(message, error = false) {
        $('feedback').textContent = message;
        $('feedback').classList.toggle('pl-error', error);
    }
    function sync() {
        storage.value = JSON.stringify(data);
        dirty = storage.value !== initial;
        $('save-state').textContent = dirty ? __('Unsaved changes — click Update / Publish', 'developermap') : __('Ready to edit', 'developermap');
        $('save-state').classList.toggle('is-dirty', dirty);
        $('undo').disabled = !history.past.length;
        $('redo').disabled = !history.future.length;
    }
    function commit(before) {
        if (JSON.stringify(before) !== JSON.stringify(data)) history.push(before);
        sync();
    }
    function change(callback) {
        const before = M.clone(data);
        callback(); commit(before);
    }
    function svgElement(tag, attrs) {
        const el = document.createElementNS('http://www.w3.org/2000/svg', tag);
        Object.entries(attrs).forEach(([key, value]) => el.setAttribute(key, value));
        return el;
    }
    function eventPoint(event) {
        const matrix = svg.getScreenCTM();
        if (!matrix) return M.point(0, 0);
        const point = new DOMPoint(event.clientX, event.clientY).matrixTransform(matrix.inverse());
        return M.point(point.x, point.y);
    }
    function renderGeometry() {
        svg.replaceChildren();
        const bounds = svg.getBoundingClientRect();
        const rx = 550 / Math.max(1, bounds.width), ry = 550 / Math.max(1, bounds.height);
        data.regions.forEach(item => {
            const status = data.statuses[item.status];
            const active = selected === item.id && mode === 'select';
            svg.append(svgElement('polygon', {
                points: item.points.map(p => p.x + ',' + p.y).join(' '),
                fill: status.color, 'fill-opacity': active ? Math.max(.30, status.opacity) : status.opacity,
                stroke: active ? '#087f70' : status.color, 'stroke-opacity': active ? 1 : .65,
                'stroke-width': active ? 2 : 1, 'vector-effect': 'non-scaling-stroke',
                'data-region': item.id, class: 'pl-edit-polygon' + (active ? ' is-selected' : ''),
            }));
        });
        const current = region();
        if (current && mode === 'select') {
            current.points.forEach((p, i) => svg.append(svgElement('ellipse', {
                cx: p.x, cy: p.y, rx, ry, fill: i === selectedPoint ? '#087f70' : '#fff',
                stroke: '#087f70', 'stroke-width': 2, 'vector-effect': 'non-scaling-stroke',
                'data-point': i, class: 'pl-handle',
            })));
        }
        if (mode === 'draw' && draft.length) {
            const points = cursor ? [...draft, cursor] : draft;
            svg.append(svgElement('polyline', { points: points.map(p => p.x + ',' + p.y).join(' '), fill: '#087f70', 'fill-opacity': .18, stroke: '#087f70', 'stroke-width': 2, 'stroke-dasharray': '6 4', 'vector-effect': 'non-scaling-stroke', 'pointer-events': 'none' }));
            draft.forEach((p, i) => svg.append(svgElement('ellipse', { cx: p.x, cy: p.y, rx: i === 0 ? rx * 1.3 : rx, ry: i === 0 ? ry * 1.3 : ry, fill: i === 0 ? '#087f70' : '#fff', stroke: '#087f70', 'stroke-width': 2, 'vector-effect': 'non-scaling-stroke', 'data-draft': i })));
        }
        $('delete-point').disabled = !current || selectedPoint === null || current.points.length <= 3;
        $('finish').disabled = draft.length < 3;
        $('back-point').disabled = !draft.length;
        $('region-count').textContent = sprintf(_n('%d area', '%d areas', data.regions.length, 'developermap'), data.regions.length);
    }
    function renderImage() {
        const hasImage = Boolean(data.image && data.image.url);
        $('empty').hidden = hasImage;
        $('stage').hidden = !hasImage;
        $('background').src = hasImage ? data.image.url : '';
        if (hasImage) {
            $('background').width = data.image.width;
            $('background').height = data.image.height;
        }
        $('image').textContent = hasImage ? __('Change image', 'developermap') : __('Choose JPG image', 'developermap');
        $('stage').style.width = (Number($('zoom').value) * 100) + '%';
    }
    function renderFields() {
        const current = region();
        $('fields').hidden = !current;
        $('no-selection').hidden = Boolean(current);
        $('inspector-title').textContent = current ? current.title : __('Property details', 'developermap');
        const statusSelect = $('region-status');
        statusSelect.replaceChildren();
        Object.entries(data.statuses).forEach(([key, status]) => {
            const option = element('option', '', status.label); option.value = key; statusSelect.append(option);
        });
        if (current) app.querySelectorAll('[data-field]').forEach(input => { input.value = current[input.dataset.field] || ''; });
    }
    function select(id, point = null) {
        selected = id; selectedPoint = point;
        renderFields(); renderGeometry(); renderTable();
    }
    function renderTable() {
        const body = $('region-list'); body.replaceChildren();
        const search = $('search').value.trim().toLocaleLowerCase(document.documentElement.lang || undefined);
        const items = data.regions.filter(item => (item.title + ' ' + item.code).toLocaleLowerCase(document.documentElement.lang || undefined).includes(search));
        if (!items.length) {
            const row = element('tr'); const cell = element('td', 'pl-table-empty', data.regions.length ? __('No matching properties.', 'developermap') : __('No areas yet. Choose an image and start drawing.', 'developermap'));
            cell.colSpan = 6; row.append(cell); body.append(row); return;
        }
        items.forEach(item => {
            const row = element('tr', item.id === selected ? 'is-selected' : '');
            const name = element('td');
            const pick = element('button', 'button-link pl-pick-region', item.title);
            pick.type = 'button'; pick.addEventListener('click', () => { setMode('select'); select(item.id); });
            name.append(pick);
            if (item.code) name.append(element('small', 'pl-table-code', item.code));
            const statusCell = element('td');
            const selectStatus = element('select', 'pl-inline-status');
            selectStatus.setAttribute('aria-label', sprintf(__('Status: %s', 'developermap'), item.title));
            Object.entries(data.statuses).forEach(([key, status]) => { const option = element('option', '', status.label); option.value = key; selectStatus.append(option); });
            selectStatus.value = item.status;
            selectStatus.style.borderLeftColor = data.statuses[item.status].color;
            selectStatus.addEventListener('change', () => { change(() => { item.status = selectStatus.value; }); renderFields(); renderGeometry(); renderTable(); });
            statusCell.append(selectStatus);
            row.append(name, statusCell, element('td', '', item.price || '—'), element('td', '', item.home_area ? item.home_area + ' m²' : '—'), element('td', '', item.garden_area ? item.garden_area + ' m²' : '—'));
            const actions = element('td'); const edit = element('button', 'button button-small', __('Edit', 'developermap'));
            edit.type = 'button'; edit.addEventListener('click', () => { setMode('select'); select(item.id); $('fields').querySelector('input').focus(); });
            actions.append(edit); row.append(actions); body.append(row);
        });
    }
    function renderSettings() { $('legend').checked = data.settings.legend; }
    function instruction() {
        $('instruction').textContent = mode === 'draw' ? __('Click the corners. Close the outline by clicking the first vertex or pressing Enter.', 'developermap') : mode === 'preview' ? __('This is how visitors see the plan. Clicking shows property details.', 'developermap') : data.image ? __('Select an area. Drag a vertex; double-click near an edge to add one.', 'developermap') : __('Choose an image to get started.', 'developermap');
    }
    function renderPreview() {
        const title = document.getElementById('title');
        window.StevedesignDeveloperMap.mount($('preview'), { ...data, title: title ? title.value : __('Property plan', 'developermap') });
    }
    function setMode(next) {
        if (next === mode) return true;
        if (draft.length && !window.confirm(__('Discard the unfinished outline?', 'developermap'))) return false;
        mode = next; draft = []; cursor = null; selectedPoint = null;
        app.querySelectorAll('[data-mode]').forEach(button => button.setAttribute('aria-pressed', button.dataset.mode === mode ? 'true' : 'false'));
        $('viewport').hidden = mode === 'preview'; $('preview').hidden = mode !== 'preview';
        $('drawing-actions').hidden = mode !== 'draw';
        $('zoom').disabled = mode === 'preview';
        svg.classList.toggle('is-drawing', mode === 'draw');
        $('fields').inert = mode === 'preview';
        if (mode === 'preview') renderPreview();
        instruction(); renderGeometry(); return true;
    }
    function finish() {
        if (draft.length < 3) { feedback(__('Add at least three vertices.', 'developermap'), true); return; }
        if (draft.length > 500 || data.regions.length >= 500) { feedback(__('Limit: 500 areas and 500 vertices per area.', 'developermap'), true); return; }
        if (M.area(draft) < .00001) { feedback(__('The outline must enclose an area. Add vertices that are not all on one line.', 'developermap'), true); return; }
        const item = M.region(draft, data.regions.length + 1, sprintf(__('Unit %d', 'developermap'), data.regions.length + 1));
        change(() => data.regions.push(item));
        draft = []; cursor = null; setMode('select'); select(item.id);
        feedback(__('Area created. Fill in the property details on the right.', 'developermap'));
        $('fields').querySelector('input').focus();
    }
    function fullRender() {
        if (!region()) selected = null;
        selectedPoint = null; renderImage(); renderFields(); renderSettings(); renderTable(); instruction();
        if (mode === 'preview') renderPreview();
        requestAnimationFrame(renderGeometry); sync();
    }
    function undo(redo = false) {
        if (mode === 'draw' && draft.length) { draft.pop(); renderGeometry(); return; }
        const restored = redo ? history.redo(data) : history.undo(data);
        if (restored) { data = restored; fullRender(); feedback(redo ? __('Change redone.', 'developermap') : __('Change undone.', 'developermap')); }
    }
    function pickImage() {
        if (!window.wp || !window.wp.media) { feedback(__('The WordPress media library is unavailable.', 'developermap'), true); return; }
        const frame = window.wp.media({ title: __('Choose a development image (JPG, PNG or WebP)', 'developermap'), button: { text: __('Use as plan background', 'developermap') }, library: { type: ['image/jpeg', 'image/png', 'image/webp'] }, multiple: false });
        frame.on('select', () => {
            const file = frame.state().get('selection').first().toJSON();
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.mime) || !file.width || !file.height) { feedback(__('Choose a valid JPG, PNG or WebP image.', 'developermap'), true); return; }
            if (data.regions.length && !window.confirm(__('Replace the background? Areas will keep their positions relative to the image. Use an image with the same proportions and layout.', 'developermap'))) return;
            change(() => { data.image_id = file.id; data.image = { id: file.id, url: file.url, width: file.width, height: file.height, alt: file.alt || '' }; });
            draft = []; fullRender(); feedback(__('Image loaded. Choose Draw area and click the corners.', 'developermap'));
        }); frame.open();
    }
    $('image').addEventListener('click', pickImage);
    $('image-empty').addEventListener('click', pickImage);
    app.querySelectorAll('[data-mode]').forEach(button => button.addEventListener('click', () => {
        if (!data.image && button.dataset.mode !== 'select') { feedback(__('Choose a plan image first.', 'developermap'), true); return; }
        setMode(button.dataset.mode);
    }));
    app.querySelectorAll('[data-field]').forEach(input => {
        input.addEventListener('focus', () => { fieldBefore = M.clone(data); });
        input.addEventListener('change', () => {
            const current = region(); if (!current) return;
            const before = fieldBefore || M.clone(data);
            const field = input.dataset.field;
            let value = input.value.trim();
            if (field === 'title') value = value || __('Unit', 'developermap');
            current[field] = value; input.value = value;
            commit(before); fieldBefore = M.clone(data);
            $('inspector-title').textContent = current.title;
            renderGeometry(); renderTable();
        });
    });
    svg.addEventListener('click', event => {
        if (suppressClick) { suppressClick = false; return; }
        if (!data.image || mode === 'preview') return;
        if (mode === 'draw') {
            if (event.target.dataset.draft === '0' && draft.length >= 3) { finish(); return; }
            const p = eventPoint(event), last = draft[draft.length - 1];
            if (!last || Math.hypot(last.x - p.x, last.y - p.y) > .03) draft.push(p);
            if (draft.length > 500) { draft.pop(); feedback(__('At most 500 vertices are allowed per area.', 'developermap'), true); }
            renderGeometry(); return;
        }
        if (event.target.dataset.point !== undefined) return;
        if (event.target.dataset.region) {
            if (selected !== event.target.dataset.region || selectedPoint !== null) select(event.target.dataset.region);
        }
        else select(null);
    });
    svg.addEventListener('dblclick', event => {
        event.preventDefault();
        if (mode === 'draw') { finish(); return; }
        const current = region();
        if (!current || !event.target.dataset.region || event.target.dataset.region !== current.id) return;
        const bounds = svg.getBoundingClientRect();
        const nearest = M.nearestEdge(current.points, eventPoint(event), bounds.width / 100, bounds.height / 100);
        if (nearest.distance > 20) { feedback(__('Double-click closer to an edge to add a vertex.', 'developermap')); return; }
        if (current.points.length >= 500) return;
        change(() => current.points.splice(nearest.index + 1, 0, nearest.point));
        selectedPoint = nearest.index + 1; renderGeometry(); feedback(__('Vertex added to the edge. You can drag it.', 'developermap'));
    });
    svg.addEventListener('pointermove', event => {
        if (mode === 'draw') { cursor = eventPoint(event); renderGeometry(); return; }
        if (!drag) return;
        const current = region(); if (!current) return;
        current.points[drag.index] = eventPoint(event); renderGeometry();
    });
    svg.addEventListener('pointerdown', event => {
        if (mode !== 'select' || event.target.dataset.point === undefined || event.button !== 0) return;
        event.preventDefault();
        suppressClick = true;
        selectedPoint = Number(event.target.dataset.point);
        drag = { index: selectedPoint, before: M.clone(data), pointerId: event.pointerId };
        svg.setPointerCapture(event.pointerId); renderGeometry();
    });
    function endDrag(event) {
        if (!drag) return;
        const current = region();
        if (event.type === 'pointercancel' || (current && M.area(current.points) < .00001)) {
            data = drag.before; feedback(__('Move canceled. The outline must enclose an area.', 'developermap')); sync();
        } else commit(drag.before);
        const pointerId = drag.pointerId; drag = null;
        if (svg.hasPointerCapture(pointerId)) svg.releasePointerCapture(pointerId);
        renderGeometry();
    }
    svg.addEventListener('pointerup', endDrag);
    svg.addEventListener('pointercancel', endDrag);
    svg.addEventListener('lostpointercapture', endDrag);
    function deletePoint() {
        const current = region();
        if (!current || selectedPoint === null || current.points.length <= 3) return;
        const next = current.points.filter((_, i) => i !== selectedPoint);
        if (M.area(next) < .00001) { feedback(__('This vertex cannot be removed because the area would have no surface.', 'developermap'), true); return; }
        change(() => { current.points = next; }); selectedPoint = null; renderGeometry();
    }
    $('delete-point').addEventListener('click', deletePoint);
    $('delete-region').addEventListener('click', () => {
        const current = region();
        if (!current || !window.confirm(sprintf(__('Delete area “%s” and its details?', 'developermap'), current.title))) return;
        change(() => { data.regions = data.regions.filter(item => item.id !== selected); }); select(null);
    });
    $('undo').addEventListener('click', () => undo());
    $('redo').addEventListener('click', () => undo(true));
    $('finish').addEventListener('click', finish);
    $('back-point').addEventListener('click', () => { draft.pop(); renderGeometry(); });
    $('cancel').addEventListener('click', () => { draft = []; cursor = null; setMode('select'); });
    $('search').addEventListener('input', renderTable);
    $('zoom').addEventListener('change', () => { renderImage(); requestAnimationFrame(renderGeometry); });
    $('background').addEventListener('load', renderGeometry);
    $('background').addEventListener('error', () => { if (data.image) feedback(__('The image could not be loaded. Check that it still exists in the media library.', 'developermap'), true); });
    new ResizeObserver(() => renderGeometry()).observe($('viewport'));
    [['legend', 'legend']].forEach(([id, key]) => $(id).addEventListener('change', () => {
        change(() => { data.settings[key] = $(id).checked; }); if (mode === 'preview') renderPreview();
    }));
    document.addEventListener('keydown', event => {
        const typing = event.target.matches('input, textarea, select, [contenteditable="true"]');
        if (typing) return;
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'z') { event.preventDefault(); undo(event.shiftKey); }
        else if (event.key === 'Enter' && mode === 'draw') { event.preventDefault(); finish(); }
        else if (event.key === 'Escape' && mode === 'draw') { event.preventDefault(); draft = []; setMode('select'); }
        else if (event.key === 'Delete' && selectedPoint !== null) { event.preventDefault(); deletePoint(); }
    });
    const form = document.getElementById('post');
    if (form) form.addEventListener('submit', event => {
        if (draft.length) {
            event.preventDefault(); feedback(__('Close or cancel the unfinished outline before saving the plan.', 'developermap'), true); return;
        }
        sync(); submitting = true;
    });
    window.addEventListener('beforeunload', event => {
        if ((dirty || draft.length) && !submitting) { event.preventDefault(); event.returnValue = ''; }
    });
    fullRender();
}());
