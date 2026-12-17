<?php
require_once __DIR__ . '/Database.php';

class PromoCode {
    public static function find(string $code): ?array {
        $st = Database::pdo()->prepare(
            'SELECT * FROM promo_codes WHERE code = ? AND is_active = 1
             AND (valid_from IS NULL OR valid_from <= CURDATE())
             AND (valid_to IS NULL OR valid_to >= CURDATE())
             AND (usage_limit IS NULL OR used_count < usage_limit)'
        );
        $st->execute([strtoupper(trim($code))]);
        return $st->fetch() ?: null;
    }
    public static function increment(int $id): void {
        Database::pdo()->prepare('UPDATE promo_codes SET used_count = used_count + 1 WHERE id = ?')->execute([$id]);
    }
}