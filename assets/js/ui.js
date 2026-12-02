/* Shared UI bits: dark mode toggle, toasts, auto-dismissing alerts */
(() => {
  'use strict';
  const root = document.documentElement;
  const btn  = document.getElementById('themeToggle');

  function setTheme(t) {
    root.setAttribute('data-bs-theme', t);
    try { localStorage.setItem('theme', t); } catch (e) {}
    if (btn) btn.innerHTML = t === 'dark' ? '<i class="bi bi-sun"></i>' : '<i class="bi bi-moon-stars"></i>';
  }
  setTheme(root.getAttribute('data-bs-theme') || 'light');
  if (btn) btn.addEventListener('click', () => setTheme(root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark'));

  // window.toast('Saved!', 'success')  ->  success | danger | warning | info | dark
  window.toast = (msg, type = 'dark') => {
    const el = document.createElement('div');
    el.className = 'toast align-items-center border-0 text-bg-' + type;
    el.setAttribute('role', 'alert');
    const row = document.createElement('div'); row.className = 'd-flex';
    const body = document.createElement('div'); body.className = 'toast-body'; body.textContent = msg;
    const x = document.createElement('button'); x.type = 'button'; x.className = 'btn-close btn-close-white me-2 m-auto';
    x.setAttribute('data-bs-dismiss', 'toast');
    row.append(body, x); el.append(row);
    document.getElementById('toasts').append(el);
    el.addEventListener('hidden.bs.toast', () => el.remove());
    new bootstrap.Toast(el, { delay: 2800 }).show();
  };

  document.querySelectorAll('.alert-dismissible').forEach(a =>
    setTimeout(() => bootstrap.Alert.getOrCreateInstance(a).close(), 5000));
})();
