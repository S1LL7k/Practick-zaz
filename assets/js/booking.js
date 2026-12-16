const bf = document.getElementById('bookingForm');
bf.addEventListener('submit', async (e) => {
  e.preventDefault();
  const data = {
    hall_id: +bf.hall_id.value,
    shoot_date: bf.shoot_date.value,
    payment: bf.payment.value,
    options: [...bf['options[]'].selectedOptions].map(o => +o.value),
  };
  const res = await fetch('api/bookings.php', {
    method: 'POST', headers: {'Content-Type':'application/json'},
    body: JSON.stringify(data)
  });
  const r = await res.json();
  const err = document.getElementById('bookingError');
  if (r.error) { err.textContent = r.error; err.classList.remove('d-none'); }
  else location.href = 'cabinet.php';
});