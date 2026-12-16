<?php require_once __DIR__ . '/includes/header.php'; ?>
<main class="container py-5" style="max-width:640px">
  <h2 class="mb-4">Регистрация</h2>
  <form id="registerForm" novalidate>
    <div class="mb-3">
      <label class="form-label">Логин</label>
      <input name="login" class="form-control" required>
      <div class="invalid-feedback" data-for="login"></div>
    </div>
    <div class="mb-3">
      <label class="form-label">Пароль</label>
      <input name="password" type="password" class="form-control" required>
      <div class="invalid-feedback" data-for="password"></div>
    </div>
    <div class="mb-3">
      <label class="form-label">ФИО</label>
      <input name="full_name" class="form-control" required>
      <div class="invalid-feedback" data-for="full_name"></div>
    </div>
    <div class="mb-3">
      <label class="form-label">Телефон</label>
      <input name="phone" class="form-control" placeholder="+7(999)123-45-67" required>
      <div class="invalid-feedback" data-for="phone"></div>
    </div>
    <div class="mb-3">
      <label class="form-label">Email</label>
      <input name="email" type="email" class="form-control" required>
      <div class="invalid-feedback" data-for="email"></div>
    </div>
    <div class="mb-3 form-check">
      <input type="checkbox" name="consent" class="form-check-input" id="consent">
      <label class="form-check-label" for="consent">
        Я даю согласие на обработку моих персональных данных
        (<a href="consent.php" target="_blank">Согласие на обработку ПДн</a>,
         <a href="privacy.php" target="_blank">Политика обработки ПДн</a>)
      </label>
      <div class="invalid-feedback" data-for="consent"></div>
    </div>
    <button class="btn btn-primary w-100" type="submit">Создать пользователя</button>
  </form>
  <p class="mt-3 text-center">Уже зарегистрированы? <a href="login.php">Войти</a></p>
</main>
<script src="assets/js/auth.js"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>