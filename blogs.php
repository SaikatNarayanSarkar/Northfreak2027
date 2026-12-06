<?php
require_once __DIR__ . '/includes/db.php';
$blogs = $pdo->query("SELECT * FROM blogs ORDER BY created_at DESC")->fetchAll();
$page_title = 'Travel Journal';
include __DIR__ . '/includes/header.php';
?>

<section class="pt-16 pb-10 bg-earth-100/40">
  <div class="max-w-7xl mx-auto px-5 sm:px-8">
    <span class="eyebrow">Notes from the mountain</span>
    <h1 class="font-serif text-4xl sm:text-6xl text-forest-900 mt-3 leading-tight">The Journal</h1>
    <p class="mt-4 max-w-2xl text-ink/70 leading-relaxed">
      Slow stories, seasonal guides, and hard-earned local knowledge from our team of West Bengalese hosts and guides.
    </p>
  </div>
</section>

<section class="py-16">
  <div class="max-w-7xl mx-auto px-5 sm:px-8">
    <?php if (empty($blogs)): ?>
      <div class="text-center py-20 text-ink/60">No stories yet. Come back soon.</div>
    <?php else: ?>
      <div class="masonry">
        <?php foreach ($blogs as $b): ?>
          <a href="<?= SITE_URL ?>/blog-detail.php?slug=<?= e($b['slug']) ?>" class="card-hover block bg-mist rounded-2xl overflow-hidden border border-earth-100" data-animate>
            <div class="overflow-hidden">
              <img src="<?=  e(SITE_URL . '/' . $b['cover_image']) ?>" class="w-full object-cover hover:scale-105 transition duration-700" alt="">
            </div>
            <div class="p-6">
              <div class="text-xs uppercase tracking-widest text-earth-500"><?= date('M j, Y', strtotime($b['created_at'])) ?> · <?= e($b['author']) ?></div>
              <h2 class="font-serif text-2xl text-forest-900 mt-3 leading-snug"><?= e($b['title']) ?></h2>
              <p class="mt-3 text-sm text-ink/60 leading-relaxed"><?= e($b['excerpt']) ?></p>
              <span class="mt-5 inline-flex items-center gap-1.5 text-sm font-medium text-forest-700">
                Read the story <i class="fa-solid fa-arrow-right text-xs"></i>
              </span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
