<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/Schedule.php';
require_once __DIR__ . '/../includes/Notification.php';
require_once __DIR__ . '/../includes/Validator.php';

$u = Auth::requireLogin();
$d = read_json();
$pdo = Database::pdo();
$action = $_GET['action'] ?? '';

if ($action === 'cancel') {
    $st = $pdo->prepare('SELECT * FROM bookings WHERE id = ? AND user_id = ?');
    $st->execute([(int)$d['id'], $u['id']]);
    $b = $st->fetch();
    if (!$b || $b['status'] !== 'new') json_out(['error' => 'Отмена недоступна'], 422);
    $pdo->prepare('UPDATE bookings SET status="cancelled" WHERE id=?')->execute([$b['id']]);
    json_out(['ok' => true]);
}

if ($action === 'reschedule') {
    $st = $pdo->prepare('SELECT * FROM bookings WHERE id = ? AND user_id = ?');
    $st->execute([(int)$d['id'], $u['id']]);
    $b = $st->fetch();
    if (!$b || !in_array($b['status'], ['new','scheduled'])) json_out(['error' => 'Перенос невозможен'], 422);
    if (strtotime($b['shoot_date']) - time() < 86400) json_out(['error' => 'Не позднее чем за 24 часа'], 422);
    if (!Schedule::isFree((int)$b['hall_id'], $d['date'], (int)$d['duration'], (int)$b['id']))
        json_out(['error' => 'Время занято'], 422);
    $end = (new DateTime($d['date']))->modify("+{$d['duration']} hours")->format('Y-m-d H:i:s');
    $pdo->prepare('UPDATE bookings SET shoot_date=?, end_date=?, duration_hours=? WHERE id=?')
        ->execute([$d['date'], $end, (int)$d['duration'], $b['id']]);
    json_out(['ok' => true]);
}

if ($action === 'profile') {
    $errs = [];
    if (!empty($d['phone']) && !Validator::phone($d['phone'])) $errs['phone'] = 'Неверный телефон';
    if (!empty($d['email']) && !Validator::email($d['email'])) $errs['email'] = 'Неверный email';
    if (!empty($d['password']) && strlen($d['password']) < 8) $errs['password'] = 'Минимум 8 символов';
    if ($errs) json_out(['errors' => $errs], 422);

    $fields = []; $params = [];
    if (!empty($d['phone'])) { $fields[] = 'phone = ?'; $params[] = $d['phone']; }
    if (!empty($d['email'])) { $fields[] = 'email = ?'; $params[] = $d['email']; }
    if (!empty($d['password'])) { $fields[] = 'password_hash = ?'; $params[] = password_hash($d['password'], PASSWORD_DEFAULT); }
    if (!$fields) json_out(['ok' => true]);
    $params[] = $u['id'];
    $pdo->prepare('UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($params);
    json_out(['ok' => true]);
}