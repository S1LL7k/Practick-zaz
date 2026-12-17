<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/Notification.php';

Auth::requireAdmin();
$pdo = Database::pdo();
$action = $_GET['action'] ?? 'list';

// ---------- СТАТИСТИКА ----------
if ($action === 'stats') {
    $from = $_GET['from'] ?? date('Y-m-d', strtotime('-30 days'));
    $to   = $_GET['to']   ?? date('Y-m-d');

    $stmt = $pdo->prepare(
        'SELECT COUNT(*) c, COALESCE(SUM(total_price),0) s FROM bookings
         WHERE DATE(created_at) BETWEEN ? AND ?'
    );
    $stmt->execute([$from, $to]);
    $row = $stmt->fetch();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE status='new' AND DATE(created_at) BETWEEN ? AND ?");
    $stmt->execute([$from, $to]); $new = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE status='scheduled' AND DATE(shoot_date)=CURDATE()");
    $stmt->execute(); $today = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(duration_hours),0) FROM bookings
         WHERE status IN ('new','scheduled') AND DATE(shoot_date) BETWEEN ? AND ?"
    );
    $stmt->execute([$from, $to]); $bookedHours = (float)$stmt->fetchColumn();
    $days = max(1, (new DateTime($from))->diff(new DateTime($to))->days + 1);
    $halls = (int)$pdo->query('SELECT COUNT(*) FROM halls')->fetchColumn();
    $load = min(100, round($bookedHours / ($days * 12 * max(1,$halls)) * 100, 1));

    $byHall = $pdo->prepare(
        'SELECT h.title, COUNT(b.id) c FROM halls h LEFT JOIN bookings b ON b.hall_id = h.id
         AND DATE(b.created_at) BETWEEN ? AND ? GROUP BY h.id'
    );
    $byHall->execute([$from, $to]);

    $byDay = $pdo->prepare(
        'SELECT DAYNAME(created_at) d, COUNT(*) c FROM bookings
         WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY d
         ORDER BY FIELD(d,"Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday")'
    );
    $byDay->execute([$from, $to]);

    $byMonth = $pdo->prepare(
        "SELECT DATE_FORMAT(created_at,'%Y-%m') m, SUM(total_price) s FROM bookings
         WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY m ORDER BY m"
    );
    $byMonth->execute([$from, $to]);

    $topService = '—';
    try {
        $stmt = $pdo->prepare(
            "SELECT o.title FROM bookings b
             JOIN JSON_TABLE(b.options_json, '$[*]' COLUMNS(id INT PATH '$.id')) jt
             JOIN options o ON o.id = jt.id
             WHERE DATE(b.created_at) BETWEEN ? AND ? GROUP BY o.id ORDER BY COUNT(*) DESC LIMIT 1"
        );
        $stmt->execute([$from, $to]);
        $topService = $stmt->fetchColumn() ?: '—';
    } catch (Throwable $e) {}

    json_out([
        'kpi' => [
            'total' => (int)$row['c'], 'new' => $new, 'today' => $today,
            'paid' => (float)$row['s'], 'load' => $load, 'top_service' => $topService
        ],
        'byHall' => $byHall->fetchAll(),
        'byDay' => $byDay->fetchAll(),
        'byMonth' => $byMonth->fetchAll(),
    ]);
}

// ---------- СПИСОК ЗАЯВОК ----------
if ($action === 'list') {
    $where = []; $params = [];
    if (!empty($_GET['status'])) { $where[] = 'b.status = ?'; $params[] = $_GET['status']; }
    if (!empty($_GET['date']))   { $where[] = 'DATE(b.shoot_date) = ?'; $params[] = $_GET['date']; }
    if (!empty($_GET['q'])) {
        $where[] = '(u.full_name LIKE ? OR u.phone LIKE ?)';
        $params[] = "%{$_GET['q']}%"; $params[] = "%{$_GET['q']}%";
    }
    $sql = 'SELECT b.*, u.full_name, u.phone, h.title hall_title FROM bookings b
            JOIN users u ON u.id = b.user_id JOIN halls h ON h.id = b.hall_id'
         . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY b.created_at DESC';
    $st = $pdo->prepare($sql); $st->execute($params);
    json_out(['items' => $st->fetchAll()]);
}

