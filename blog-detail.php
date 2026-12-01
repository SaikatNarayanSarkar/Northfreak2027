<?php
require_once __DIR__ . '/includes/db.php';

$slug = $_GET['slug'] ?? '';
$stmt = $pdo->prepare("SELECT * FROM blogs WHERE slug=? LIMIT 1");
$stmt->execute([$slug]);
$blog = $stmt->fetch();

if (!$blog) {
    http_response_code(404);
    include __DIR__ . '/includes/header.php';
    echo '<div class="max-w-3xl mx-auto px-5 py-32 text-center"><h1 class="font-serif text-4xl text-forest-900">Story not found</h1><a href="' . SITE_URL . '/blogs.php" class="btn-primary mt-8">Back to journal</a></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$related = $pdo->prepare("SELECT * FROM blogs WHERE id != ? ORDER BY created_at DESC LIMIT 3");
$related->execute([$blog['id']]);
$related = $related->fetchAll();

// Convert content: paragraphs + bold markdown
function render_content(string $text): string {
    $text = e($text);
    $text = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text);
    $text = preg_replace('/^- (.+)$/m', '<li>$1</li>', $text);
    // group list items
    $text = preg_replace('/(<li>.*?<\/li>)(\n<li>.*?<\/li>)+/s', '<ul class="list-disc pl-6 space-y-1">$0</ul>', $text);
    $paragraphs = preg_split("/\n\s*\n/", $text);
    $html = '';
    foreach ($paragraphs as $p) {
        $p = trim($p);
        if (!$p) continue;
        if (strpos($p, '<ul') === 0 || strpos($p, '<li') === 0) {
            $html .= $p;
        } else {
            $html .= '<p>' . nl2br($p) . '</p>';
        }
    }
    return $html;
}

$page_title = $blog['title'];
include __DIR__ . '/includes/header.php';
?>

<article class="pt-8">
  <div class="max-w-4xl mx-auto px-5 sm:px-8 pt-8">
    <a href="<?= SITE_URL ?>/blogs.php" class="text-sm text-earth-500 hover:text-forest-700 inline-flex items-center gap-2"><i class="fa-solid fa-arrow-left text-xs"></i>All stories</a>
    <div class="text-xs uppercase tracking-widest text-earth-500 mt-6">
      <?= date('F j, Y', strtotime($blog['created_at'])) ?> · <?= e($blog['author']) ?>
    </div>
    <h1 class="font-serif text-4xl sm:text-5xl lg:text-6xl text-forest-900 mt-3 leading-tight"><?= e($blog['title']) ?></h1>
    <p class="mt-5 text-lg text-ink/70 italic leading-relaxed max-w-2xl"><?= e($blog['excerpt']) ?></p>
  </div>

  <div class="max-w-5xl mx-auto px-5 sm:px-8 mt-10">
    <div class="rounded-2xl overflow-hidden shadow-lg">
      <img src="<?= SITE_URL . '/' . e($blog['cover_image']) ?>" alt="" class="w-full h-[420px] object-cover">
    </div>
  </div>

  <div class="max-w-3xl mx-auto px-5 sm:px-8 py-16 prose-blog">
    <?= render_content($blog['content']) ?>
  </div>

  <?php
    $gStmt = $pdo->prepare("SELECT path FROM blog_images WHERE blog_id=? ORDER BY sort_order, id");
    $gStmt->execute([$blog['id']]);
    $blogGallery = $gStmt->fetchAll(PDO::FETCH_COLUMN);
  ?>
  <?php if ($blogGallery): ?>
  <div class="max-w-5xl mx-auto px-5 sm:px-8 pb-8">
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
      <?php foreach ($blogGallery as $gp): ?>
        <a href="<?= e(SITE_URL . '/' . $gp) ?>" target="_blank" class="block rounded-xl overflow-hidden aspect-square group">
          <img src="<?= e(SITE_URL . '/' . $gp) ?>" alt="" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
        </a>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <div class="max-w-3xl mx-auto px-5 sm:px-8 pb-16 flex gap-3 items-center">
    <span class="w-12 h-12 rounded-full bg-forest-100 text-forest-700 flex items-center justify-center"><i class="fa-solid fa-user"></i></span>
    <div>
      <div class="text-xs uppercase tracking-widest text-earth-500">Written by</div>
      <div class="font-serif text-lg text-forest-900"><?= e($blog['author']) ?></div>
    </div>
  </div>
</article>

<?php if ($related): ?>
<section class="py-16 bg-earth-100/40">
  <div class="max-w-7xl mx-auto px-5 sm:px-8">
    <h2 class="font-serif text-3xl text-forest-900 mb-8">Keep reading</h2>
    <div class="grid md:grid-cols-3 gap-6">
      <?php foreach ($related as $r): ?>
        <a href="<?= SITE_URL ?>/blog-detail.php?slug=<?= e($r['slug']) ?>" class="card-hover block bg-mist rounded-2xl overflow-hidden border border-earth-100">
          <img src="<?= SITE_URL . '/' . e($r['cover_image']) ?>" class="h-44 w-full object-cover" alt="">
          <div class="p-5">
            <div class="text-[10px] uppercase tracking-widest text-earth-500"><?= date('M j, Y', strtotime($r['created_at'])) ?></div>
            <h3 class="font-serif text-lg text-forest-900 mt-2 leading-snug line-clamp-2"><?= e($r['title']) ?></h3>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
