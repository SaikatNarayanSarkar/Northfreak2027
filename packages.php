<?php
require_once __DIR__ . '/includes/db.php';
$categoryId = isset($_GET['category']) ? (int)$_GET['category'] : 0;
if($categoryId > 0) {
    $packages = $pdo->prepare("SELECT * FROM packages WHERE category=:category ORDER BY id ASC");
    $packages->execute(['category' => $categoryId]);
    $packages = $packages->fetchAll();
} else {
    $packages = $pdo->query("SELECT * FROM packages ORDER BY id ASC")->fetchAll();
}
// $packages = $pdo->query("SELECT * FROM packages ORDER BY id ASC")->fetchAll();
$page_title = $categoryList[$categoryId] ?? '';
include __DIR__ . '/includes/header.php';
?>

<section class="pt-16 pb-12 bg-earth-100/40">
  <div class="max-w-7xl mx-auto px-5 sm:px-8">
    <span class="eyebrow">Every corner of India</span>
    <h1 class="font-serif text-4xl sm:text-6xl text-forest-900 mt-3 leading-tight">Curated <?php echo e($page_title); ?> Tour Packages</h1>
    <p class="mt-4 max-w-2xl text-ink/70 leading-relaxed">
      From high-altitude alpine lakes to sleepy Silk Route villages — each journey is designed with local families
      and lived-in knowledge. Prices include stays, meals, transport and permits.
    </p>
  </div>
</section>

<section class="py-16">
  <div class="max-w-7xl mx-auto px-5 sm:px-8 grid gap-10 md:grid-cols-2 lg:grid-cols-3">
    <?php foreach ($packages as $pkg): ?>
      <article class="card-hover bg-mist rounded-2xl overflow-hidden border border-earth-100" data-animate>
        <a href="<?= SITE_URL ?>/package-detail.php?slug=<?= e($pkg['slug']) ?>" class="block">
          <div class="relative h-64 overflow-hidden">
            <img src="<?= e($pkg['image_url']) ?>" class="w-full h-full object-cover hover:scale-105 transition duration-700" alt="">
            <div class="absolute inset-0 bg-gradient-to-t from-forest-900/70 via-transparent"></div>
            <div class="absolute bottom-4 left-4 right-4 text-mist">
              <div class="text-[10px] tracking-[0.3em] uppercase text-gold-400"><?= e($pkg['location']) ?></div>
              <h2 class="font-serif text-2xl leading-tight mt-1"><?= e($pkg['title']) ?></h2>
            </div>
          </div>
        </a>
        <div class="p-6">
          <div class="flex items-center gap-4 text-xs text-earth-500 mb-4">
            <span><i class="fa-solid fa-clock mr-1.5 text-forest-500"></i><?= e($pkg['duration']) ?></span>
            
            <?=
              $pkg['isPremium'] ? '<span class="w-1 h-1 rounded-full bg-earth-300"></span><span><i class="fa-solid fa-mountain-sun mr-1.5 text-forest-500"></i>Premium Package</span>' : ''
            ?>
          </div>
          <p class="text-sm text-ink/70 leading-relaxed line-clamp-3"><?= e($pkg['short_description']) ?></p>
          <div class="mt-6 pt-5 border-t border-earth-100 flex items-center justify-between">
            <div>
              <div class="text-xs text-earth-500">From</div>
              <div class="font-serif text-2xl text-forest-900"><?= inr((int)$pkg['price']) ?></div>
              <div class="text-[11px] text-earth-500">per person</div>
            </div>
            <a href="<?= SITE_URL ?>/package-detail.php?slug=<?= e($pkg['slug']) ?>" class="btn-primary text-sm">
              View Details <i class="fa-solid fa-arrow-right text-xs"></i>
            </a>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
