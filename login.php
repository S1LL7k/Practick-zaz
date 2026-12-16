<?php require_once __DIR__ . '/includes/header.php'; ?>
<main class="container py-5" style="max-width:480px">
  <h2 class="mb-4">Вход</h2>
  <form id="loginForm" novalidate>
    <div class="mb-3">
      <label class="form-label">Логин</label>
      <input name="login" class="form-control" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Пароль</label>
      <input name="password" type="password" class="form-control" required>
    </div>
    <div class="alert alert-danger d-none" id="loginError"></div>
    <button class="btn btn-primary w-100" type="submit">Войти</button>
  </form>
  <p class="mt-3 text-center">Еще не зарегистрированы? <a href="register.php">Регистрация</a></p>
</main>
<script src="assets/js/auth.js"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>