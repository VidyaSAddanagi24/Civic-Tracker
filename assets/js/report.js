(() => {
  'use strict';
  const el    = document.getElementById('pickMap');
  const latIn = document.getElementById('latitude');
  const lngIn = document.getElementById('longitude');
  const txt   = document.getElementById('coordText');
  const form  = document.getElementById('reportForm');

  /* ---- map pin drop ---- */
  const hasPin = latIn.value !== '' && lngIn.value !== '';
  const start  = hasPin ? [+latIn.value, +lngIn.value] : [+el.dataset.lat, +el.dataset.lng];
  const map = L.map(el).setView(start, hasPin ? 16 : 13);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19, attribution: '&copy; OpenStreetMap contributors'
  }).addTo(map);

  let marker = null;
  function setPin(lat, lng) {
    latIn.value = lat.toFixed(7);
    lngIn.value = lng.toFixed(7);
    txt.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i> Pin placed: ' + lat.toFixed(5) + ', ' + lng.toFixed(5);
    if (marker) marker.setLatLng([lat, lng]); else marker = L.marker([lat, lng], { draggable: true }).addTo(map)
      .on('dragend', e => { const p = e.target.getLatLng(); setPin(p.lat, p.lng); });   // drag to fine-tune
  }
  if (hasPin) setPin(+latIn.value, +lngIn.value);
  map.on('click', e => setPin(e.latlng.lat, e.latlng.lng));

  document.getElementById('locateMe').addEventListener('click', () => {
    if (!navigator.geolocation) return toast('Geolocation is not supported by your browser.', 'warning');
    toast('Finding you...', 'info');
    navigator.geolocation.getCurrentPosition(
      p => { setPin(p.coords.latitude, p.coords.longitude); map.setView([p.coords.latitude, p.coords.longitude], 17); },
      () => toast('Could not get your location. Click on the map instead.', 'warning')
    );
  });

  /* ---- live image preview + client-side checks (server still re-validates) ---- */
  const file = document.getElementById('image');
  const prev = document.getElementById('imgPreview');
  file.addEventListener('change', () => {
    const f = file.files[0];
    if (!f) { prev.classList.add('d-none'); return; }
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(f.type)) {
      toast('Only JPG, PNG or WEBP images are allowed.', 'danger'); file.value = ''; prev.classList.add('d-none'); return;
    }
    if (f.size > 2 * 1024 * 1024) {
      toast('Image must be 2MB or smaller.', 'danger'); file.value = ''; prev.classList.add('d-none'); return;
    }
    prev.src = URL.createObjectURL(f);
    prev.classList.remove('d-none');
  });

  /* ---- char counter ---- */
  const desc = document.getElementById('description');
  const cnt  = document.getElementById('descCount');
  const upd  = () => cnt.textContent = desc.value.length;
  desc.addEventListener('input', upd); upd();

  /* ---- submit: need a pin, then show a spinner and block double submits ---- */
  form.addEventListener('submit', e => {
    if (latIn.value === '' || lngIn.value === '') {
      e.preventDefault();
      toast('Click the map to drop a pin first.', 'warning');
      el.classList.remove('shake'); void el.offsetWidth; el.classList.add('shake');
      el.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }
    const b = document.getElementById('submitBtn');
    b.disabled = true;
    b.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Submitting...';
  });
})();
