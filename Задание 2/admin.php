<?php
require_once __DIR__ . '/includes/Auth.php';
Auth::requirePageAdmin();
require_once __DIR__ . '/includes/header.php';
?>
<main class="container py-4">
  <h2 class="mb-4">Админ-панель</h2>

  <ul class="nav nav-tabs mb-4" id="adminTabs">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabDashboard">Дашборд</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabBookings">Заявки</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabHalls">Залы</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabOptions">Услуги</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabPromo">Промокоды</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabReviews">Отзывы</button></li>
  </ul>

  <div class="tab-content">
    <div class="tab-pane fade show active" id="tabDashboard">
      <div class="row g-2 mb-3">
        <div class="col-md-3"><input type="date" id="statFrom" class="form-control"></div>
        <div class="col-md-3"><input type="date" id="statTo" class="form-control"></div>
        <div class="col-md-3"><button class="btn btn-primary w-100" id="statApply">Применить</button></div>
      </div>
      <div class="row g-3 mb-4" id="kpiRow"></div>
      <div class="row g-4 mb-4">
        <div class="col-md-6"><canvas id="chartHalls" height="160"></canvas></div>
        <div class="col-md-6"><canvas id="chartDays" height="160"></canvas></div>
      </div>
      <div class="row g-4 mb-4">
        <div class="col-md-12"><canvas id="chartRevenue" height="120"></canvas></div>
      </div>
    </div>

    <div class="tab-pane fade" id="tabBookings">
      <div class="row g-2 mb-3">
        <div class="col-md-3">
          <select id="filterStatus" class="form-select">
            <option value="">Все статусы</option>
            <option value="new">Новая</option>
            <option value="scheduled">Съемка назначена</option>
            <option value="done">Завершено</option>
            <option value="cancelled">Отменено</option>
          </select>
        </div>
        <div class="col-md-3"><input id="filterDate" type="date" class="form-control"></div>
        <div class="col-md-4"><input id="filterSearch" class="form-control" placeholder="ФИО или телефон"></div>
        <div class="col-md-2"><button id="toggleView" class="btn btn-outline-secondary w-100">Карточки</button></div>
      </div>
      <div id="bookingsAdmin" class="table-responsive"></div>
    </div>

    <div class="tab-pane fade" id="tabHalls"><div id="hallsAdmin" class="row g-3"></div></div>
    <div class="tab-pane fade" id="tabOptions"><div id="optionsAdmin" class="table-responsive"></div></div>
    <div class="tab-pane fade" id="tabPromo"><div id="promoAdmin" class="table-responsive"></div></div>
    <div class="tab-pane fade" id="tabReviews"><div id="reviewsAdmin" class="row g-3"></div></div>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="assets/js/admin.js?v=3"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>