// ---------- СТАТУС + УВЕДОМЛЕНИЕ ----------
if ($action === 'status') {
    $d = read_json();
    $allowed = ['new','scheduled','done','cancelled'];
    if (!in_array($d['status'], $allowed, true)) json_out(['error' => 'Недопустимый статус'], 422);
    $st = $pdo->prepare('SELECT user_id FROM bookings WHERE id = ?');
    $st->execute([(int)$d['id']]);
    $owner = $st->fetchColumn();
    $pdo->prepare('UPDATE bookings SET status = ? WHERE id = ?')->execute([$d['status'], (int)$d['id']]);
    $map = ['scheduled'=>'Съемка назначена','done'=>'Съемка завершена','cancelled'=>'Заявка отменена','new'=>'Заявка в обработке'];
    Notification::create((int)$owner, $map[$d['status']],
        "Статус вашей заявки #{$d['id']} изменён: {$map[$d['status']]}.", 'cabinet.php');
    json_out(['ok' => true]);
}

// ---------- ЗАЛЫ ----------
if ($action === 'halls') {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        json_out(['items' => $pdo->query('SELECT * FROM halls')->fetchAll()]);
    }
    $d = read_json();
    $pdo->prepare('UPDATE halls SET title=?, description=?, price_hour=?, area=?, ceiling=?, equipment=?, rules=? WHERE id=?')
        ->execute([$d['title'], $d['description'], $d['price_hour'], $d['area'] ?? null, $d['ceiling'] ?? null,
                   $d['equipment'] ?? null, $d['rules'] ?? null, (int)$d['id']]);
    json_out(['ok' => true]);
}

// ---------- УСЛУГИ ----------
if ($action === 'options') {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') json_out(['items' => $pdo->query('SELECT * FROM options')->fetchAll()]);
    $d = read_json();
    $pdo->prepare('UPDATE options SET title=?, category=?, price=?, is_active=? WHERE id=?')
        ->execute([$d['title'], $d['category'], $d['price'], (int)$d['is_active'], (int)$d['id']]);
    json_out(['ok' => true]);
}

// ---------- ПРОМОКОДЫ ----------
if ($action === 'promo') {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') json_out(['items' => $pdo->query('SELECT * FROM promo_codes')->fetchAll()]);
    $d = read_json();
    $pdo->prepare('UPDATE promo_codes SET code=?, discount_type=?, discount_value=?, valid_from=?, valid_to=?, usage_limit=?, is_active=? WHERE id=?')
        ->execute([$d['code'], $d['discount_type'], $d['discount_value'], $d['valid_from'] ?: null,
                   $d['valid_to'] ?: null, $d['usage_limit'] ?: null, (int)$d['is_active'], (int)$d['id']]);
    json_out(['ok' => true]);
}

// ---------- ОТЗЫВЫ (МОДЕРАЦИЯ) ----------
if ($action === 'reviews') {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $st = $pdo->query(
            'SELECT r.*, u.full_name, h.title hall_title FROM reviews r
             JOIN bookings b ON b.id = r.booking_id
             JOIN users u ON u.id = b.user_id JOIN halls h ON h.id = b.hall_id
             ORDER BY r.created_at DESC'
        );
        json_out(['items' => $st->fetchAll()]);
    }
    $d = read_json();
    $pdo->prepare('UPDATE reviews SET is_approved = ? WHERE id = ?')->execute([(int)$d['is_approved'], (int)$d['id']]);
    json_out(['ok' => true]);
}

json_out(['error' => 'Unknown action'], 400);