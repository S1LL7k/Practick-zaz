<?php
require_once __DIR__ . '/Database.php';

class Booking {
    public static function create(int $userId, int $hallId, string $date, string $payment, array $optionIds): array {
        $pdo = Database::pdo();

        // Стоимость зала
        $st = $pdo->prepare('SELECT price_hour FROM halls WHERE id = ?');
        $st->execute([$hallId]);
        $hall = $st->fetch();
        if (!$hall) return ['error' => 'Зал не найден'];

        $total = (float)$hall['price_hour'];
        $opts = [];
        if ($optionIds) {
            $in = implode(',', array_fill(0, count($optionIds), '?'));
            $st = $pdo->prepare("SELECT id, title, price FROM options WHERE id IN ($in)");
            $st->execute($optionIds);
            foreach ($st->fetchAll() as $o) {
                $total += (float)$o['price'];
                $opts[] = $o;
            }
        }

        $st = $pdo->prepare(
            'INSERT INTO bookings (user_id, hall_id, shoot_date, payment, options_json, total_price)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $st->execute([$userId, $hallId, $date, $payment, json_encode($opts, JSON_UNESCAPED_UNICODE), $total]);
        return ['id' => (int)$pdo->lastInsertId()];
    }
}