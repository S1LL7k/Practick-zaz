<?php
require_once __DIR__ . '/Database.php';

class Notification {
    public static function create(int $userId, string $title, string $message, ?string $link = null): void {
        $st = Database::pdo()->prepare(
            'INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)'
        );
        $st->execute([$userId, $title, $message, $link]);
    }
    public static function forUser(int $userId): array {
        $st = Database::pdo()->prepare(
            'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 30'
        );
        $st->execute([$userId]);
        return $st->fetchAll();
    }
    public static function unreadCount(int $userId): int {
        $st = Database::pdo()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $st->execute([$userId]);
        return (int)$st->fetchColumn();
    }
    public static function markRead(int $userId, ?int $id = null): void {
        if ($id) {
            $st = Database::pdo()->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
            $st->execute([$id, $userId]);
        } else {
            $st = Database::pdo()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
            $st->execute([$userId]);
        }
    }
}