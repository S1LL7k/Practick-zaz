async function loadNotifs() {
  const r = await fetch('api/notifications.php?action=list');
  if (!r.ok) return;
  const d = await r.json();
  const badge = document.getElementById('notifCount');
  if (d.unread > 0) { badge.textContent = d.unread; badge.classList.remove('d-none'); }
  else badge.classList.add('d-none');

  const box = document.getElementById('notifList');
  if (!d.items.length) { box.innerHTML = '<p>Уведомлений нет.</p>'; return; }
  box.innerHTML = d.items.map(n => `
    <div class="border-bottom py-2 ${n.is_read ? 'text-muted' : ''}">
      <strong>${n.title}</strong><br><small>${new Date(n.created_at).toLocaleString('ru')}</small>
      <p class="mb-0">${n.message}</p>
    </div>`).join('');

  fetch('api/notifications.php?action=read', {
    method:'POST', headers:{'Content-Type':'application/json'},
    body: JSON.stringify({})
  });
}

document.getElementById('notifBell')?.addEventListener('click', loadNotifs);
loadNotifs();