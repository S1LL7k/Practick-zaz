<?php
require_once __DIR__ . '/includes/Auth.php';
Auth::requirePageLogin();
require_once __DIR__ . '/includes/header.php';
?>
<main class="container py-5">
  <h2 class="mb-4">Личный кабинет</h2>
  <div id="bookingsList" class="row g-3"></div>
</main>
<script src="assets/js/cabinet.js"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>