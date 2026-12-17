<?php
require_once __DIR__ . '/includes/Auth.php';
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/header.php';

$pdo = Database::pdo();
$halls = $pdo->query('SELECT * FROM halls')->fetchAll();

// Одобренные отзывы
$reviews = $pdo->query(
    'SELECT r.*, u.full_name, h.title AS hall_title
     FROM reviews r
     JOIN bookings b ON b.id = r.booking_id
     JOIN users u ON u.id = b.user_id
     JOIN halls h ON h.id = b.hall_id
     WHERE r.is_approved = 1
     ORDER BY r.created_at DESC LIMIT 9'
)->fetchAll();
?>
<main class="container py-5">
  <section class="hero text-center mb-5 fade-in">
    <h1 class="display-4 fw-bold">Студия ContentLab</h1>
    <p class="lead">Бронируйте профессиональные съёмочные залы онлайн</p>
  </section>

  <!-- Слайдер -->
  <div id="hallCarousel" class="carousel slide mb-5" data-bs-ride="carousel">
    <div class="carousel-inner rounded-4 overflow-hidden shadow">
      <?php foreach ($halls as $i => $h): ?>
        <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
          <img src="<?= htmlspecialchars($h['image']) ?>" class="d-block w-100 hall-img" alt="<?= htmlspecialchars($h['title']) ?>">
          <div class="carousel-caption bg-dark bg-opacity-50 rounded p-3">
            <h3><?= htmlspecialchars($h['title']) ?></h3>
            <p><?= htmlspecialchars($h['description']) ?></p>
            <p class="fw-bold"><?= number_format($h['price_hour'], 0, ' ', ' ') ?> ₽ / час</p>
            <button class="btn btn-outline-light me-2" data-bs-toggle="modal" data-bs-target="#hallModal<?= $h['id'] ?>">Подробнее</button>
            <a href="booking.php?hall=<?= $h['id'] ?>" class="btn btn-warning">Забронировать</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <button class="carousel-control-prev" data-bs-target="#hallCarousel" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span></button>
    <button class="carousel-control-next" data-bs-target="#hallCarousel" data-bs-slide="next"><span class="carousel-control-next-icon"></span></button>
  </div>

  <!-- Преимущества -->
  <section class="row g-4 mb-5">
    <div class="col-md-4"><div class="card h-100 hover-lift"><div class="card-body"><h5>Профессиональное оборудование</h5><p>Свет, фоны, декорации — всё включено в аренду.</p></div></div></div>
    <div class="col-md-4"><div class="card h-100 hover-lift"><div class="card-body"><h5>Гибкое время</h5><p>Бронируйте с 8:00 до 22:00, включая выходные.</p></div></div></div>
    <div class="col-md-4"><div class="card h-100 hover-lift"><div class="card-body"><h5>Онлайн-оплата</h5><p>СБП или наличными на месте.</p></div></div></div>
  </section>

  <!-- Отзывы -->
  <section class="mb-5">
    <h2 class="mb-4">Отзывы клиентов</h2>
    <?php if (!$reviews): ?>
      <p class="text-muted">Пока нет одобренных отзывов.</p>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($reviews as $rev): ?>
          <div class="col-md-4">
            <div class="card h-100 hover-lift">
              <div class="card-body">
                <div class="mb-2"><?= str_repeat('⭐', (int)$rev['rating']) ?></div>
                <p class="mb-2"><?= htmlspecialchars($rev['comment'] ?? '') ?></p>
                <p class="small text-muted mb-0"><?= htmlspecialchars($rev['full_name']) ?> — <?= htmlspecialchars($rev['hall_title']) ?></p>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</main>

<!-- Модальные окна залов -->
<?php foreach ($halls as $h): ?>
  <div class="modal fade" id="hallModal<?= $h['id'] ?>" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"><?= htmlspecialchars($h['title']) ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <img src="<?= htmlspecialchars($h['image']) ?>" class="img-fluid rounded mb-3" alt="">
          <p><?= htmlspecialchars($h['description']) ?></p>
          <ul class="list-unstyled">
            <li><strong>Цена:</strong> <?= number_format($h['price_hour'], 0, ' ', ' ') ?> ₽/час</li>
            <li><strong>Площадь:</strong> <?= (int)($h['area'] ?? 0) ?> м²</li>
            <li><strong>Потолок:</strong> <?= htmlspecialchars($h['ceiling'] ?? '—') ?> м</li>
            <li><strong>Оборудование:</strong> <?= htmlspecialchars($h['equipment'] ?? '—') ?></li>
            <li><strong>Правила:</strong> <?= htmlspecialchars($h['rules'] ?? '—') ?></li>
          </ul>
        </div>
        <div class="modal-footer">
          <a href="booking.php?hall=<?= $h['id'] ?>" class="btn btn-warning">Забронировать</a>
        </div>
      </div>
    </div>
  </div>
<?php endforeach; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>