<?php
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(SITE_URL . '/admin/enquiries.php');
if (!csrf_check($_POST['csrf'] ?? '')) { http_response_code(403); die('Invalid form token.'); }

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    die('Invalid enquiry.');
}

$filter = $_POST['status'] ?? 'all';
if (!in_array($filter, ['all', 'pending', 'confirmed', 'cancelled'], true)) {
    $filter = 'all';
}

$stmt = $pdo->prepare("DELETE FROM enquiries WHERE id = ?");
$stmt->execute([$id]);

$result = $stmt->rowCount() > 0 ? 'deleted=1' : 'delete_error=not_found';
redirect(SITE_URL . '/admin/enquiries.php?status=' . rawurlencode($filter) . '&' . $result);
