<?php
require_once __DIR__ . '/../includes/auth.php';
$page_title = 'Blog Posts';

$blogs = $pdo->query("SELECT * FROM blogs ORDER BY created_at DESC")->fetchAll();

include __DIR__ . '/../includes/admin_header.php';
?>

<?php if (!empty($_GET['saved'])): ?>
  <div data-flash class="mb-6 p-4 rounded-xl bg-forest-100 text-forest-900 text-sm transition-opacity"><i class="fa-solid fa-circle-check mr-2"></i>Blog post saved.</div>
<?php elseif (!empty($_GET['deleted'])): ?>
  <div data-flash class="mb-6 p-4 rounded-xl bg-earth-100 text-earth-700 text-sm transition-opacity"><i class="fa-solid fa-trash mr-2"></i>Blog post deleted.</div>
<?php endif; ?>

<div class="flex items-center justify-between mb-6">
  <div>
    <h2 class="font-serif text-2xl text-forest-900">All journal posts</h2>
    <p class="text-sm text-earth-500 mt-1"><?= count($blogs) ?> published stor<?= count($blogs)===1?'y':'ies' ?></p>
  </div>
  <a href="<?= SITE_URL ?>/admin/blog-form.php" class="btn-primary text-sm">
    <i class="fa-solid fa-plus"></i> Add New Blog
  </a>
</div>

<div class="bg-mist border border-earth-100 rounded-2xl overflow-hidden">
  <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="text-left text-xs uppercase tracking-widest text-earth-500 bg-earth-100/40">
        <tr>
          <th class="px-6 py-3">Post</th>
          <th class="px-6 py-3">Author</th>
          <th class="px-6 py-3">Published</th>
          <th class="px-6 py-3">Updated</th>
          <th class="px-6 py-3 text-right">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($blogs)): ?>
          <tr><td colspan="5" class="px-6 py-14 text-center text-earth-500">
            <i class="fa-solid fa-pen-nib text-3xl text-earth-300 block mb-3"></i>
            No blog posts yet. Start writing!
          </td></tr>
        <?php else: foreach ($blogs as $b): ?>
          <tr class="border-t border-earth-100 hover:bg-mist/60">
            <td class="px-6 py-4">
              <div class="flex items-center gap-4">
                <img src="<?= e(SITE_URL . '/' . $b['cover_image']) ?>" class="w-14 h-14 rounded-lg object-cover" alt="">
                <div>
                  <div class="font-medium text-forest-900 line-clamp-1"><?= e($b['title']) ?></div>
                  <div class="text-xs text-earth-500 mt-0.5 line-clamp-1"><?= e($b['excerpt']) ?></div>
                </div>
              </div>
            </td>
            <td class="px-6 py-4 text-ink/70"><?= e($b['author']) ?></td>
            <td class="px-6 py-4 text-ink/70 text-xs"><?= date('M j, Y', strtotime($b['created_at'])) ?></td>
            <td class="px-6 py-4 text-ink/70 text-xs"><?= date('M j, Y', strtotime($b['updated_at'])) ?></td>
            <td class="px-6 py-4 text-right whitespace-nowrap">
              <a href="<?= SITE_URL ?>/blog-detail.php?slug=<?= e($b['slug']) ?>" target="_blank" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full border border-earth-100 text-forest-700 text-xs hover:bg-earth-100/60"><i class="fa-solid fa-eye text-[10px]"></i>View</a>
              <a href="<?= SITE_URL ?>/admin/blog-form.php?id=<?= (int)$b['id'] ?>" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-forest-900 text-mist text-xs hover:bg-forest-700 ml-1"><i class="fa-solid fa-pen text-[10px]"></i>Edit</a>
              <form method="post" action="<?= SITE_URL ?>/admin/blog-delete.php" class="inline" onsubmit="return confirm('Delete this post permanently?');">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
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
