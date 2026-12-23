(function (root, factory) {
    'use strict';
    const api = factory();
    if (typeof module === 'object' && module.exports) module.exports = api;
    else root.StevedesignDeveloperMapModel = api;
}(typeof window !== 'undefined' ? window : globalThis, function () {
    'use strict';
    const clone = value => JSON.parse(JSON.stringify(value));
    const clamp = value => Math.max(0, Math.min(100, value));
    const point = (x, y) => ({ x: +clamp(x).toFixed(4), y: +clamp(y).toFixed(4) });
    const area = points => Math.abs(points.reduce((sum, a, i) => {
        const b = points[(i + 1) % points.length];
        return sum + a.x * b.y - b.x * a.y;
    }, 0)) / 2;
    function nearestEdge(points, target, width = 1, height = 1) {
        let best = { index: -1, distance: Infinity, point: null };
        points.forEach((a, index) => {
            const b = points[(index + 1) % points.length];
            const dx = (b.x - a.x) * width, dy = (b.y - a.y) * height;
            const length = dx * dx + dy * dy;
            const t = length ? Math.max(0, Math.min(1, (((target.x - a.x) * width) * dx + ((target.y - a.y) * height) * dy) / length)) : 0;
            const projected = point(a.x + t * (b.x - a.x), a.y + t * (b.y - a.y));
            const distance = Math.hypot((target.x - projected.x) * width, (target.y - projected.y) * height);
            if (distance < best.distance) best = { index, distance, point: projected };
        });
        return best;
    }
    function region(points, number, title) {
        const id = typeof crypto !== 'undefined' && crypto.randomUUID ? crypto.randomUUID() : 'r-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2);
        return { id, title: title || String(number), code: '', status: 'available', price: '', home_area: '', garden_area: '', garage: '', description: '', points: clone(points) };
    }
    class History {
        constructor(limit = 60) { this.limit = limit; this.past = []; this.future = []; }
        push(before) { this.past.push(clone(before)); if (this.past.length > this.limit) this.past.shift(); this.future = []; }
        undo(current) { if (!this.past.length) return null; this.future.push(clone(current)); return this.past.pop(); }
        redo(current) { if (!this.future.length) return null; this.past.push(clone(current)); return this.future.pop(); }
    }
    return { clone, point, area, nearestEdge, region, History };
}));
