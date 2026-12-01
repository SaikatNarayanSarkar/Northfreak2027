<?php
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(SITE_URL . '/admin/rooms.php');
if (!csrf_check($_POST['csrf'] ?? '')) { http_response_code(403); die('Invalid form token.'); }

$id = (int)($_POST['id'] ?? 0);
if ($id > 0) {
    // booking_rooms rows for this room CASCADE-delete; the parent enquiries stay
    // but lose their room allocation. Admin can re-assign a different room.
    $pdo->prepare("DELETE FROM rooms WHERE id=?")->execute([$id]);
}
redirect(SITE_URL . '/admin/rooms.php?deleted=1');
