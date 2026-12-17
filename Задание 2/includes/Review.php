<?php
require_once __DIR__ . '/Database.php';

class Review {
    public static function add(int $bookingId, int $rating, string $comment): array {
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT status, user_id FROM bookings WHERE id = ?');
        $st->execute([$bookingId]);
        $b = $st->fetch();
        if (!$b) return ['error' => 'Заявка не найдена'];
        if ($b['status'] !== 'done') return ['error' => 'Отзыв доступен только для завершённых съёмок'];

        $st = $pdo->prepare('SELECT id FROM reviews WHERE booking_id = ?');
        $st->execute([$bookingId]);
        if ($st->fetch()) return ['error' => 'Отзыв уже оставлен'];

        $st = $pdo->prepare('INSERT INTO reviews (booking_id, rating, comment) VALUES (?, ?, ?)');
        $st->execute([$bookingId, $rating, $comment]);
        return ['ok' => true];
    }
}