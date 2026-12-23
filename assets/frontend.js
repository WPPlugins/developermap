(function () {
    'use strict';
    const { __, _n, sprintf } = window.wp.i18n;
    const NS = 'http://www.w3.org/2000/svg';
    const instances = new WeakMap();
    function node(tag, className, text) {
        const el = document.createElement(tag);
        if (className) el.className = className;
        if (text !== undefined) el.textContent = text;
        return el;
    }
    function safeURL(value) {
        try { const url = new URL(value); return ['https:', 'http:'].includes(url.protocol) ? url.href : ''; }
        catch (_) { return ''; }
    }
    function mount(root, data) {
        if (instances.has(root)) instances.get(root).abort();
        const controller = new AbortController();
        instances.set(root, controller);
        const on = (el, type, callback) => el.addEventListener(type, callback, { signal: controller.signal });
        root.replaceChildren();
        root.classList.add('pl-map');
        if (!data.image || !safeURL(data.image.url)) return;
        const settings = data.settings || {};
        const canvas = node('div', 'pl-public-canvas');
        const image = node('img', 'pl-public-image');
        image.src = safeURL(data.image.url);
        image.alt = data.image.alt || data.title || __('Development plan', 'developermap');
        image.width = data.image.width;
        image.height = data.image.height;
        image.draggable = false;
        canvas.append(image);
        const svg = document.createElementNS(NS, 'svg');
        svg.setAttribute('viewBox', '0 0 100 100');
        svg.setAttribute('preserveAspectRatio', 'none');
        svg.setAttribute('role', 'group');
        svg.setAttribute('aria-label', data.title || __('Interactive property plan', 'developermap'));
        svg.classList.add('pl-public-svg');
        canvas.append(svg);
        const tooltip = node('div', 'pl-tooltip');
        tooltip.hidden = true;
        tooltip.setAttribute('role', 'region');
        tooltip.setAttribute('aria-label', __('Property information', 'developermap'));
        let active = null, pinned = false, timer, touchFocus = false;
        function hide() {
            clearTimeout(timer);
            tooltip.hidden = true;
            tooltip.classList.remove('pl-pinned');
            if (active) active.classList.remove('pl-active');
            active = null; pinned = false;
        }
        function place(clientX, clientY) {
            if (pinned) return;
            const bounds = root.getBoundingClientRect();
            const box = tooltip.getBoundingClientRect();
            let x = clientX - bounds.left + 16;
            let y = clientY - bounds.top + 16;
            if (x + box.width > bounds.width - 8) x = clientX - bounds.left - box.width - 16;
            if (y + box.height > bounds.height - 8) y = clientY - bounds.top - box.height - 16;
            tooltip.style.left = Math.max(8, Math.min(x, bounds.width - box.width - 8)) + 'px';
            tooltip.style.top = Math.max(8, y) + 'px';
        }
        function show(region, shape, event, pin = false) {
            clearTimeout(timer);
            if (pinned && !pin) return;
            if (active) active.classList.remove('pl-active');
            active = shape; shape.classList.add('pl-active');
            pinned = pin;
            tooltip.classList.toggle('pl-pinned', pin);
            tooltip.replaceChildren();
            const close = node('button', 'pl-tooltip-close', '×');
            close.type = 'button'; close.setAttribute('aria-label', __('Close information', 'developermap'));
            on(close, 'click', hide); tooltip.append(close);
            const status = data.statuses[region.status];
            tooltip.append(node('strong', 'pl-tooltip-title', region.title));
            if (region.code) tooltip.append(node('span', 'pl-tooltip-code', region.code));
            function row(label, value) {
                if (!value) return;
                const line = node('div', 'pl-tooltip-row');
                line.append(node('span', '', label), node('strong', '', value));
                tooltip.append(line);
            }
            row(__('House / unit area:', 'developermap'), region.home_area ? region.home_area + ' m²' : '');
            row(__('Garden area:', 'developermap'), region.garden_area ? region.garden_area + ' m²' : '');
            row(__('Garage:', 'developermap'), region.garage);
            row(__('Status:', 'developermap'), status.label);
            row(__('Price:', 'developermap'), region.price);
            if (region.description) tooltip.append(node('p', 'pl-tooltip-description', region.description));
            tooltip.hidden = false;
            if (pin) { tooltip.style.left = ''; tooltip.style.top = ''; }
            else place(event.clientX, event.clientY);
        }
        (data.regions || []).forEach(region => {
            const status = data.statuses[region.status];
            if (!status || !Array.isArray(region.points) || region.points.length < 3) return;
            const polygon = document.createElementNS(NS, 'polygon');
            polygon.setAttribute('points', region.points.map(p => p.x + ',' + p.y).join(' '));
            polygon.setAttribute('fill', status.color);
            polygon.setAttribute('fill-opacity', status.opacity);
            polygon.setAttribute('stroke', status.color);
            polygon.setAttribute('stroke-opacity', Math.min(0.8, status.opacity + 0.12));
            polygon.setAttribute('vector-effect', 'non-scaling-stroke');
            polygon.classList.add('pl-public-region');
            polygon.setAttribute('role', 'button');
            polygon.setAttribute('aria-label', region.title + ', ' + status.label + __(', information', 'developermap'));
            svg.append(polygon);
            const target = polygon;
            target.setAttribute('tabindex', '0');
            on(target, 'pointerdown', event => { touchFocus = event.pointerType === 'touch'; });
            on(target, 'pointerenter', event => { if (event.pointerType !== 'touch') show(region, polygon, event); });
            on(target, 'pointermove', event => { if (!pinned && active === polygon && event.pointerType !== 'touch') place(event.clientX, event.clientY); });
            on(target, 'pointerleave', () => { if (!pinned) timer = setTimeout(hide, 160); });
            on(target, 'focus', () => {
                if (touchFocus) return;
                const bounds = polygon.getBoundingClientRect();
                show(region, polygon, { clientX: bounds.left + bounds.width / 2, clientY: bounds.top + bounds.height / 2 });
            });
            on(target, 'click', event => { event.preventDefault(); show(region, polygon, event, true); });
            on(target, 'keydown', event => {
                if (event.key === ' ' || event.key === 'Enter') { event.preventDefault(); show(region, polygon, event, true); }
            });
        });
        root.append(canvas, tooltip);
        if (settings.legend) {
            const legend = node('div', 'pl-legend');
            legend.setAttribute('aria-label', __('Status legend', 'developermap'));
            Object.values(data.statuses).forEach(status => {
                const item = node('span', 'pl-legend-item');
                const dot = node('i', 'pl-legend-dot');
                dot.style.backgroundColor = status.color;
                dot.setAttribute('aria-hidden', 'true');
                item.append(dot, document.createTextNode(status.label)); legend.append(item);
            });
            root.append(legend);
        }
        on(tooltip, 'pointerenter', () => clearTimeout(timer));
        on(tooltip, 'pointerleave', () => { if (!pinned) timer = setTimeout(hide, 160); });
        on(root, 'focusout', event => { if (!root.contains(event.relatedTarget)) hide(); });
        on(document, 'pointerdown', event => { if (!root.contains(event.target)) hide(); });
        on(document, 'keydown', event => { touchFocus = false; if (event.key === 'Escape') hide(); });
        on(canvas, 'click', event => { if (event.target === svg || event.target === image) hide(); });
    }
    function init(scope = document) {
        const maps = Array.from(scope.querySelectorAll('[data-plan-lokali]'));
        if (scope.matches && scope.matches('[data-plan-lokali]')) maps.unshift(scope);
        maps.forEach(root => {
            const script = root.querySelector('.pl-map-data');
            if (!script) return;
            try { mount(root, JSON.parse(script.textContent)); }
            catch (error) { console.error(__('DeveloperMap: the plan could not be displayed.', 'developermap'), error); }
        });
    }
    window.StevedesignDeveloperMap = { mount, init };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
    else init();
}());
