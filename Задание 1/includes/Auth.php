<?php
require_once __DIR__ . '/Database.php';

class Auth {

    public static function start(): void {
        if (session_status() === PHP_SESSION_NONE) session_start();
    }

    public static function user(): ?array {
        self::start();
        if (empty($_SESSION['user_id'])) return null;
        $st = Database::pdo()->prepare(
            'SELECT id, login, full_name, phone, email, role FROM users WHERE id = ?'
        );
        $st->execute([$_SESSION['user_id']]);
        return $st->fetch() ?: null;
    }

    // --- Для API (возвращают JSON и завершают скрипт) ---

    public static function requireLogin(): array {
        $u = self::user();
        if (!$u) {
            http_response_code(401);
            echo json_encode(['error' => 'Требуется авторизация']);
            exit;
        }
        return $u;
    }

    public static function requireAdmin(): array {
        $u = self::requireLogin();
        if ($u['role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Доступ запрещён']);
            exit;
        }
        return $u;
    }

    // --- Для HTML-страниц (делают редирект) ---

    public static function requirePageLogin(): void {
        self::start();
        if (empty($_SESSION['user_id'])) {
            header('Location: login.php');
            exit;
        }
    }

    public static function requirePageAdmin(): void {
        self::requirePageLogin();
        $u = self::user();
        if (!$u || $u['role'] !== 'admin') {
            header('Location: index.php');
            exit;
        }
    }
}