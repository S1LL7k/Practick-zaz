<?php require_once __DIR__ . '/Auth.php'; $user = Auth::user(); ?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ContentLab — бронирование съёмочных залов</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php">🎬 ContentLab</a>
    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
        <li class="nav-item"><a class="nav-link" href="index.php">Главная</a></li>
        <?php if ($user): ?>
          <li class="nav-item"><a class="nav-link" href="cabinet.php">Личный кабинет</a></li>
          <li class="nav-item"><a class="nav-link" href="booking.php">Новая заявка</a></li>
          <?php if ($user['role'] === 'admin'): ?>
            <li class="nav-item"><a class="nav-link" href="admin.php">Админ-панель</a></li>
          <?php endif; ?>
          <li class="nav-item"><a class="btn btn-outline-light btn-sm" href="logout.php">Выйти</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="login.php">Вход</a></li>
          <li class="nav-item"><a class="btn btn-primary btn-sm" href="register.php">Регистрация</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>