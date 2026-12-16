const statusMap = { new:'Новая', scheduled:'Съемка назначена', done:'Завершено', cancelled:'Отменено' };
const cardColor = { new:'secondary', scheduled:'info', done:'success', cancelled:'danger' };

async function loadBookings() {
  const r = await fetch('api/bookings.php');
  const d = await r.json();
  const box = document.getElementById('bookingsList');
  box.innerHTML = d.items.length ? '' : '<p>Пока заявок нет.</p>';
  for (const b of d.items) {
    const card = document.createElement('div');
    card.className = 'col-md-6 fade-in';
    card.innerHTML = `
      <div class="card h-100 hover-lift">
        <div class="card-body">
          <h5>${b.hall_title}</h5>
          <p class="mb-1">${new Date(b.shoot_date).toLocaleString('ru')}</p>
          <span class="badge bg-${cardColor[b.status]}">${statusMap[b.status]}</span>
          <p class="fw-bold mt-2">${Number(b.total_price)} ₽</p>
          ${b.status === 'done' && !b.rating ? `
            <button class="btn btn-sm btn-outline-primary" onclick="openReview(${b.id})">Оставить отзыв</button>` : ''}
          ${b.rating ? `<p>⭐ ${b.rating} — ${b.comment||''}</p>` : ''}
        </div>
      </div>`;
    box.appendChild(card);
  }
}

function openReview(id) {
  const rating = prompt('Оценка (1-5):');
  const comment = prompt('Комментарий:');
  if (!rating) return;
  fetch('api/reviews.php', {
    method: 'POST', headers: {'Content-Type':'application/json'},
    body: JSON.stringify({ booking_id: id, rating: +rating, comment })
  }).then(r=>r.json()).then(r => {
    if (r.error) alert(r.error); else loadBookings();
  });
}
loadBookings();