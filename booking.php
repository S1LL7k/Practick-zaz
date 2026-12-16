<?php
require_once __DIR__ . '/includes/Auth.php';
Auth::requirePageLogin();
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/header.php';

$halls = Database::pdo()->query('SELECT * FROM halls')->fetchAll();
$opts  = Database::pdo()->query('SELECT * FROM options')->fetchAll();
$selectedHall = (int)($_GET['hall'] ?? 0);
?>
<main class="container py-5" style="max-width:640px">
  <h2 class="mb-4">Новая заявка</h2>
  <form id="bookingForm" novalidate>
    <div class="mb-3">
      <label class="form-label">Съёмочный зал</label>
      <select name="hall_id" class="form-select" required>
        <?php foreach ($halls as $h): ?>
          <option value="<?= $h['id'] ?>" <?= $h['id']==$selectedHall?'selected':'' ?>>
            <?= htmlspecialchars($h['title']) ?> — <?= number_format($h['price_hour'],0) ?> ₽/ч
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Дата и время начала</label>
      <input type="datetime-local" name="shoot_date" class="form-control" required
             min="<?= date('Y-m-d\TH:i') ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Доп. опции</label>
      <select name="options[]" class="form-select" multiple>
        <?php foreach ($opts as $o): ?>
          <option value="<?= $o['id'] ?>"><?= htmlspecialchars($o['title']) ?> (+<?= $o['price'] ?> ₽)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Способ оплаты</label>
      <select name="payment" class="form-select" required>
        <option value="office">При очном посещении</option>
        <option value="sbp">Перевод по СБП</option>
      </select>
    </div>
    <div class="alert alert-danger d-none" id="bookingError"></div>
    <button class="btn btn-primary w-100" type="submit">Отправить</button>
  </form>
</main>
<script src="assets/js/booking.js"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>