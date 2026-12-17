<?php
require_once __DIR__ . '/includes/Auth.php';
Auth::requirePageLogin();
require_once __DIR__ . '/includes/header.php';
$u = Auth::user();
?>
<main class="container py-5">
  <h2 class="mb-4">Личный кабинет</h2>

  <ul class="nav nav-tabs mb-4" id="cabinetTabs" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabBookings">Мои заявки</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabReviews">Мои отзывы</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabProfile">Профиль</button></li>
  </ul>

  <div class="tab-content">
    <div class="tab-pane fade show active" id="tabBookings">
      <div id="bookingsList" class="row g-3"></div>
    </div>
    <div class="tab-pane fade" id="tabReviews">
      <div id="reviewsList" class="row g-3"></div>
    </div>
    <div class="tab-pane fade" id="tabProfile">
      <form id="profileForm" class="col-md-6" novalidate>
        <div class="mb-3">
          <label class="form-label">Телефон</label>
          <input name="phone" class="form-control" value="<?= htmlspecialchars($u['phone']) ?>" placeholder="+7(999)123-45-67">
          <div class="invalid-feedback" data-for="phone"></div>
        </div>
        <div class="mb-3">
          <label class="form-label">Email</label>
          <input name="email" class="form-control" value="<?= htmlspecialchars($u['email']) ?>">
          <div class="invalid-feedback" data-for="email"></div>
        </div>
        <div class="mb-3">
          <label class="form-label">Новый пароль (необязательно)</label>
          <input name="password" type="password" class="form-control" minlength="8">
          <div class="invalid-feedback" data-for="password"></div>
        </div>
        <button class="btn btn-primary">Сохранить</button>
        <div class="alert alert-success d-none mt-3" id="profileOk">Профиль обновлён</div>
      </form>
    </div>
  </div>
</main>
<script src="assets/js/cabinet.js"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>