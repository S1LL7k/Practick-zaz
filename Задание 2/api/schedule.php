<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/Schedule.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/PriceCalculator.php';
require_once __DIR__ . '/../includes/PromoCode.php';

$action = $_GET['action'] ?? 'busy';

if ($action === 'busy') {
    $hall = (int)($_GET['hall'] ?? 0);
    $from = $_GET['from'] ?? date('Y-m-d 00:00:00');
    $to   = $_GET['to']   ?? date('Y-m-d 23:59:59', strtotime('+14 days'));
    json_out(['busy' => Schedule::occupied($hall, $from, $to)]);
}

if ($action === 'price') {
    $d = read_json();
    $st = Database::pdo()->prepare('SELECT * FROM halls WHERE id = ?');
    $st->execute([(int)($d['hall_id'] ?? 0)]);
    $hall = $st->fetch();
    if (!$hall) json_out(['error' => 'Зал не найден'], 422);

    $opts = [];
    if (!empty($d['options'])) {
        $in = implode(',', array_fill(0, count($d['options']), '?'));
        $st = Database::pdo()->prepare("SELECT * FROM options WHERE id IN ($in)");
        $st->execute($d['options']);
        $opts = $st->fetchAll();
    }
    $promo = !empty($d['promo']) ? PromoCode::find($d['promo']) : null;
    $calc = PriceCalculator::calc($hall, $d['date'], (int)$d['duration'], $opts, $promo);
    $calc['promo_valid'] = (bool)$promo;
    json_out($calc);
}

if ($action === 'check') {
    $d = read_json();
    $free = Schedule::isFree((int)($d['hall_id'] ?? 0), $d['date'] ?? '', (int)($d['duration'] ?? 1));
    json_out(['free' => $free]);
}