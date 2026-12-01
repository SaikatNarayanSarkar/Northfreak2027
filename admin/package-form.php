<?php
require_once __DIR__ . '/../includes/auth.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$pkg = [
    'id'=>0, 'title'=>'', 'slug'=>'', 'image_url'=>'', 'price'=>15000,
    'duration'=>'', 'location'=>'', 'short_description'=>'', 'description'=>'',
    'itinerary'=>'[]', 'highlights'=>'[]', 'featured'=>0, 'termandconditions'=>'', 'isPremium'=>0, 'category'=>0
];
if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM packages WHERE id=?");
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if ($found) $pkg = $found;
}
$itinerary  = json_decode($pkg['itinerary'], true) ?: [];
$highlights = json_decode($pkg['highlights'], true) ?: [];

// Gallery images
$gallery = [];
if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM package_images WHERE package_id=? ORDER BY sort_order, id");
    $stmt->execute([$id]);
    $gallery = $stmt->fetchAll();
}

$page_title = $id ? 'Edit Package' : 'New Package';
include __DIR__ . '/../includes/admin_header.php';
?>

<div class="mb-6">
  <a href="<?= SITE_URL ?>/admin/packages.php" class="text-sm text-earth-500 hover:text-forest-700 inline-flex items-center gap-2">
    <i class="fa-solid fa-arrow-left text-xs"></i> Back to all packages
  </a>
</div>

