document.addEventListener('DOMContentLoaded', () => {
  console.log('booking.js DOM ready');

  const bf       = document.getElementById('bookingForm');
  const hallSel  = document.getElementById('hallSelect');
  const dateInp  = document.getElementById('shootDate');
  const durInp   = document.getElementById('duration');
  const durLabel = document.getElementById('durLabel');
  const optSel   = document.getElementById('optionsSelect');
  const promoInp = document.getElementById('promoInput');
  const paySel   = document.getElementById('paymentSelect');
  const totalEl  = document.getElementById('totalPrice');
  const errBox   = document.getElementById('bookingError');
  const busyGrid = document.getElementById('busyGrid');

  if (!bf || !hallSel || !dateInp || !durInp || !totalEl) {
    console.error('Не найдены элементы формы');
    return;
  }

  // Ползунок длительности
  durInp.addEventListener('input', () => {
    durLabel.textContent = durInp.value;
    recalc();
    loadBusyGrid();
  });

  async function recalc() {
    if (!dateInp.value) { totalEl.textContent = '—'; return; }
    try {
      const payload = {
        hall_id: +hallSel.value,
        date: dateInp.value,
        duration: +durInp.value,
        options: [...optSel.selectedOptions].map(o => +o.value),
        promo: promoInp.value.trim()
      };
      const r = await fetch('api/schedule.php?action=price', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const d = await r.json();
      if (d.error) { totalEl.textContent = '—'; return; }
      totalEl.textContent = d.total;
    } catch (e) {
      console.error('recalc:', e);
    }
  }

  async function loadBusyGrid() {
    if (!busyGrid) return;
    const hallId = +hallSel.value;
    const from = new Date().toISOString().slice(0, 10) + ' 00:00:00';
    const to = new Date(Date.now() + 14 * 86400000).toISOString().slice(0, 10) + ' 23:59:59';
    busyGrid.innerHTML = '<p class="text-muted">Загрузка...</p>';
    try {
      const r = await fetch(`api/schedule.php?action=busy&hall=${hallId}&from=${encodeURIComponent(from)}&to=${encodeURIComponent(to)}`);
      const d = await r.json();
      const busy = d.busy || [];
      if (!busy.length) {
        busyGrid.innerHTML = '<p class="text-success">В ближайшие 14 дней зал полностью свободен.</p>';
        return;
      }
      busyGrid.innerHTML = `<table class="table table-sm table-bordered">
        <thead><tr><th>Дата</th><th>Начало</th><th>Конец</th><th>Статус</th></tr></thead>
        <tbody>${busy.map(s => `<tr>
          <td>${new Date(s.shoot_date).toLocaleDateString('ru')}</td>
          <td>${new Date(s.shoot_date).toLocaleTimeString('ru', {hour:'2-digit', minute:'2-digit'})}</td>
          <td>${new Date(s.end_date).toLocaleTimeString('ru', {hour:'2-digit', minute:'2-digit'})}</td>
          <td>${s.status === 'scheduled' ? '<span class="badge bg-info">Подтверждено</span>' : '<span class="badge bg-secondary">Новая</span>'}</td>
        </tr>`).join('')}</tbody></table>`;
    } catch (e) {
      busyGrid.innerHTML = '<p class="text-danger">Не удалось загрузить занятость.</p>';
    }
  }

  [hallSel, dateInp, optSel, promoInp].forEach(el => el.addEventListener('change', recalc));
  hallSel.addEventListener('change', loadBusyGrid);
  dateInp.addEventListener('input', recalc);

  bf.addEventListener('submit', async (e) => {
    e.preventDefault();
    errBox.classList.add('d-none');
    try {
      const r = await fetch('api/bookings.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          hall_id: +hallSel.value,
          shoot_date: dateInp.value,
          duration: +durInp.value,
          payment: paySel.value,
          options: [...optSel.selectedOptions].map(o => +o.value),
          promo: promoInp.value.trim()
        })
      });
      const d = await r.json();
      if (d.error) {
        errBox.textContent = d.error;
        errBox.classList.remove('d-none');
      } else {
        location.href = 'cabinet.php';
      }
    } catch (e) {
      errBox.textContent = 'Ошибка соединения';
      errBox.classList.remove('d-none');
    }
  });

  if (dateInp.value) recalc();
  loadBusyGrid();
});