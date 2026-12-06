<?php
require_once __DIR__ . '/../includes/auth.php';
$page_title = 'Packages';

$packages = $pdo->query("SELECT * FROM packages ORDER BY id DESC")->fetchAll();

// Enquiry counts per package
$counts = $pdo->query("SELECT package_id, COUNT(*) c FROM enquiries WHERE package_id IS NOT NULL GROUP BY package_id")->fetchAll();
$countMap = [];
foreach ($counts as $c) $countMap[(int)$c['package_id']] = (int)$c['c'];

include __DIR__ . '/../includes/admin_header.php';
?>

<?php if (!empty($_GET['saved'])): ?>
  <div data-flash class="mb-6 p-4 rounded-xl bg-forest-100 text-forest-900 text-sm transition-opacity"><i class="fa-solid fa-circle-check mr-2"></i>Package saved.</div>
<?php elseif (!empty($_GET['deleted'])): ?>
  <div data-flash class="mb-6 p-4 rounded-xl bg-earth-100 text-earth-700 text-sm transition-opacity"><i class="fa-solid fa-trash mr-2"></i>Package deleted.</div>
<?php endif; ?>

<div class="flex items-center justify-between mb-6">
  <div>
    <h2 class="font-serif text-2xl text-forest-900">Tour packages</h2>
    <p class="text-sm text-earth-500 mt-1"><?= count($packages) ?> package<?= count($packages)===1?'':'s' ?> · <?= array_sum($countMap) ?> linked enquiries</p>
  </div>
  <a href="<?= SITE_URL ?>/admin/package-form.php" class="btn-primary text-sm">
    <i class="fa-solid fa-plus"></i> Add New Package
  </a>
</div>

<div class="bg-mist border border-earth-100 rounded-2xl overflow-hidden">
  <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="text-left text-xs uppercase tracking-widest text-earth-500 bg-earth-100/40">
        <tr>
          <th class="px-6 py-3">Package</th>
          <th class="px-6 py-3">Category</th>
          <th class="px-6 py-3">Duration</th>
          <th class="px-6 py-3">Price</th>
          <th class="px-6 py-3">Featured</th>
          <th class="px-6 py-3">Enquiries</th>
          <th class="px-6 py-3 text-right">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($packages)): ?>
          <tr><td colspan="6" class="px-6 py-14 text-center text-earth-500">
            <i class="fa-solid fa-map-location-dot text-3xl text-earth-300 block mb-3"></i>
            No packages yet. Add your first journey.
          </td></tr>
        <?php else: foreach ($packages as $p): ?>
          <tr class="border-t border-earth-100 hover:bg-mist/60">
            <td class="px-6 py-4">
              <div class="flex items-center gap-4">
                <img src="<?= SITE_URL . '/' . e($p['image_url']) ?>" class="w-14 h-14 rounded-lg object-cover" alt="">
                <div>
                  <div class="font-medium text-forest-900 line-clamp-1"><?= e($p['title']) ?></div>
                  <div class="text-xs text-earth-500 mt-0.5 line-clamp-1"><i class="fa-solid fa-location-dot mr-1"></i><?= e($p['location']) ?></div>
                </div>
              </div>
            </td>
            <td class="px-6 py-4 text-ink/70"><?= e($categoryList[$p['category']] ?? '') ?></td>
            <td class="px-6 py-4 font-serif text-forest-900"><?= inr((int)$p['price']) ?></td>
            <td class="px-6 py-4">
              <?php if ((int)$p['featured'] === 1): ?>
                <span class="inline-flex items-center gap-1 text-xs px-2.5 py-1 rounded-full bg-gold-500/15 text-earth-700"><i class="fa-solid fa-star text-gold-500 text-[10px]"></i>Featured</span>
              <?php else: ?>
                <span class="text-xs text-earth-500">—</span>
              <?php endif; ?>
            </td>
            <td class="px-6 py-4 text-ink/70">
              <?php $n = $countMap[(int)$p['id']] ?? 0; ?>
              <?php if ($n > 0): ?>
                <a href="<?= SITE_URL ?>/admin/enquiries.php" class="inline-flex items-center gap-1 text-forest-700 hover:text-forest-900"><i class="fa-solid fa-inbox text-xs"></i><?= $n ?></a>
              <?php else: ?>
                <span class="text-earth-500">0</span>
              <?php endif; ?>
            </td>
            <td class="px-6 py-4 text-right whitespace-nowrap">
              <a href="<?= SITE_URL ?>/package-detail.php?slug=<?= e($p['slug']) ?>" target="_blank" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full border border-earth-100 text-forest-700 text-xs hover:bg-earth-100/60"><i class="fa-solid fa-eye text-[10px]"></i>View</a>
              <a href="<?= SITE_URL ?>/admin/package-form.php?id=<?= (int)$p['id'] ?>" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-forest-900 text-mist text-xs hover:bg-forest-700 ml-1"><i class="fa-solid fa-pen text-[10px]"></i>Edit</a>
              <form method="post" action="<?= SITE_URL ?>/admin/package-delete.php" class="inline" onsubmit="return confirm('Delete this package? Linked enquiries will remain but lose the package reference.');">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                <button class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full border border-earth-100 text-red-600 text-xs hover:bg-red-50 hover:border-red-200 ml-1"><i class="fa-solid fa-trash text-[10px]"></i>Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