<form method="post" action="<?= SITE_URL ?>/admin/package-save.php" enctype="multipart/form-data" class="grid lg:grid-cols-3 gap-8">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <input type="hidden" name="id" value="<?= (int)$pkg['id'] ?>">

  <div class="lg:col-span-2 space-y-5">

    <div class="bg-mist border border-earth-100 rounded-2xl p-6">
      <h3 class="font-serif text-lg text-forest-900 mb-5">Basics</h3>
      <div>
        <label class="field-label">Title *</label>
        <input required type="text" name="title" value="<?= e($pkg['title']) ?>" class="field" placeholder="e.g. 7 Days North West Bengal Adventure">
      </div>
      <div class="mt-5 grid sm:grid-cols-2 gap-4">
        <div>
          <label class="field-label">Duration *</label>
          <input required type="text" name="duration" value="<?= e($pkg['duration']) ?>" class="field" placeholder="e.g. 7 Days / 6 Nights">
        </div>
        <div>
          <label class="field-label">Location / Route *</label>
          <input required type="text" name="location" value="<?= e($pkg['location']) ?>" class="field" placeholder="e.g. Gangtok → Lachung">
        </div>
      </div>
      <div class="mt-5">
        <label class="field-label">Category *</label>
        <select required name="category" class="field">
          <option value="">Select a category</option>
          <?php foreach ($categoryList as $catId => $catName): ?>
            <option value="<?= $catId ?>" <?= $pkg['category'] == $catId ? 'selected' : '' ?>><?= e($catName) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="mt-5">
        <label class="field-label">Short Description *</label>
        <textarea required name="short_description" rows="2" class="field"><?= e($pkg['short_description']) ?></textarea>
      </div>
      <div class="mt-5">
        <label class="field-label">Full Description *</label>
        <textarea required name="description" rows="12" class="field font-mono text-[13px]"><?= e($pkg['description']) ?></textarea>
        <p class="text-[11px] text-earth-500 mt-2">Tip: double newlines for paragraphs, <code>**text**</code> for bold, <code>- item</code> for bullets.</p>
      </div>
      <!-- <div class="mt-5">
        <label class="field-label">Full Description *</label>
        <textarea required name="description" rows="6" class="field"><?= e($pkg['description']) ?></textarea>
      </div> -->
    </div>

    <div class="bg-mist border border-earth-100 rounded-2xl p-6">
      <div class="flex items-center justify-between mb-4">
        <h3 class="font-serif text-lg text-forest-900">Highlights</h3>
        <button type="button" onclick="addHighlight()" class="text-xs px-3 py-1.5 rounded-full bg-forest-900 text-mist hover:bg-forest-700"><i class="fa-solid fa-plus text-[10px] mr-1"></i>Add</button>
      </div>
      <div id="highlights-wrap" class="space-y-2">
        <?php if (empty($highlights)) $highlights = ['']; foreach ($highlights as $h): ?>
          <div class="flex gap-2 highlight-row">
            <input type="text" name="highlights[]" value="<?= e($h) ?>" class="field flex-1" placeholder="e.g. Sunrise on Kanchenjunga">
            <button type="button" onclick="this.parentElement.remove()" class="w-11 h-11 rounded-lg border border-earth-100 text-red-600 hover:bg-red-50"><i class="fa-solid fa-xmark"></i></button>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="bg-mist border border-earth-100 rounded-2xl p-6">
      <div class="flex items-center justify-between mb-4">
        <h3 class="font-serif text-lg text-forest-900">Day-by-day Itinerary</h3>
        <button type="button" onclick="addDay()" class="text-xs px-3 py-1.5 rounded-full bg-forest-900 text-mist hover:bg-forest-700"><i class="fa-solid fa-plus text-[10px] mr-1"></i>Add Day</button>
      </div>
      <div id="itinerary-wrap" class="space-y-4">
        <?php if (empty($itinerary)) $itinerary = [['title'=>'','details'=>'']]; foreach ($itinerary as $idx => $day): ?>
          <div class="itinerary-row rounded-xl border border-earth-100 p-4 bg-earth-100/20">
            <div class="flex items-center justify-between mb-3">
              <div class="text-xs uppercase tracking-widest text-earth-500">Day <span class="day-num"><?= $idx+1 ?></span></div>
              <button type="button" onclick="removeDay(this)" class="text-xs text-red-600 hover:text-red-700"><i class="fa-solid fa-trash text-[10px] mr-1"></i>Remove day</button>
            </div>
            <input type="text" name="itinerary_title[]" value="<?= e($day['title'] ?? '') ?>" class="field mb-3" placeholder="Day title">
            <textarea name="itinerary_details[]" rows="3" class="field" placeholder="Day details..."><?= e($day['details'] ?? '') ?></textarea>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Gallery -->
    <div class="bg-mist border border-earth-100 rounded-2xl p-6">
      <h3 class="font-serif text-lg text-forest-900 mb-2">Photo Gallery</h3>
      <p class="text-xs text-earth-500 mb-5">Extra images shown on the package detail page. JPG/PNG/WEBP up to 5 MB each.</p>

      <?php if ($gallery): ?>
        <div class="grid grid-cols-3 sm:grid-cols-4 gap-3 mb-5">
          <?php foreach ($gallery as $g): ?>
            <div class="relative group">
              <img src="<?= SITE_URL . "/".e(($g['path'])) ?>" alt="" class="w-full aspect-square object-cover rounded-lg border border-earth-100" >
              
              <button type="button" 
                      onclick="deleteGalleryImage(<?= (int)$g['id'] ?>, <?= (int)$pkg['id'] ?>)" 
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
    
      <div class="mt-5">
        <label class="field-label">Term & Conditions *</label>
        <textarea required name="termandconditions" rows="10" class="field font-mono text-[13px]"><?= e($pkg['termandconditions']) ?></textarea>
        <p class="text-[11px] text-earth-500 mt-2">Tip: double newlines for paragraphs, <code>**text**</code> for bold, <code>- item</code> for bullets.</p>
      </div>
    <!-- <div class="mt-5">
      <label class="field-label">Term & Conditions *</label>
      <textarea required name="termandconditions" rows="6" class="field font-mono text-[13px]"><?= e($pkg['termandconditions']) ?></textarea>
    </div> -->
  </div>

  <div class="space-y-5">
    <div class="bg-mist border border-earth-100 rounded-2xl p-6">
      <h3 class="font-serif text-lg text-forest-900 mb-4">Pricing & Publishing</h3>
      <div>
        <label class="field-label">Price (INR) *</label>
        <input required type="number" min="0" name="price" value="<?= (int)$pkg['price'] ?>" class="field">
      </div>
      <div class="mt-5">
        <label class="field-label">URL Slug</label>
        <input type="text" name="slug" value="<?= e($pkg['slug']) ?>" class="field" placeholder="auto-generated">
      </div>
      <label class="mt-5 flex items-center gap-3 text-sm cursor-pointer">
        <input type="checkbox" name="featured" value="1" <?= ((int)$pkg['featured']===1)?'checked':'' ?> class="w-4 h-4 accent-forest-700">
        <span class="text-forest-900">Show as featured on homepage</span>
      </label>
      <label class="mt-5 flex items-center gap-3 text-sm cursor-pointer">
        <input type="checkbox" name="isPremium" value="1" <?= ((int)$pkg['isPremium']===1)?'checked':'' ?> class="w-4 h-4 accent-forest-700">
        <span class="text-forest-900">Mark as Premium Package</span>
      </label>
      <div class="mt-6">
        <button type="submit" class="btn-primary w-full"><i class="fa-solid fa-floppy-disk"></i> Save Package</button>
      </div>
    </div>

    <div class="bg-mist border border-earth-100 rounded-2xl p-6">
      <h3 class="font-serif text-lg text-forest-900 mb-4">Cover Image</h3>
      <div class="mb-4 rounded-xl border border-earth-100 overflow-hidden bg-earth-100/40 aspect-video">
        <img id="cover_preview" src="<?= e($pkg['image_url'] ? SITE_URL . "/" . $pkg['image_url'] : SITE_URL . '/uploads/placeholder.jpg') ?>" class="w-full h-full object-cover" alt="">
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
  <input type="hidden" name="type" value="package" />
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
function addHighlight() {
  const wrap = document.getElementById('highlights-wrap');
  const row = document.createElement('div');
  row.className = 'flex gap-2 highlight-row';
  row.innerHTML = `<input type="text" name="highlights[]" class="field flex-1" placeholder="e.g. Sunrise on Kanchenjunga"><button type="button" onclick="this.parentElement.remove()" class="w-11 h-11 rounded-lg border border-earth-100 text-red-600 hover:bg-red-50"><i class="fa-solid fa-xmark"></i></button>`;
  wrap.appendChild(row); row.querySelector('input').focus();
}
function addDay() {
  const wrap = document.getElementById('itinerary-wrap');
  const idx = wrap.querySelectorAll('.itinerary-row').length + 1;
  const row = document.createElement('div');
  row.className = 'itinerary-row rounded-xl border border-earth-100 p-4 bg-earth-100/20';
  row.innerHTML = `<div class="flex items-center justify-between mb-3"><div class="text-xs uppercase tracking-widest text-earth-500">Day <span class="day-num">${idx}</span></div><button type="button" onclick="removeDay(this)" class="text-xs text-red-600 hover:text-red-700"><i class="fa-solid fa-trash text-[10px] mr-1"></i>Remove day</button></div><input type="text" name="itinerary_title[]" class="field mb-3" placeholder="Day title"><textarea name="itinerary_details[]" rows="3" class="field" placeholder="Day details..."></textarea>`;
  wrap.appendChild(row); row.querySelector('input').focus();
}
function removeDay(btn) { btn.closest('.itinerary-row').remove(); document.querySelectorAll('#itinerary-wrap .day-num').forEach((el, i) => el.textContent = i + 1); }
</script>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
