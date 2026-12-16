<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/Review.php';

$user = Auth::requireLogin();
$d = read_json();
$bookingId = (int)($d['booking_id'] ?? 0);
$rating = (int)($d['rating'] ?? 0);

// Проверка владельца
$st = Database::pdo()->prepare('SELECT user_id FROM bookings WHERE id = ?');
$st->execute([$bookingId]);
$b = $st->fetch();
if (!$b || (int)$b['user_id'] !== (int)$user['id']) {
    json_out(['error' => 'Заявка не ваша'], 403);
}
if ($rating < 1 || $rating > 5) json_out(['error' => 'Оценка 1–5'], 422);

$res = Review::add($bookingId, $rating, trim($d['comment'] ?? ''));
if (isset($res['error'])) json_out($res, 422);
json_out($res);