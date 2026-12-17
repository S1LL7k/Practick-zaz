<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/Booking.php';

$user = Auth::requireLogin();
$pdo = Database::pdo();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $st = $pdo->prepare(
        'SELECT b.*, h.title AS hall_title, r.rating, r.comment, r.id AS review_id
         FROM bookings b
         JOIN halls h ON h.id = b.hall_id
         LEFT JOIN reviews r ON r.booking_id = b.id
         WHERE b.user_id = ?
         ORDER BY b.created_at DESC'
    );
    $st->execute([$user['id']]);
    json_out(['items' => $st->fetchAll()]);
}

if ($method === 'POST') {
    $d = read_json();
    if (empty($d['hall_id']) || empty($d['shoot_date']) || empty($d['payment'])) {
        json_out(['error' => 'Заполните все поля'], 422);
    }
    if (strtotime($d['shoot_date']) < time()) {
        json_out(['error' => 'Нельзя выбрать прошедшую дату'], 422);
    }
    $duration = max(1, min(12, (int)($d['duration'] ?? 1)));
    $res = Booking::create(
        (int)$user['id'],
        (int)$d['hall_id'],
        $d['shoot_date'],
        $duration,
        $d['payment'],
        $d['options'] ?? [],
        $d['promo'] ?? null
    );
    if (isset($res['error'])) json_out($res, 422);
    json_out($res);
}