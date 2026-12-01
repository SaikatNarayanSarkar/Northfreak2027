<?php
require_once __DIR__ . '/../includes/auth.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$blog = [
    'id' => 0, 'title' => '', 'slug' => '', 'cover_image' => '',
    'excerpt' => '', 'content' => '', 'author' => 'NorthFreak'
];
if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM blogs WHERE id=?");
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if ($found) $blog = $found;
}

// Gallery images
$gallery = [];
if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM blog_images WHERE blog_id=? ORDER BY sort_order, id");
    $stmt->execute([$id]);
    $gallery = $stmt->fetchAll();
}

$page_title = $id ? 'Edit Blog Post' : 'New Blog Post';
include __DIR__ . '/../includes/admin_header.php';
?>

<div class="mb-6">
  <a href="<?= SITE_URL ?>/admin/blogs.php" class="text-sm text-earth-500 hover:text-forest-700 inline-flex items-center gap-2">
    <i class="fa-solid fa-arrow-left text-xs"></i> Back to all posts
  </a>
</div>

<form method="post" action="<?= SITE_URL ?>/admin/blog-save.php" enctype="multipart/form-data" class="grid lg:grid-cols-3 gap-8">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <input type="hidden" name="id" value="<?= (int)$blog['id'] ?>">

  <div class="lg:col-span-2 space-y-5">
    <div class="bg-mist border border-earth-100 rounded-2xl p-6">
      <div>
        <label class="field-label">Title *</label>
        <input required type="text" name="title" value="<?= e($blog['title']) ?>" class="field" placeholder="An unforgettable title...">
      </div>
      <div class="mt-5">
        <label class="field-label">Excerpt</label>
        <textarea name="excerpt" rows="2" class="field"><?= e($blog['excerpt']) ?></textarea>
      </div>
      <div class="mt-5">
        <label class="field-label">Content *</label>
        <textarea required name="content" rows="18" class="field font-mono text-[13px]"><?= e($blog['content']) ?></textarea>
        <p class="text-[11px] text-earth-500 mt-2">Tip: double newlines for paragraphs, <code>**text**</code> for bold, <code>- item</code> for bullets.</p>
      </div>
    </div>

    <!-- Gallery -->
    <div class="bg-mist border border-earth-100 rounded-2xl p-6">
      <h3 class="font-serif text-lg text-forest-900 mb-2">Article Gallery</h3>
      <p class="text-xs text-earth-500 mb-5">Extra images shown after the article body.</p>

      <?php if ($gallery): ?>
        <div class="grid grid-cols-3 sm:grid-cols-4 gap-3 mb-5">
          <?php foreach ($gallery as $g): ?>
            <div class="relative group">
              <img src="<?= SITE_URL . '/' . e($g['path']) ?>" alt="" class="w-full aspect-square object-cover rounded-lg border border-earth-100">
              
              <button type="button" 
                      onclick="deleteGalleryImage(<?= (int)$g['id'] ?>, <?= (int)$blog['id'] ?>)" 
                      class="absolute top-1.5 right-1.5 w-7 h-7 rounded-full bg-red-600 text-white text-xs opacity-0 group-hover:opacity-100 transition">
                <i class="fa-solid fa-trash text-[10px]"></i>
              </button>
              
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <label class="block">
        <span class="field-label">Add images (select multiple)</span>
        <input type="file" name="gallery_uploads[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple class="field cursor-pointer">
      </label>
    </div>
  </div>

  <div class="space-y-5">
    <div class="bg-mist border border-earth-100 rounded-2xl p-6">
      <h3 class="font-serif text-lg text-forest-900 mb-4">Publishing</h3>
      <div>
        <label class="field-label">Author</label>
        <input type="text" name="author" value="<?= e($blog['author']) ?>" class="field">
      </div>
      <div class="mt-5">
        <label class="field-label">URL Slug</label>
        <input type="text" name="slug" value="<?= e($blog['slug']) ?>" class="field" placeholder="auto-generated">
      </div>
      <div class="mt-6">
        <button type="submit" class="btn-primary w-full"><i class="fa-solid fa-floppy-disk"></i> Save Post</button>
      </div>
    </div>

    <div class="bg-mist border border-earth-100 rounded-2xl p-6">
      <h3 class="font-serif text-lg text-forest-900 mb-4">Cover Image</h3>
      <div class="mb-4 rounded-xl border border-earth-100 overflow-hidden bg-earth-100/40 aspect-video">
        <img id="cover_preview" src="<?= e($blog['cover_image'] ? SITE_URL . "/" . $blog['cover_image'] : SITE_URL . '/uploads/placeholder.jpg') ?>" class="w-full h-full object-cover" alt="">
      </div>
      <label class="block">
        <span class="field-label">Upload cover<?= $id ? ' (optional)' : ' *' ?></span>
        <input type="file" name="cover_upload" id="cover_upload" accept="image/jpeg,image/png,image/webp,image/gif" class="field cursor-pointer" <?= $id ? '' : 'required' ?>>
      </label>
      <p class="text-[11px] text-earth-500 mt-2"><?= $id ? 'Leave empty to keep the current cover.' : 'JPG / PNG / WEBP up to 5 MB.' ?></p>
    </div>
  </div>
</form>

<!-- Hidden single form outside the loop -->
<form id="delete-image-form" method="post" action="<?= SITE_URL ?>/admin/image-delete.php">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>" />
  <input type="hidden" name="type" value="blog" />
  <input type="hidden" name="image_id" id="delete-image-id" />
  <input type="hidden" name="parent_id" id="delete-parent-id" />
</form>

 <script>
  function deleteGalleryImage(imageId, parentId) {
    if (confirm('Remove this image?')) {
      document.getElementById('delete-image-id').value = imageId;
      document.getElementById('delete-parent-id').value = parentId;
      document.getElementById('delete-image-form').submit();
    }
  }
</script>
<script>
document.getElementById('cover_upload')?.addEventListener('change', (e) => {
  const f = e.target.files?.[0];
  if (!f) return;
  document.getElementById('cover_preview').src = URL.createObjectURL(f);
});
</script>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
