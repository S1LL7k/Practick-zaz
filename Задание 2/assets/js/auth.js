const regForm = document.getElementById('registerForm');
if (regForm) {
  regForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(regForm);
    const payload = Object.fromEntries(fd);
    payload.consent = regForm.consent.checked;
    regForm.querySelectorAll('.invalid-feedback').forEach(el => { el.textContent=''; el.parentElement.querySelector('input')?.classList.remove('is-invalid'); });

    const res = await fetch('api/auth.php?action=register', {
      method: 'POST', headers: {'Content-Type':'application/json'},
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (data.errors) {
      for (const [k,v] of Object.entries(data.errors)) {
        const fb = regForm.querySelector(`[data-for="${k}"]`);
        if (fb) { fb.textContent = v; fb.previousElementSibling?.classList.add('is-invalid'); }
      }
      return;
    }
    if (data.ok) location.href = 'login.php';
  });
}

const loginForm = document.getElementById('loginForm');
if (loginForm) {
  loginForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(loginForm);
    const res = await fetch('api/auth.php?action=login', {
      method: 'POST', headers: {'Content-Type':'application/json'},
      body: JSON.stringify(Object.fromEntries(fd))
    });
    const data = await res.json();
    const box = document.getElementById('loginError');
    if (data.errors) {
      box.textContent = Object.values(data.errors).join(', ');
      box.classList.remove('d-none');
      loginForm.querySelectorAll('input').forEach(i=>i.classList.add('is-invalid'));
    } else {
      location.href = data.role === 'admin' ? 'admin.php' : 'cabinet.php';
    }
  });
}