<?php
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(SITE_URL . '/admin/rooms.php');
if (!csrf_check($_POST['csrf'] ?? '')) { http_response_code(403); die('Invalid form token.'); }

$id          = (int)($_POST['id'] ?? 0);
$room_number = trim($_POST['room_number'] ?? '');
$name        = trim($_POST['name'] ?? '');
$capacity    = max(1, (int)($_POST['capacity'] ?? 2));
$description = trim($_POST['description'] ?? '');
$is_active   = !empty($_POST['is_active']) ? 1 : 0;

if (!$room_number || !$name) {
    redirect(SITE_URL . '/admin/rooms.php?err=' . urlencode('Room number and name are required.'));
}

// Enforce unique room_number
$sql  = "SELECT id FROM rooms WHERE room_number = ?" . ($id ? " AND id <> ?" : "");
$args = $id ? [$room_number, $id] : [$room_number];
$stmt = $pdo->prepare($sql);
$stmt->execute($args);
if ($stmt->fetch()) {
    redirect(SITE_URL . '/admin/rooms.php?err=' . urlencode('Room number "' . $room_number . '" already exists.'));
}

if ($id) {
    $pdo->prepare("UPDATE rooms SET room_number=?, name=?, capacity=?, description=?, is_active=? WHERE id=?")
        ->execute([$room_number, $name, $capacity, $description, $is_active, $id]);
} else {
    $pdo->prepare("INSERT INTO rooms (room_number, name, capacity, description, is_active) VALUES (?,?,?,?,?)")
        ->execute([$room_number, $name, $capacity, $description, $is_active]);
}

redirect(SITE_URL . '/admin/rooms.php?saved=1');
