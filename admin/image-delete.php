<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(SITE_URL . '/admin/packages.php');
if (!csrf_check($_POST['csrf'] ?? '')) { http_response_code(403); die('Invalid form token.'); }

$type      = $_POST['type']      ?? '';
$image_id  = (int)($_POST['image_id']  ?? 0);
$parent_id = (int)($_POST['parent_id'] ?? 0);

$table = $type === 'package' ? 'package_images' :
        ($type === 'blog'    ? 'blog_images'    : null);
if (!$table || !$image_id) redirect(SITE_URL . '/admin/packages.php');

// Fetch path so we can remove the file from disk
$stmt = $pdo->prepare("SELECT path FROM $table WHERE id = ?");
$stmt->execute([$image_id]);
$path = $stmt->fetchColumn();

$pdo->prepare("DELETE FROM $table WHERE id = ?")->execute([$image_id]);
if ($path) delete_uploaded_file($path);

// Redirect back to the appropriate edit form
if ($type === 'package') {
    redirect(SITE_URL . '/admin/package-form.php?id=' . $parent_id);
} else {
    redirect(SITE_URL . '/admin/blog-form.php?id=' . $parent_id);
}
