<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/Auth.php';

Auth::requireAdmin();
$pdo = Database::pdo();
$action = $_GET['action'] ?? 'list';

if ($action === 'stats') {
    $total   = (int)$pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn();
    $new     = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status='new'")->fetchColumn();
    $today   = (int)$pdo->query("SELECT COUNT(*) FROM bookings
                                 WHERE status='scheduled' AND DATE(shoot_date)=CURDATE()")->fetchColumn();
    $paid    = (float)$pdo->query("SELECT COALESCE(SUM(total_price),0) FROM bookings WHERE status IN ('scheduled','done')")->fetchColumn();

    $byHall = $pdo->query(
        'SELECT h.title, COUNT(b.id) c
         FROM halls h LEFT JOIN bookings b ON b.hall_id = h.id
         GROUP BY h.id'
    )->fetchAll();

    $byDay = $pdo->query(
        "SELECT DAYNAME(created_at) d, COUNT(*) c
         FROM bookings GROUP BY d ORDER BY FIELD(d,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')"
    )->fetchAll();

    json_out([
        'kpi' => ['total' => $total, 'new' => $new, 'today' => $today, 'paid' => $paid],
        'byHall' => $byHall,
        'byDay'  => $byDay,
    ]);
}

if ($action === 'list') {
    $where = []; $params = [];
    if (!empty($_GET['status'])) { $where[] = 'b.status = ?'; $params[] = $_GET['status']; }
    if (!empty($_GET['hall']))   { $where[] = 'b.hall_id = ?'; $params[] = (int)$_GET['hall']; }
    if (!empty($_GET['date']))   { $where[] = 'DATE(b.shoot_date) = ?'; $params[] = $_GET['date']; }
    if (!empty($_GET['q'])) {
        $where[] = '(u.full_name LIKE ? OR u.phone LIKE ?)';
        $params[] = '%' . $_GET['q'] . '%';
        $params[] = '%' . $_GET['q'] . '%';
    }
    $sql = 'SELECT b.*, u.full_name, u.phone, h.title AS hall_title
            FROM bookings b
            JOIN users u ON u.id = b.user_id
            JOIN halls h ON h.id = b.hall_id';
    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
    $sql .= ' ORDER BY b.created_at DESC';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    json_out(['items' => $st->fetchAll()]);
}

if ($action === 'status') {
    $d = read_json();
    $allowed = ['new', 'scheduled', 'done', 'cancelled'];
    if (!in_array($d['status'] ?? '', $allowed, true)) json_out(['error' => 'Недопустимый статус'], 422);
    $st = $pdo->prepare('UPDATE bookings SET status = ? WHERE id = ?');
    $st->execute([$d['status'], (int)$d['id']]);
    json_out(['ok' => true]);
}

json_out(['error' => 'Unknown action'], 400);