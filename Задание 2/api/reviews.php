<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/Auth.php';

$u = Auth::requireLogin();
$d = read_json();
$pdo = Database::pdo();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $st = $pdo->prepare(
        'SELECT r.*, b.id AS booking_id, h.title AS hall_title
         FROM reviews r JOIN bookings b ON b.id = r.booking_id
         JOIN halls h ON h.id = b.hall_id
         WHERE b.user_id = ? ORDER BY r.created_at DESC'
    );
    $st->execute([$u['id']]);
    json_out(['items' => $st->fetchAll()]);
}

if ($method === 'POST') {
    $bookingId = (int)($d['booking_id'] ?? 0);
    $st = $pdo->prepare('SELECT status, user_id FROM bookings WHERE id = ?');
    $st->execute([$bookingId]);
    $b = $st->fetch();
    if (!$b || $b['user_id'] != $u['id']) json_out(['error' => 'Заявка не ваша'], 403);
    if ($b['status'] !== 'done') json_out(['error' => 'Отзыв только для завершённых'], 422);
    $pdo->prepare('INSERT INTO reviews (booking_id, rating, comment) VALUES (?, ?, ?)')
        ->execute([$bookingId, (int)$d['rating'], trim($d['comment'] ?? '')]);
    json_out(['ok' => true]);
}

if ($method === 'PUT') {
    $st = $pdo->prepare(
        'SELECT r.id FROM reviews r JOIN bookings b ON b.id = r.booking_id
         WHERE r.id = ? AND b.user_id = ?'
    );
    $st->execute([(int)$d['id'], $u['id']]);
    if (!$st->fetch()) json_out(['error' => 'Отзыв не ваш'], 403);
    $pdo->prepare('UPDATE reviews SET rating = ?, comment = ? WHERE id = ?')
        ->execute([(int)$d['rating'], trim($d['comment'] ?? ''), (int)$d['id']]);
    json_out(['ok' => true]);
}

if ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    $st = $pdo->prepare(
        'SELECT r.id FROM reviews r JOIN bookings b ON b.id = r.booking_id
         WHERE r.id = ? AND b.user_id = ?'
    );
    $st->execute([$id, $u['id']]);
    if (!$st->fetch()) json_out(['error' => 'Отзыв не ваш'], 403);
    $pdo->prepare('DELETE FROM reviews WHERE id = ?')->execute([$id]);
    json_out(['ok' => true]);
}