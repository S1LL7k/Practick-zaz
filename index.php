<?php require_once __DIR__ . '/includes/header.php'; ?>
<main class="container py-5">
  <section class="hero text-center mb-5 fade-in">
    <h1 class="display-4 fw-bold">Студия ContentLab</h1>
    <p class="lead">Бронируйте профессиональные съёмочные залы онлайн</p>
  </section>

  <div id="hallCarousel" class="carousel slide mb-5" data-bs-ride="carousel">
    <div class="carousel-inner rounded-4 overflow-hidden shadow">
      <?php
      $halls = Database::pdo()->query('SELECT * FROM halls')->fetchAll();
      foreach ($halls as $i => $h): ?>
        <div class="carousel-item <?= $i===0?'active':'' ?>">
          <img src="<?= htmlspecialchars($h['image']) ?>" class="d-block w-100 hall-img" alt="<?= htmlspecialchars($h['title']) ?>">
          <div class="carousel-caption bg-dark bg-opacity-50 rounded p-3">
            <h3><?= htmlspecialchars($h['title']) ?></h3>
            <p><?= htmlspecialchars($h['description']) ?></p>
            <p class="fw-bold"><?= number_format($h['price_hour'],0,' ',' ') ?> ₽ / час</p>
            <a href="booking.php?hall=<?= $h['id'] ?>" class="btn btn-warning">Забронировать</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <button class="carousel-control-prev" data-bs-target="#hallCarousel" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span></button>
    <button class="carousel-control-next" data-bs-target="#hallCarousel" data-bs-slide="next"><span class="carousel-control-next-icon"></span></button>
  </div>

  <section class="row g-4">
    <div class="col-md-4"><div class="card h-100 hover-lift"><div class="card-body"><h5>Профессиональное оборудование</h5><p>Свет, фоны, декорации — всё включено в аренду.</p></div></div></div>
    <div class="col-md-4"><div class="card h-100 hover-lift"><div class="card-body"><h5>Гибкое время</h5><p>Бронируйте с 8:00 до 22:00, включая выходные.</p></div></div></div>
    <div class="col-md-4"><div class="card h-100 hover-lift"><div class="card-body"><h5>Онлайн-оплата</h5><p>СБП или наличными на месте.</p></div></div></div>
  </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>