<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(SITE_URL . '/admin/packages.php');
// if (!csrf_check($_POST['csrf'] ?? '')) { http_response_code(403); die('Invalid form token.'); }

$id                = (int)($_POST['id'] ?? 0);
$title             = trim($_POST['title'] ?? '');
$slug              = trim($_POST['slug'] ?? '');
$price             = max(0, (int)($_POST['price'] ?? 0));
$duration          = trim($_POST['duration'] ?? '');
$location          = trim($_POST['location'] ?? '');
$short_description = trim($_POST['short_description'] ?? '');
$description       = trim($_POST['description'] ?? '');
$featured          = !empty($_POST['featured']) ? 1 : 0;
$isPremium         = !empty($_POST['isPremium']) ? 1 : 0;
$termandconditions = trim($_POST['termandconditions'] ?? '');
$category          = (int)($_POST['category'] ?? 0);

if (!$title || !$duration || !$location || !$short_description || !$description || !$termandconditions || !$category) {
    die('Please fill all required fields.');
}

// --- Cover image (upload) ---
$existing_image_url = '';
if ($id) {
    $stmt = $pdo->prepare("SELECT image_url FROM packages WHERE id=?");
    $stmt->execute([$id]);
    $existing_image_url = (string)$stmt->fetchColumn();
}

$image_url = $existing_image_url;
$err = null;
if (!empty($_FILES['cover_upload']['tmp_name'])) {
    $saved = save_uploaded_image($_FILES['cover_upload'], $err);
    if ($err) die('Cover upload failed: ' . e($err));
    if ($saved) {
        // Delete previous file if it was an upload (not an external URL)
        delete_uploaded_file($existing_image_url);
        $image_url = $saved;
    }
}
if (!$image_url) {
    die('A cover image is required. Please upload one.');
}

// --- Highlights ---
$highlights_in = $_POST['highlights'] ?? [];
$highlights = [];
if (is_array($highlights_in)) {
    foreach ($highlights_in as $h) {
        $h = trim($h);
        if ($h !== '') $highlights[] = $h;
    }
}

// --- Itinerary ---
$titles  = $_POST['itinerary_title']   ?? [];
$details = $_POST['itinerary_details'] ?? [];
$itinerary = [];
$dayNum = 1;
if (is_array($titles)) {
    foreach ($titles as $i => $t) {
        $t = trim($t);
        $d = trim($details[$i] ?? '');
        if ($t === '' && $d === '') continue;
        $itinerary[] = ['day' => $dayNum++, 'title' => $t, 'details' => $d];
    }
}

// --- Slug uniqueness ---
if ($slug === '') $slug = slugify($title);
$base = $slug; $n = 1;
while (true) {
    $sql = "SELECT id FROM packages WHERE slug = ?" . ($id ? " AND id <> ?" : "");
    $stmt = $pdo->prepare($sql);
    $stmt->execute($id ? [$slug, $id] : [$slug]);
    if (!$stmt->fetch()) break;
    $slug = $base . '-' . (++$n);
}

$itinerary_json  = json_encode($itinerary,  JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$highlights_json = json_encode($highlights, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

if ($id) {
    $pdo->prepare("UPDATE packages
        SET title=?, slug=?, image_url=?, price=?, duration=?, location=?,
            short_description=?, description=?, itinerary=?, highlights=?, featured=?, isPremium=?, termandconditions=?, category=?
        WHERE id=?")
        ->execute([$title, $slug, $image_url, $price, $duration, $location,
                   $short_description, $description, $itinerary_json, $highlights_json,  $featured, $isPremium, $termandconditions, $category, $id]);
} else {
    $pdo->prepare("INSERT INTO packages
        (title, slug, image_url, price, duration, location, short_description, description, itinerary, highlights, featured, isPremium, termandconditions, category)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
        ->execute([$title, $slug, $image_url, $price, $duration, $location,
                   $short_description, $description, $itinerary_json, $highlights_json, $featured, $isPremium, $termandconditions, $category]);
    $id = (int)$pdo->lastInsertId();
}

// --- Gallery uploads ---
if (!empty($_FILES['gallery_uploads']['tmp_name'][0])) {
    $paths = save_uploaded_images($_FILES['gallery_uploads']);
    if ($paths) {
        $ins = $pdo->prepare("INSERT INTO package_images (package_id, path, sort_order) VALUES (?, ?, ?)");
        $order = (int)$pdo->query("SELECT COALESCE(MAX(sort_order),0) FROM package_images WHERE package_id=" . $id)->fetchColumn();
        foreach ($paths as $p) {
            $order++;
            $ins->execute([$id, $p, $order]);
        }
    }
}

redirect(SITE_URL . '/admin/packages.php?saved=1');
