(() => {
  'use strict';

  const csrf = document.querySelector('meta[name="csrf"]').content;
  const feed = document.getElementById('feed');
  const mapEl = document.getElementById('map');
  const qIn = document.getElementById('filterQ');
  const catSel = document.getElementById('filterCategory');
  const statSel = document.getElementById('filterStatus');
  const sortSel = document.getElementById('sortBy');
  const countEl = document.getElementById('issueCount');
  const COLORS = { 'Pending': '#d97706', 'In Progress': '#2563eb', 'Resolved': '#16a34a' };

  /* ---------------- map ---------------- */
  const map = L.map(mapEl).setView([+mapEl.dataset.lat, +mapEl.dataset.lng], 12);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19, attribution: '&copy; OpenStreetMap contributors'
  }).addTo(map);
  const pins = L.layerGroup().addTo(map);
  let pinById = {};

  function highlightCard(id) {
    const card = feed.querySelector('[data-card="' + id + '"]');
    if (!card) return;
    card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    card.classList.remove('flash'); void card.offsetWidth; card.classList.add('flash');
  }

  function drawPins(list) {
    pins.clearLayers();
    pinById = {};
    list.forEach(m => {
      const pin = L.circleMarker([m.lat, m.lng], {
        radius: 9, color: '#fff', weight: 2, fillOpacity: .95, fillColor: COLORS[m.status] || '#6c757d'
      });
      // textContent keeps titles from ever injecting HTML
      const box = document.createElement('div');
      const t = document.createElement('strong'); t.textContent = m.title;
      const s = document.createElement('div'); s.textContent = m.category + ' \u00b7 ' + m.status;
      const go = document.createElement('a'); go.href = '#'; go.textContent = 'Jump to card \u2193';
      go.addEventListener('click', e => { e.preventDefault(); highlightCard(m.id); });
      box.append(t, s, go);
      pin.bindPopup(box);
      pin.on('mouseover', () => pin.setStyle({ radius: 12 }));
      pin.on('mouseout', () => pin.setStyle({ radius: 9 }));
      pin.addTo(pins);
      pinById[m.id] = pin;
    });
    if (list.length) {
      map.fitBounds(L.latLngBounds(list.map(m => [m.lat, m.lng])).pad(0.25), { maxZoom: 15 });
    }
  }

  /* ---------------- feed (AJAX search / filter / sort) ---------------- */
  const skeleton = Array.from({ length: 3 }, () =>
    '<div class="col-md-6 col-xl-4"><div class="card h-100 border-0 shadow-sm" aria-hidden="true"><div class="card-body placeholder-glow">' +
    '<span class="placeholder col-4 mb-3"></span><span class="placeholder col-9 mb-2"></span>' +
    '<span class="placeholder col-12"></span><span class="placeholder col-10"></span><span class="placeholder col-6"></span>' +
    '</div></div></div>').join('');
  const empty = '<div class="col-12 text-center text-muted py-5"><i class="bi bi-inbox display-4"></i><p class="mt-2">No issues match your search.</p></div>';
  let reqId = 0;

  async function loadIssues() {
    const mine = ++reqId;                       // ignore stale responses when typing fast
    feed.innerHTML = skeleton;
    const params = new URLSearchParams({
      q: qIn.value.trim(), category: catSel.value, status: statSel.value, sort: sortSel.value
    });
    try {
      const res = await fetch('api/filter_issues.php?' + params, { headers: { 'Accept': 'application/json' } });
      if (res.status === 401) { location.href = 'login.php'; return; }
      const data = await res.json();
      if (mine !== reqId) return;
      feed.innerHTML = data.html || empty;      // html is server-escaped
      feed.querySelectorAll('.issue-card').forEach((c, i) => c.style.animationDelay = Math.min(i, 8) * 60 + 'ms');
      countEl.textContent = data.count;
      drawPins(data.markers);
    } catch (err) {
      feed.innerHTML = '<div class="col-12"><div class="alert alert-danger">Could not load issues. Please refresh.</div></div>';
    }
  }

  let timer;
  qIn.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(loadIssues, 300); });   // debounce
  [catSel, statSel, sortSel].forEach(el => el.addEventListener('change', loadIssues));
  document.getElementById('resetFilters').addEventListener('click', () => {
    qIn.value = ''; catSel.value = ''; statSel.value = ''; sortSel.value = 'new'; loadIssues();
  });

  /* ---------------- details modal ---------------- */
  const modalEl = document.getElementById('issueModal');
  const modal = new bootstrap.Modal(modalEl);
  let modalLoc = null;

  function openDetails(card) {
    document.getElementById('mTitle').textContent = card.dataset.title;
    document.getElementById('mDesc').textContent = card.dataset.desc;
    const badges = document.getElementById('mBadges'); badges.replaceChildren();
    card.querySelectorAll('.badge').forEach(b => badges.append(b.cloneNode(true)));
    const img = card.querySelector('.issue-img'), mImg = document.getElementById('mImg');
    if (img) { mImg.src = img.src; mImg.classList.remove('d-none'); } else { mImg.classList.add('d-none'); }
    const note = document.getElementById('mNote'); note.replaceChildren();
    const upd = card.querySelector('.bg-success-subtle'); if (upd) note.append(upd.cloneNode(true));
    document.getElementById('mMeta').textContent = card.querySelector('small.text-muted').textContent.trim();
    modalLoc = card.querySelector('.locate-btn');
    modal.show();
  }
  document.getElementById('mLocate').addEventListener('click', () => {
    modal.hide();
    if (modalLoc) flyTo(modalLoc);
  });

  function flyTo(loc) {
    map.flyTo([+loc.dataset.lat, +loc.dataset.lng], 16);
    if (pinById[loc.dataset.id]) pinById[loc.dataset.id].openPopup();
    mapEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  /* ---------------- clicks: upvote / locate / open card (delegated) ---------------- */
  feed.addEventListener('click', async ev => {
    const up = ev.target.closest('.upvote-btn');
    if (up) {
      up.disabled = true;
      try {
        const res = await fetch('api/upvote.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': csrf },
          body: new URLSearchParams({ issue_id: up.dataset.id })
        });
        if (res.status === 401) { location.href = 'login.php'; return; }
        const data = await res.json();
        if (!res.ok || !data.success) throw new Error(data.error || 'Could not upvote');
        up.querySelector('.count').textContent = data.count;
        up.classList.toggle('btn-primary', data.voted);
        up.classList.toggle('btn-outline-primary', !data.voted);
        up.classList.remove('bump'); void up.offsetWidth; up.classList.add('bump');
        toast(data.voted ? 'Upvoted!' : 'Upvote removed', data.voted ? 'success' : 'secondary');
      } catch (err) {
        toast(err.message, 'danger');
      } finally {
        up.disabled = false;
      }
      return;
    }

    const loc = ev.target.closest('.locate-btn');
    if (loc) { flyTo(loc); return; }

    const card = ev.target.closest('[data-card]');
    if (card) openDetails(card);
  });

  loadIssues();
})();