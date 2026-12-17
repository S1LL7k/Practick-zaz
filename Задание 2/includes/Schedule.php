<?php
require_once __DIR__ . '/Database.php';

class Schedule {
    public static function isFree(int $hallId, string $start, int $hours, ?int $excludeBookingId = null): bool {
        $end = (new DateTime($start))->modify("+$hours hours")->format('Y-m-d H:i:s');
        $sql = 'SELECT COUNT(*) FROM bookings
                WHERE hall_id = ? AND status IN ("new","scheduled")
                  AND shoot_date < ? AND end_date > ?';
        $params = [$hallId, $end, $start];
        if ($excludeBookingId) { $sql .= ' AND id != ?'; $params[] = $excludeBookingId; }
        $st = Database::pdo()->prepare($sql);
        $st->execute($params);
        return (int)$st->fetchColumn() === 0;
    }

    public static function occupied(int $hallId, string $from, string $to): array {
        $st = Database::pdo()->prepare(
            'SELECT shoot_date, end_date, status FROM bookings
             WHERE hall_id = ? AND status IN ("new","scheduled")
               AND shoot_date < ? AND end_date > ?'
        );
        $st->execute([$hallId, $to, $from]);
        return $st->fetchAll();
    }
}