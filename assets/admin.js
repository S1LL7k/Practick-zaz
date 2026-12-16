let viewMode = 'table';
let charts = {};

async function loadStats() {
  const r = await fetch('api/admin.php?action=stats');
  const d = await r.json();
  document.getElementById('kpiRow').innerHTML = `
    <div class="col-6 col-md-3"><div class="card kpi"><div class="card-body">
      <div class="text-muted">Всего заявок</div><h3>${d.kpi.total}</h3></div></div></div>
    <div class="col-6 col-md-3"><div class="card kpi"><div class="card-body">
      <div class="text-muted">Новых</div><h3>${d.kpi.new}</h3></div></div></div>
    <div class="col-6 col-md-3"><div class="card kpi"><div class="card-body">
      <div class="text-muted">Сегодня съёмок</div><h3>${d.kpi.today}</h3></div></div></div>
    <div class="col-6 col-md-3"><div class="card kpi"><div class="card-body">
      <div class="text-muted">Оплачено</div><h3>${Number(d.kpi.paid).toLocaleString('ru')} ₽</h3></div></div></div>`;

  drawCharts(d);
}

function drawCharts(d) {
  if (charts.h) charts.h.destroy();
  if (charts.d) charts.d.destroy();
  charts.h = new Chart('chartHalls', {
    type:'pie',
    data:{ labels:d.byHall.map(x=>x.title),
      datasets:[{data:d.byHall.map(x=>x.c), backgroundColor:['#0d6efd','#6f42c1','#fd7e14']}]},
    options:{plugins:{legend:{position:'bottom'}}}
  });
  charts.d = new Chart('chartDays', {
    type:'bar',
    data:{ labels:d.byDay.map(x=>x.d),
      datasets:[{label:'Заявки', data:d.byDay.map(x=>x.c), backgroundColor:'#0d6efd'}]},
    options:{plugins:{legend:{display:false}}}
  });
}

async function loadBookings() {
  const p = new URLSearchParams({action:'list'});
  const s = document.getElementById('filterStatus').value; if (s) p.set('status', s);
  const dd = document.getElementById('filterDate').value; if (dd) p.set('date', dd);
  const q = document.getElementById('filterSearch').value.trim(); if (q) p.set('q', q);

  const r = await fetch('api/admin.php?' + p);
  const d = await r.json();
  const box = document.getElementById('bookingsAdmin');

  if (viewMode === 'table') {
    box.innerHTML = `<table class="table table-hover align-middle">
      <thead><tr><th>ФИО</th><th>Телефон</th><th>Зал</th><th>Дата</th><th>Оплата</th><th>Статус</th></tr></thead>
      <tbody>${d.items.map(b => `<tr>
        <td>${b.full_name}</td><td>${b.phone}</td><td>${b.hall_title}</td>
        <td>${new Date(b.shoot_date).toLocaleString('ru')}</td>
        <td>${b.payment==='office'?'Очно':'СБП'}</td>
        <td>${statusSelect(b)}</td></tr>`).join('')}</tbody></table>`;
  } else {
    box.innerHTML = '<div class="row g-3">' + d.items.map(b => `
      <div class="col-12 col-md-6"><div class="card hover-lift"><div class="card-body">
        <h5>${b.full_name}</h5>
        <p class="mb-1">${b.phone}</p>
        <p class="mb-1">${b.hall_title} — ${new Date(b.shoot_date).toLocaleString('ru')}</p>
        ${statusSelect(b)}
      </div></div></div>`).join('') + '</div>';
  }
  box.querySelectorAll('select').forEach(sel => sel.addEventListener('change', async () => {
    await fetch('api/admin.php?action=status', {
      method:'POST', headers:{'Content-Type':'application/json'},
      body: JSON.stringify({ id:+sel.dataset.id, status:sel.value })
    });
    loadStats(); loadBookings();
  }));
}

const statusMap = { new:'Новая', scheduled:'Съемка назначена', done:'Завершено', cancelled:'Отменено' };
function statusSelect(b) {
  return `<select class="form-select form-select-sm" data-id="${b.id}">
    ${Object.entries(statusMap).map(([k,v]) =>
      `<option value="${k}" ${b.status===k?'selected':''}>${v}</option>`).join('')}
  </select>`;
}

document.getElementById('toggleView').addEventListener('click', e => {
  viewMode = viewMode === 'table' ? 'cards' : 'table';
  e.target.textContent = viewMode === 'table' ? 'Карточки' : 'Таблица';
  loadBookings();
});
['filterStatus','filterDate','filterSearch'].forEach(id =>
  document.getElementById(id).addEventListener('input', loadBookings));

loadStats(); loadBookings();
setInterval(loadStats, 30000);