<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/Validator.php';

Auth::start();
$action = $_GET['action'] ?? '';
$data = read_json();
$pdo = Database::pdo();

switch ($action) {
case 'register':
    $errors = [];
    if (!Validator::login($data['login'] ?? ''))       $errors['login'] = 'Логин: латиница и цифры, ≥ 6 символов';
    if (!Validator::password($data['password'] ?? '')) $errors['password'] = 'Пароль: минимум 8 символов';
    if (!Validator::fullName($data['full_name'] ?? ''))$errors['full_name'] = 'ФИО: кириллица и пробелы';
    if (!Validator::phone($data['phone'] ?? ''))       $errors['phone'] = 'Телефон: +7(XXX)XXX-XX-XX';
    if (!Validator::email($data['email'] ?? ''))       $errors['email'] = 'Некорректный email';
    if (empty($data['consent']))                       $errors['consent'] = 'Необходимо согласие на обработку ПДн';

    if (!$errors) {
        $st = $pdo->prepare('SELECT id FROM users WHERE login = ?');
        $st->execute([$data['login']]);
        if ($st->fetch()) $errors['login'] = 'Такой логин уже занят';
    }
    if ($errors) json_out(['errors' => $errors], 422);

    $st = $pdo->prepare(
        'INSERT INTO users (login, password_hash, full_name, phone, email)
         VALUES (?, ?, ?, ?, ?)'
    );
    $st->execute([
        $data['login'],
        password_hash($data['password'], PASSWORD_DEFAULT),
        trim($data['full_name']),
        $data['phone'],
        $data['email'],
    ]);
    json_out(['ok' => true]);

case 'login':
    $st = $pdo->prepare('SELECT * FROM users WHERE login = ?');
    $st->execute([$data['login'] ?? '']);
    $u = $st->fetch();
    if (!$u || !password_verify($data['password'] ?? '', $u['password_hash'])) {
        json_out(['errors' => ['credentials' => 'Неверный логин или пароль']], 401);
    }
    $_SESSION['user_id'] = $u['id'];
    json_out(['ok' => true, 'role' => $u['role']]);

case 'logout':
    session_destroy();
    json_out(['ok' => true]);

default:
    json_out(['error' => 'Unknown action'], 400);
}