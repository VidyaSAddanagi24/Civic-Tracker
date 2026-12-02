(() => {
  'use strict';

  const rows = [...document.querySelectorAll('tr.issue-row')];
  const q = document.getElementById('aq');
  const pills = document.getElementById('pills');
  const empty = document.getElementById('aEmpty');
  const cards = [...document.querySelectorAll('.stat-card[data-filter]')];
  let status = '';

  /* ---- animated stat counters ---- */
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

  /* ---- search + status filter (pills and stat cards stay in sync) ---- */
  function apply() {
    const term = q.value.trim().toLowerCase();
    let shown = 0;
    rows.forEach(r => {
      const ok = (!status || r.dataset.status === status) && (!term || r.dataset.search.includes(term));
      r.classList.toggle('d-none', !ok);
      if (ok) shown++;
    });
    if (rows.length) {
      empty.classList.toggle('d-none', shown > 0);
      empty.querySelector('div').textContent = 'No matching issues.';
    }
    pills.querySelectorAll('button').forEach(b => {
      const on = b.dataset.f === status;
      b.classList.toggle('btn-primary', on);
      b.classList.toggle('btn-outline-secondary', !on);
    });
    cards.forEach(c => c.classList.toggle('active-filter', c.dataset.filter === status && status !== ''));
  }
  q.addEventListener('input', apply);
  pills.addEventListener('click', e => {
    const b = e.target.closest('[data-f]'); if (!b) return;
    status = b.dataset.f; apply();
  });
  cards.forEach(c => {
    const go = () => { status = (status === c.dataset.filter) ? '' : c.dataset.filter; apply(); };
    c.addEventListener('click', go);
    c.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
  });

  /* ---- manage drawer ---- */
  const drawerEl = document.getElementById('manageDrawer');
  const drawer = bootstrap.Offcanvas.getOrCreateInstance(drawerEl);
  const $ = id => document.getElementById(id);
  const hint = $('dHint'), note = $('dNote');

  function refreshHint() {
    const resolved = drawerEl.querySelector('input[name="status"]:checked');
    hint.classList.toggle('d-none', !(resolved && resolved.value === 'Resolved' && note.value.trim() === ''));
  }

  function openFor(row) {
    const d = row.dataset;
    $('dId').textContent = 'Issue #' + d.id;
    $('dTitle').textContent = d.title;
    $('dDesc').textContent = d.desc;
    $('dIssueId').value = d.id;

    const badges = $('dBadges'); badges.replaceChildren();
    row.querySelectorAll('.badge').forEach(b => badges.append(b.cloneNode(true)));
    const cat = document.createElement('span');
    cat.className = 'badge text-bg-light border'; cat.textContent = row.querySelector('small.text-muted').textContent;
    badges.append(cat);

    const img = $('dImg');
    if (d.img) { img.src = d.img; img.classList.remove('d-none'); } else { img.classList.add('d-none'); }

    const lat = parseFloat(d.lat), lng = parseFloat(d.lng);
    $('dMap').href = (isFinite(lat) && isFinite(lng))
      ? 'https://www.openstreetmap.org/?mlat=' + lat + '&mlon=' + lng + '#map=17/' + lat + '/' + lng : '#';

    drawerEl.querySelectorAll('input[name="status"]').forEach(r => r.checked = (r.value === d.status));
    note.value = d.note || '';
    $('dAfter').value = '';
    const cur = $('dAfterCur');
    if (d.after) { cur.querySelector('img').src = d.after; cur.classList.remove('d-none'); } else { cur.classList.add('d-none'); }
    refreshHint();
    drawer.show();
  }

  rows.forEach(r => r.addEventListener('click', e => {
    if (e.target.closest('a')) return;
    openFor(r);
  }));
  drawerEl.querySelectorAll('input[name="status"]').forEach(r => r.addEventListener('change', refreshHint));
  note.addEventListener('input', refreshHint);

  /* after-photo: quick client-side check (server still re-validates) */
  $('dAfter').addEventListener('change', e => {
    const f = e.target.files[0]; if (!f) return;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(f.type)) { toast('Only JPG, PNG or WEBP images are allowed.', 'danger'); e.target.value = ''; }
    else if (f.size > 2 * 1024 * 1024) { toast('Image must be 2MB or smaller.', 'danger'); e.target.value = ''; }
  });

  /* saving state */
  $('manageForm').addEventListener('submit', () => {
    const b = $('manageForm').querySelector('button[type="submit"]');
    b.disabled = true; b.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Saving...';
  });
})();