/* Hero overview: live counters (polls api/stats.php) + resolution-rate bar */
(() => {
    'use strict';

    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const bar = document.getElementById('rateBar');
    const rateNum = document.getElementById('rateNum');
    const updated = document.getElementById('heroUpdated');
    const tiles = {};
    document.querySelectorAll('[data-stat]').forEach(t => tiles[t.dataset.stat] = t);

    const shown = { total: 0, progress: 0, resolved: 0, upvotes: 0, rate: 0 };   // values currently on screen
    let lastOk = null;

    /* count from what is on screen to the new value */
    function animate(key, to, apply) {
        const from = shown[key];
        shown[key] = to;
        if (reduce || from === to) { apply(to); return; }
        const t0 = performance.now(), dur = 700;
        const step = now => {
            const p = Math.min((now - t0) / dur, 1);
            apply(Math.round(from + (to - from) * (1 - Math.pow(1 - p, 3))));
            if (p < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    }

    function render(d) {
        ['total', 'progress', 'resolved', 'upvotes'].forEach(key => {
            const num = tiles[key] && tiles[key].querySelector('.num');
            if (num) animate(key, d[key], v => num.textContent = v.toLocaleString());
        });
        bar.style.width = d.rate + '%';
        animate('rate', d.rate, v => rateNum.textContent = v);
    }

    function label() {
        if (!lastOk) return;
        const s = Math.floor((Date.now() - lastOk) / 1000);
        updated.textContent = s < 5 ? 'updated just now' : s < 60 ? 'updated ' + s + 's ago' : 'updated ' + Math.floor(s / 60) + 'm ago';
    }

    async function load() {
        try {
            const res = await fetch('api/stats.php', { headers: { 'Accept': 'application/json' } });
            if (res.status === 401) { location.href = 'login.php'; return; }
            render(await res.json());
            lastOk = Date.now();
            label();
        } catch (e) {
            updated.textContent = 'offline, retrying';
        }
    }

    /* refresh every 20s while the tab is visible, and right after an upvote */
    setInterval(() => { if (!document.hidden) load(); }, 20000);
    setInterval(label, 5000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) load(); });
    document.addEventListener('click', e => { if (e.target.closest('.upvote-btn')) setTimeout(load, 700); });

    load();
})();