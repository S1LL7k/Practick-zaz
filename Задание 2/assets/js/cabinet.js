const statusMap = { new:'Новая', scheduled:'Съемка назначена', done:'Завершено', cancelled:'Отменено' };
const cardColor = { new:'secondary', scheduled:'info', done:'success', cancelled:'danger' };

async function loadBookings() {
  const r = await fetch('api/bookings.php');
  const d = await r.json();
  const box = document.getElementById('bookingsList');
  box.innerHTML = d.items.length ? '' : '<p>Пока заявок нет.</p>';
  for (const b of d.items) {
    const canCancel = b.status === 'new';
    const canReschedule = (b.status === 'new' || b.status === 'scheduled') &&
      (new Date(b.shoot_date).getTime() - Date.now() > 86400000);
    const canReview = b.status === 'done' && !b.rating;

    const card = document.createElement('div');
    card.className = 'col-md-6 fade-in';
    card.innerHTML = `
      <div class="card h-100 hover-lift">
        <div class="card-body">
          <h5>${b.hall_title}</h5>
          <p class="mb-1">${new Date(b.shoot_date).toLocaleString('ru')} (${b.duration_hours} ч)</p>
          <span class="badge bg-${cardColor[b.status]}">${statusMap[b.status]}</span>
          <p class="fw-bold mt-2">${Number(b.total_price)} ₽</p>
          ${canCancel ? `<button class="btn btn-sm btn-outline-danger me-1" onclick="cancelBooking(${b.id})">Отменить</button>` : ''}
          ${canReschedule ? `<button class="btn btn-sm btn-outline-primary me-1" onclick="rescheduleBooking(${b.id})">Перенести</button>` : ''}
          ${canReview ? `<button class="btn btn-sm btn-outline-success" onclick="openReview(${b.id})">Оставить отзыв</button>` : ''}
          ${b.rating ? `<p class="mt-2 mb-0">⭐ ${b.rating} — ${b.comment || ''}</p>` : ''}
        </div>
      </div>`;
    box.appendChild(card);
  }
}

async function cancelBooking(id) {
  if (!confirm('Отменить заявку?')) return;
  const r = await fetch('api/cabinet.php?action=cancel', {
    method:'POST', headers:{'Content-Type':'application/json'},
    body: JSON.stringify({id})
  });
  const d = await r.json();
  if (d.error) alert(d.error); else loadBookings();
}

async function rescheduleBooking(id) {
  const date = prompt('Новая дата и время (YYYY-MM-DD HH:MM):');
  if (!date) return;
  const duration = prompt('Длительность (часов):', '1');
  if (!duration) return;
  const r = await fetch('api/cabinet.php?action=reschedule', {
    method:'POST', headers:{'Content-Type':'application/json'},
    body: JSON.stringify({id, date, duration: +duration})
  });
  const d = await r.json();
  if (d.error) alert(d.error); else loadBookings();
}

function openReview(id) {
  const rating = prompt('Оценка (1–5):');
  const comment = prompt('Комментарий:');
  if (!rating) return;
  fetch('api/reviews.php', {
    method:'POST', headers:{'Content-Type':'application/json'},
    body: JSON.stringify({booking_id: id, rating: +rating, comment})
  }).then(r=>r.json()).then(d => {
    if (d.error) alert(d.error); else loadBookings();
  });
}

async function loadReviews() {
  const r = await fetch('api/reviews.php');
  const d = await r.json();
  const box = document.getElementById('reviewsList');
  box.innerHTML = d.items.length ? '' : '<p>Отзывов пока нет.</p>';
  for (const rev of d.items) {
    const card = document.createElement('div');
    card.className = 'col-md-6 fade-in';
    card.innerHTML = `
      <div class="card h-100">
        <div class="card-body">
          <h5>${rev.hall_title}</h5>
          <p>⭐ ${rev.rating} — ${rev.comment || ''}</p>
          <p class="small text-muted">${new Date(rev.created_at).toLocaleDateString('ru')}</p>
          <button class="btn btn-sm btn-outline-primary me-1" onclick="editReview(${rev.id}, ${rev.rating}, '${(rev.comment||'').replace(/'/g,"\\'")}')">Редактировать</button>
          <button class="btn btn-sm btn-outline-danger" onclick="deleteReview(${rev.id})">Удалить</button>
        </div>
      </div>`;
    box.appendChild(card);
  }
}

async function editReview(id, oldRating, oldComment) {
  const rating = prompt('Оценка (1–5):', oldRating);
  const comment = prompt('Комментарий:', oldComment);
  if (!rating) return;
  const r = await fetch('api/reviews.php', {
    method:'PUT', headers:{'Content-Type':'application/json'},
    body: JSON.stringify({id, rating: +rating, comment})
  });
  const d = await r.json();
  if (d.error) alert(d.error); else loadReviews();
}

async function deleteReview(id) {
  if (!confirm('Удалить отзыв?')) return;
  const r = await fetch('api/reviews.php?id=' + id, {method:'DELETE'});
  const d = await r.json();
  if (d.error) alert(d.error); else loadReviews();
}

document.getElementById('profileForm')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const f = e.target;
  const payload = Object.fromEntries(new FormData(f));
  const r = await fetch('api/cabinet.php?action=profile', {
    method:'POST', headers:{'Content-Type':'application/json'},
    body: JSON.stringify(payload)
  });
  const d = await r.json();
  if (d.errors) {
    for (const [k,v] of Object.entries(d.errors)) {
      const fb = f.querySelector(`[data-for="${k}"]`);
      if (fb) { fb.textContent = v; fb.parentElement.querySelector('input').classList.add('is-invalid'); }
    }
    return;
  }
  document.getElementById('profileOk').classList.remove('d-none');
});

loadBookings();
loadReviews();