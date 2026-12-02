(() => {
  'use strict';
  const rows  = [...document.querySelectorAll('tr.issue-row')];
  const q     = document.getElementById('aq');
  const pills = document.getElementById('pills');
  const empty = document.getElementById('aEmpty');
  let status  = '';

  /* animated stat counters */
  document.querySelectorAll('[data-count]').forEach(el => {
    const end = +el.dataset.count, t0 = performance.now(), dur = 700;
    const tick = now => {
      const p = Math.min((now - t0) / dur, 1);
      el.textContent = Math.round(end * (1 - Math.pow(1 - p, 3)));
      if (p < 1) requestAnimationFrame(tick);
    };
    el.textContent = '0';
    requestAnimationFrame(tick);
  });

  /* live search + status pills (each issue = main row + its manage row) */
  function apply() {
    const term = q.value.trim().toLowerCase();
    let shown = 0;
    rows.forEach(r => {
      const ok = (!status || r.dataset.status === status) && (!term || r.dataset.search.includes(term));
      r.classList.toggle('d-none', !ok);
      const m = r.nextElementSibling;
      m.classList.toggle('d-none', !ok);
      if (!ok) m.querySelector('.collapse').classList.remove('show');
      if (ok) shown++;
    });
    empty.classList.toggle('d-none', shown > 0 || rows.length === 0);
  }
  q.addEventListener('input', apply);
  pills.addEventListener('click', e => {
    const b = e.target.closest('[data-f]'); if (!b) return;
    status = b.dataset.f;
    pills.querySelectorAll('button').forEach(x => {
      const on = x === b;
      x.classList.toggle('btn-primary', on);
      x.classList.toggle('btn-outline-secondary', !on);
    });
    apply();
  });

  /* confirm + spinner when saving */
  document.querySelectorAll('.manage-row form').forEach(f => f.addEventListener('submit', () => {
    const b = f.querySelector('button.btn-success');
    b.disabled = true; b.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Saving...';
  }));
})();
