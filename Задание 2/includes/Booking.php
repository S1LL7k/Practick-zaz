<?php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/PriceCalculator.php';
require_once __DIR__ . '/Schedule.php';
require_once __DIR__ . '/PromoCode.php';
require_once __DIR__ . '/Notification.php';

class Booking {
    public static function create(int $userId, int $hallId, string $date, int $duration,
                                   string $payment, array $optionIds, ?string $promo = null): array {
        $pdo = Database::pdo();

        if (!Schedule::isFree($hallId, $date, $duration)) {
            return ['error' => 'Выбранное время уже занято'];
        }

        $st = $pdo->prepare('SELECT * FROM halls WHERE id = ?');
        $st->execute([$hallId]);
        $hall = $st->fetch();
        if (!$hall) return ['error' => 'Зал не найден'];

        $opts = [];
        if ($optionIds) {
            $in = implode(',', array_fill(0, count($optionIds), '?'));
            $st = $pdo->prepare("SELECT * FROM options WHERE id IN ($in)");
            $st->execute($optionIds);
            $opts = $st->fetchAll();
        }
        $promoRow = $promo ? PromoCode::find($promo) : null;
        $calc = PriceCalculator::calc($hall, $date, $duration, $opts, $promoRow);

        $end = (new DateTime($date))->modify("+$duration hours")->format('Y-m-d H:i:s');

        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare(
                'INSERT INTO bookings (user_id, hall_id, shoot_date, duration_hours, end_date, payment,
                    options_json, total_price, base_price, discount, promo_code_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $st->execute([
                $userId, $hallId, $date, $duration, $end, $payment,
                json_encode($opts, JSON_UNESCAPED_UNICODE),
                $calc['total'], $calc['base'], $calc['discount'], $promoRow['id'] ?? null
            ]);
            $bookingId = (int)$pdo->lastInsertId();

            $pdo->prepare('INSERT INTO payments (booking_id, amount, method) VALUES (?, ?, ?)')
                ->execute([$bookingId, $calc['total'], $payment]);

            if ($promoRow) PromoCode::increment($promoRow['id']);

            Notification::create($userId, 'Заявка создана',
                "Ваша заявка #$bookingId принята и ожидает подтверждения.", 'cabinet.php');

            $pdo->commit();
            return ['id' => $bookingId, 'calc' => $calc];
        } catch (Throwable $e) {
            $pdo->rollBack();
            return ['error' => 'Ошибка сохранения: ' . $e->getMessage()];
        }
    }
}