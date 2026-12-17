<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/Notification.php';

$u = Auth::requireLogin();
$action = $_GET['action'] ?? 'list';
if ($action === 'list') {
    json_out(['items' => Notification::forUser((int)$u['id']),
              'unread' => Notification::unreadCount((int)$u['id'])]);
}
if ($action === 'read') {
    $d = read_json();
    Notification::markRead((int)$u['id'], $d['id'] ?? null);
    json_out(['ok' => true]);
}