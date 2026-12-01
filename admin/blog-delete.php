<?php
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(SITE_URL . '/admin/blogs.php');
if (!csrf_check($_POST['csrf'] ?? '')) { http_response_code(403); die('Invalid form token.'); }

$id = (int)($_POST['id'] ?? 0);
if ($id > 0) {
    $pdo->prepare("DELETE FROM blogs WHERE id=?")->execute([$id]);
}
redirect(SITE_URL . '/admin/blogs.php?deleted=1');
