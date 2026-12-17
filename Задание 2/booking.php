<?php
require_once __DIR__ . '/includes/Auth.php';
Auth::requirePageLogin();
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/header.php';

$halls = Database::pdo()->query('SELECT * FROM halls')->fetchAll();
$opts  = Database::pdo()->query('SELECT * FROM options WHERE is_active = 1')->fetchAll();
$selectedHall = (int)($_GET['hall'] ?? 0);
?>
<main class="container py-5" style="max-width:760px">
  <h2 class="mb-4">Новая заявка</h2>
  <form id="bookingForm" novalidate>
    <div class="mb-3">
      <label class="form-label">Съёмочный зал</label>
      <select name="hall_id" id="hallSelect" class="form-select" required>
        <?php foreach ($halls as $h): ?>
          <option value="<?= $h['id'] ?>" <?= $h['id']==$selectedHall?'selected':'' ?>>
            <?= htmlspecialchars($h['title']) ?> — <?= number_format($h['price_hour'],0) ?> ₽/ч
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="mb-3">
      <label class="form-label">Дата и время начала</label>
      <input type="datetime-local" name="shoot_date" id="shootDate" class="form-control" required
             min="<?= date('Y-m-d\TH:i') ?>">
    </div>

    <div class="mb-3">
      <label class="form-label">Длительность (часов): <strong id="durLabel">1</strong></label>
      <input type="range" name="duration" id="duration" class="form-range" min="1" max="12" value="1">
    </div>

    <div class="mb-3">
      <label class="form-label">Доп. опции</label>
      <select name="options[]" id="optionsSelect" class="form-select" multiple>
        <?php foreach ($opts as $o): ?>
          <option value="<?= $o['id'] ?>"><?= htmlspecialchars($o['title']) ?> (+<?= $o['price'] ?> ₽/ч)</option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="mb-3">
      <label class="form-label">Промокод (необязательно)</label>
      <input type="text" name="promo" id="promoInput" class="form-control" placeholder="WELCOME10">
    </div>

    <div class="mb-3">
      <label class="form-label">Способ оплаты</label>
      <select name="payment" id="paymentSelect" class="form-select" required>
        <option value="office">При очном посещении</option>
        <option value="sbp">Перевод по СБП</option>
      </select>
    </div>

    <div class="alert alert-info" id="priceBox">
      Итоговая стоимость: <strong id="totalPrice">—</strong> ₽
    </div>

    <div class="alert alert-danger d-none" id="bookingError"></div>
    <button class="btn btn-primary w-100" type="submit">Отправить</button>
  </form>
<h4 class="mt-5">Занятость выбранного зала (ближайшие 14 дней)</h4>
<div id="busyGrid" class="table-responsive">
  <p class="text-muted">Выберите зал и дату, чтобы увидеть занятые слоты.</p>
</div>
</main>

<script src="assets/js/booking.js?v=3"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>