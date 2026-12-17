document.addEventListener('DOMContentLoaded', () => {
  console.log('admin.js loaded');
  let viewMode = 'table';
  let charts = {};

  async function loadStats() {
    const from = document.getElementById('statFrom')?.value || '';
    const to   = document.getElementById('statTo')?.value || '';
    const p = new URLSearchParams({ action: 'stats' });
    if (from) p.set('from', from);
    if (to)   p.set('to', to);

    const r = await fetch('api/admin.php?' + p);
    const d = await r.json();
    if (d.error) { console.error(d.error); return; }

    const kpi = d.kpi || {};
    document.getElementById('kpiRow').innerHTML = `
      <div class="col-6 col-md-4"><div class="card kpi"><div class="card-body">
        <div class="text-muted">Всего заявок</div><h3>${kpi.total ?? 0}</h3></div></div></div>
      <div class="col-6 col-md-4"><div class="card kpi"><div class="card-body">
        <div class="text-muted">Новых</div><h3>${kpi.new ?? 0}</h3></div></div></div>
      <div class="col-6 col-md-4"><div class="card kpi"><div class="card-body">
        <div class="text-muted">Сегодня съёмок</div><h3>${kpi.today ?? 0}</h3></div></div></div>
      <div class="col-6 col-md-4"><div class="card kpi"><div class="card-body">
        <div class="text-muted">Оплачено</div><h3>${Number(kpi.paid ?? 0).toLocaleString('ru')} ₽</h3></div></div></div>
      <div class="col-6 col-md-4"><div class="card kpi"><div class="card-body">
        <div class="text-muted">Загруженность</div><h3>${kpi.load ?? 0}%</h3></div></div></div>
      <div class="col-6 col-md-4"><div class="card kpi"><div class="card-body">
        <div class="text-muted">Топ-сервис</div><h5>${kpi.top_service ?? '—'}</h5></div></div></div>`;

    drawCharts(d);
  }

  function drawCharts(d) {
    if (typeof Chart === 'undefined') { console.error('Chart.js не загружен'); return; }
    if (charts.h) charts.h.destroy();
    if (charts.d) charts.d.destroy();
    if (charts.r) charts.r.destroy();

    charts.h = new Chart('chartHalls', {
      type: 'pie',
      data: {
        labels: (d.byHall || []).map(x => x.title),
        datasets: [{ data: (d.byHall || []).map(x => +x.c), backgroundColor: ['#0d6efd','#6f42c1','#fd7e14'] }]
      },
      options: { plugins: { legend: { position: 'bottom' } } }
    });

    charts.d = new Chart('chartDays', {
      type: 'bar',
      data: {
        labels: (d.byDay || []).map(x => x.d),
        datasets: [{ label: 'Заявки', data: (d.byDay || []).map(x => +x.c), backgroundColor: '#0d6efd' }]
      },
      options: { plugins: { legend: { display: false } } }
    });

    charts.r = new Chart('chartRevenue', {
      type: 'bar',
      data: {
        labels: (d.byMonth || []).map(x => x.m),
        datasets: [{ label: 'Выручка, ₽', data: (d.byMonth || []).map(x => +x.s), backgroundColor: '#198754' }]
      },
      options: { plugins: { legend: { display: false } } }
    });
  }

  async function loadBookings() {
    const p = new URLSearchParams({ action: 'list' });
    const s = document.getElementById('filterStatus')?.value; if (s) p.set('status', s);
    const dd = document.getElementById('filterDate')?.value; if (dd) p.set('date', dd);
    const q = document.getElementById('filterSearch')?.value.trim(); if (q) p.set('q', q);

    const r = await fetch('api/admin.php?' + p);
    const d = await r.json();
    const box = document.getElementById('bookingsAdmin');
    if (!d.items || !d.items.length) { box.innerHTML = '<p class="text-muted">Заявок нет.</p>'; return; }

    if (viewMode === 'table') {
      box.innerHTML = `<table class="table table-hover align-middle">
        <thead><tr><th>ФИО</th><th>Телефон</th><th>Зал</th><th>Дата</th><th>Оплата</th><th>Статус</th></tr></thead>
        <tbody>${d.items.map(b => `<tr>
          <td>${b.full_name}</td><td>${b.phone}</td><td>${b.hall_title}</td>
          <td>${new Date(b.shoot_date).toLocaleString('ru')}</td>
          <td>${b.payment === 'office' ? 'Очно' : 'СБП'}</td>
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
    bindStatusSelects(box);
  }

  function statusSelect(b) {
    const map = { new:'Новая', scheduled:'Съемка назначена', done:'Завершено', cancelled:'Отменено' };
    return `<select class="form-select form-select-sm" data-id="${b.id}">
      ${Object.entries(map).map(([k,v]) =>
        `<option value="${k}" ${b.status === k ? 'selected' : ''}>${v}</option>`).join('')}
    </select>`;
  }

  function bindStatusSelects(container) {
    container.querySelectorAll('select[data-id]').forEach(sel => {
      sel.addEventListener('change', async () => {
        await fetch('api/admin.php?action=status', {
          method: 'POST', headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id: +sel.dataset.id, status: sel.value })
        });
        loadStats(); loadBookings();
      });
    });
  }

  async function loadHalls() {
    const r = await fetch('api/admin.php?action=halls');
    const d = await r.json();
    const box = document.getElementById('hallsAdmin');
    if (!d.items || !d.items.length) { box.innerHTML = '<p class="text-muted">Залов нет.</p>'; return; }
    box.innerHTML = d.items.map(h => `
      <div class="col-md-4"><div class="card h-100"><div class="card-body">
        <h5>${h.title}</h5>
        <p class="small">${h.description || ''}</p>
        <p class="mb-1">Цена: <strong>${h.price_hour} ₽/ч</strong></p>
        <p class="small text-muted">Площадь: ${h.area || '—'} м², потолок: ${h.ceiling || '—'} м</p>
        <button class="btn btn-sm btn-outline-primary" onclick='editHall(${JSON.stringify(h).replace(/'/g, "&#39;")})'>Редактировать</button>
      </div></div></div>`).join('');
  }

  window.editHall = function(h) {
    const title = prompt('Название:', h.title); if (!title) return;
    const price = prompt('Цена за час:', h.price_hour); if (!price) return;
    const desc  = prompt('Описание:', h.description || '') || h.description;
    fetch('api/admin.php?action=halls', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        id: h.id, title, description: desc, price_hour: +price,
        area: h.area, ceiling: h.ceiling, equipment: h.equipment, rules: h.rules, gallery: []
      })
    }).then(() => loadHalls());
  };

  async function loadOptions() {
    const r = await fetch('api/admin.php?action=options');
    const d = await r.json();
    const box = document.getElementById('optionsAdmin');
    if (!d.items || !d.items.length) { box.innerHTML = '<p class="text-muted">Услуг нет.</p>'; return; }
    box.innerHTML = `<table class="table">
      <thead><tr><th>Название</th><th>Категория</th><th>Цена</th><th>Активна</th></tr></thead>
      <tbody>${d.items.map(o => `<tr>
        <td>${o.title}</td><td>${o.category || '—'}</td><td>${o.price} ₽</td>
        <td>${+o.is_active ? 'Да' : 'Нет'}</td></tr>`).join('')}</tbody></table>`;
  }

  async function loadPromo() {
    const r = await fetch('api/admin.php?action=promo');
    const d = await r.json();
    const box = document.getElementById('promoAdmin');
    if (!d.items || !d.items.length) { box.innerHTML = '<p class="text-muted">Промокодов нет.</p>'; return; }
    box.innerHTML = `<table class="table">
      <thead><tr><th>Код</th><th>Тип</th><th>Значение</th><th>До</th><th>Использован</th></tr></thead>
      <tbody>${d.items.map(p => `<tr>
        <td><strong>${p.code}</strong></td>
        <td>${p.discount_type === 'percent' ? '%' : '₽'}</td>
        <td>${p.discount_value}</td>
        <td>${p.valid_to || '—'}</td>
        <td>${p.used_count}/${p.usage_limit || '∞'}</td></tr>`).join('')}</tbody></table>`;
  }

  async function loadReviewsAdmin() {
    const r = await fetch('api/admin.php?action=reviews');
    const d = await r.json();
    const box = document.getElementById('reviewsAdmin');
    if (!d.items || !d.items.length) { box.innerHTML = '<p class="text-muted">Отзывов нет.</p>'; return; }
    box.innerHTML = d.items.map(rev => `
      <div class="col-md-6"><div class="card"><div class="card-body">
        <h5>${rev.full_name} — ${rev.hall_title}</h5>
        <p>⭐ ${rev.rating} — ${rev.comment || ''}</p>
        <span class="badge bg-${+rev.is_approved ? 'success' : 'secondary'}">${+rev.is_approved ? 'Одобрен' : 'На модерации'}</span>
        <div class="mt-2">
          <button class="btn btn-sm btn-success me-1" onclick="approveReview(${rev.id},1)">Одобрить</button>
          <button class="btn btn-sm btn-danger" onclick="approveReview(${rev.id},0)">Скрыть</button>
        </div>
      </div></div></div>`).join('');
  }

  window.approveReview = async function(id, approved) {
    await fetch('api/admin.php?action=reviews', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id, is_approved: approved })
    });
    loadReviewsAdmin();
  };

  // Инициализация
  document.getElementById('toggleView')?.addEventListener('click', e => {
    viewMode = viewMode === 'table' ? 'cards' : 'table';
    e.target.textContent = viewMode === 'table' ? 'Карточки' : 'Таблица';
    loadBookings();
  });
  ['filterStatus','filterDate','filterSearch'].forEach(id =>
    document.getElementById(id)?.addEventListener('input', loadBookings));
  document.getElementById('statApply')?.addEventListener('click', loadStats);

  loadStats();
  loadBookings();
  loadHalls();
  loadOptions();
  loadPromo();
  loadReviewsAdmin();
});