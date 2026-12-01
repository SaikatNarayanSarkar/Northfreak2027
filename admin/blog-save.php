<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(SITE_URL . '/admin/blogs.php');
if (!csrf_check($_POST['csrf'] ?? '')) { http_response_code(403); die('Invalid form token.'); }

$id      = (int)($_POST['id'] ?? 0);
$title   = trim($_POST['title'] ?? '');
$slug    = trim($_POST['slug'] ?? '');
$excerpt = trim($_POST['excerpt'] ?? '');
$content = trim($_POST['content'] ?? '');
$author  = trim($_POST['author'] ?? 'Himalayan Nest');

if (!$title || !$content) die('Title and content are required.');

// Existing cover image
$existing_cover = '';
if ($id) {
    $stmt = $pdo->prepare("SELECT cover_image FROM blogs WHERE id=?");
    $stmt->execute([$id]);
    $existing_cover = (string)$stmt->fetchColumn();
}

$cover_image = $existing_cover;
$err = null;
if (!empty($_FILES['cover_upload']['tmp_name'])) {
    $saved = save_uploaded_image($_FILES['cover_upload'], $err);
    if ($err) die('Cover upload failed: ' . e($err));
    if ($saved) {
        delete_uploaded_file($existing_cover);
        $cover_image = $saved;
    }
}
if (!$cover_image) die('A cover image is required. Please upload one.');

if ($slug === '') $slug = slugify($title);
$base = $slug; $n = 1;
while (true) {
    $sql = "SELECT id FROM blogs WHERE slug = ?" . ($id ? " AND id <> ?" : "");
    $stmt = $pdo->prepare($sql);
    $stmt->execute($id ? [$slug, $id] : [$slug]);
    if (!$stmt->fetch()) break;
    $slug = $base . '-' . (++$n);
}

if ($excerpt === '') $excerpt = mb_substr(strip_tags($content), 0, 180) . '…';

if ($id) {
    $pdo->prepare("UPDATE blogs SET title=?, slug=?, cover_image=?, excerpt=?, content=?, author=? WHERE id=?")
        ->execute([$title, $slug, $cover_image, $excerpt, $content, $author, $id]);
} else {
    $pdo->prepare("INSERT INTO blogs (title, slug, cover_image, excerpt, content, author) VALUES (?,?,?,?,?,?)")
        ->execute([$title, $slug, $cover_image, $excerpt, $content, $author]);
    $id = (int)$pdo->lastInsertId();
}

// Gallery uploads
if (!empty($_FILES['gallery_uploads']['tmp_name'][0])) {
    $paths = save_uploaded_images($_FILES['gallery_uploads']);
    if ($paths) {
        $ins = $pdo->prepare("INSERT INTO blog_images (blog_id, path, sort_order) VALUES (?, ?, ?)");
        $order = (int)$pdo->query("SELECT COALESCE(MAX(sort_order),0) FROM blog_images WHERE blog_id=" . $id)->fetchColumn();
        foreach ($paths as $p) {
            $order++;
            $ins->execute([$id, $p, $order]);
        }
    }
}

redirect(SITE_URL . '/admin/blogs.php?saved=1');
