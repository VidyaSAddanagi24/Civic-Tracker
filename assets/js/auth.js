/* Login / register: show-hide password, strength meter, match check, submit state */
(() => {
    'use strict';

    document.querySelectorAll('[data-toggle-pw]').forEach(btn => btn.addEventListener('click', () => {
        const input = document.getElementById(btn.dataset.togglePw);
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
    }));

    const pw = document.getElementById('password');
    const confirm = document.getElementById('confirm');
    const meter = document.querySelector('.strength span');
    const hint = document.getElementById('pwHint');

    if (pw && meter) {
        pw.addEventListener('input', () => {
            const v = pw.value;
            let score = 0;
            if (v.length >= 8) score++;
            if (v.length >= 12) score++;
            if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
            if (/\d/.test(v)) score++;
            if (/[^A-Za-z0-9]/.test(v)) score++;
            const level = !v ? null : score < 3 ? ['Weak', '#dc2626', 33] : score < 5 ? ['Fair', '#d97706', 66] : ['Strong', '#16a34a', 100];
            meter.style.width = level ? level[2] + '%' : '0';
            meter.style.background = level ? level[1] : 'transparent';
            hint.textContent = level ? 'Password strength: ' + level[0] : 'Use at least 8 characters.';
            checkMatch();
        });
    }

    function checkMatch() {
        if (!confirm || !confirm.value) { if (confirm) confirm.classList.remove('is-valid', 'is-invalid'); return; }
        const ok = confirm.value === pw.value;
        confirm.classList.toggle('is-valid', ok);
        confirm.classList.toggle('is-invalid', !ok);
    }
    if (confirm) confirm.addEventListener('input', checkMatch);

    document.querySelectorAll('form[data-loading]').forEach(f => f.addEventListener('submit', () => {
        const b = f.querySelector('button[type="submit"]');
        b.disabled = true;
        b.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Please wait...';
    }));
})();