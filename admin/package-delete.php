<?php
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(SITE_URL . '/admin/packages.php');
if (!csrf_check($_POST['csrf'] ?? '')) { http_response_code(403); die('Invalid form token.'); }

$id = (int)($_POST['id'] ?? 0);
if ($id > 0) {
    // Enquiries have ON DELETE SET NULL for package_id, so they'll survive.
    $pdo->prepare("DELETE FROM packages WHERE id=?")->execute([$id]);
}
redirect(SITE_URL . '/admin/packages.php?deleted=1');
