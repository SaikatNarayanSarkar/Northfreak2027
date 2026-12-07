<?php
require_once __DIR__ . '/includes/db.php';

$slug = $_GET['slug'] ?? '';
$stmt = $pdo->prepare("SELECT * FROM packages WHERE slug = ? LIMIT 1");
$stmt->execute([$slug]);
$pkg = $stmt->fetch();

if (!$pkg) {
    http_response_code(404);
    include __DIR__ . '/includes/header.php';
    echo '<div class="max-w-3xl mx-auto px-5 py-32 text-center"><h1 class="font-serif text-4xl text-forest-900">Package not found</h1><p class="mt-4 text-ink/60">The journey you\'re looking for may have moved on.</p><a href="' . SITE_URL . '/packages.php" class="btn-primary mt-8">Back to packages</a></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$itinerary  = json_decode($pkg['itinerary'], true) ?: [];
$highlights = json_decode($pkg['highlights'], true) ?: [];

$page_title = $pkg['title'];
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
include __DIR__ . '/includes/header.php';
?>

<!-- Hero -->
<section class="relative h-[60vh] min-h-[400px] flex items-end">
  <img src="<?= e(image_url($pkg['image_url'])) ?>" class="absolute inset-0 w-full h-full object-cover" alt="">
  <div class="absolute inset-0 bg-gradient-to-t from-forest-900/85 via-forest-900/40 to-transparent"></div>
  <div class="relative max-w-7xl mx-auto px-5 sm:px-8 pb-14 w-full text-mist">
    <span class="eyebrow" style="color:#e8d8a8"><?= e($pkg['location']) ?></span>
    <h1 class="font-serif text-4xl sm:text-6xl mt-3 leading-tight max-w-3xl"><?= e($pkg['title']) ?></h1>
    <?php if (!($pkg['ishomestay'])): ?>
    <div class="mt-5 flex flex-wrap gap-4 text-sm">
      <span class="px-4 py-1.5 rounded-full bg-mist/15 backdrop-blur border border-mist/30"><i class="fa-solid fa-clock mr-2 text-gold-400"></i><?= e($pkg['duration']) ?></span>
      <span class="px-4 py-1.5 rounded-full bg-mist/15 backdrop-blur border border-mist/30"><i class="fa-solid fa-tag mr-2 text-gold-400"></i>From <?= inr((int)$pkg['price']) ?></span>
    </div>
    
    <?php endif; ?>
  </div>
</section>

<section class="py-16">
  <div class="max-w-7xl mx-auto px-5 sm:px-8 grid lg:grid-cols-3 gap-12">
    <!-- Main content -->
    <div class="lg:col-span-2 space-y-14">
      <div data-animate class="max-w-3xl mx-auto px-5 sm:px-8 py-16 prose-blog">
        <span class="eyebrow">About this journey</span>
        <h2 class="font-serif text-3xl text-forest-900 mt-3 mb-4">The Story</h2>
        <!-- <p class="text-ink/75 leading-relaxed text-lg"> -->
        <div >  
        <?= render_content($pkg['description']) ?>
        </div>
        <!-- </p> -->
      </div>

      <?php if ($highlights): ?>
      <div data-animate>
        <h2 class="font-serif text-3xl text-forest-900 mb-6">What makes it special</h2>
        <div class="grid sm:grid-cols-2 gap-4">
          <?php foreach ($highlights as $h): ?>
            <div class="flex items-start gap-3 p-4 bg-earth-100/40 rounded-xl">
              <span class="mt-0.5 w-7 h-7 rounded-full bg-forest-900 text-gold-400 flex items-center justify-center text-xs shrink-0"><i class="fa-solid fa-check"></i></span>
              <span class="text-sm text-forest-900"><?= e($h) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($itinerary): ?>
      <div data-animate>
        <span class="eyebrow">Day by day</span>
        <h2 class="font-serif text-3xl text-forest-900 mt-3 mb-8">The Itinerary</h2>
        <ol class="relative border-l-2 border-earth-100 ml-4 space-y-8">
          <?php foreach ($itinerary as $day): ?>
            <li class="pl-8 relative">
              <span class="absolute -left-[19px] top-0 w-9 h-9 rounded-full bg-forest-900 text-gold-400 border-4 border-mist flex items-center justify-center text-xs font-semibold"><?= (int)$day['day'] ?></span>
              <div class="text-xs uppercase tracking-widest text-earth-500">Day <?= (int)$day['day'] ?></div>
              <h3 class="font-serif text-xl text-forest-900 mt-1"><?= e($day['title']) ?></h3>
              <p class="mt-2 text-ink/70 leading-relaxed"><?= e($day['details']) ?></p>
            </li>
          <?php endforeach; ?>
        </ol>
      </div>
      <?php endif; ?>
      <?php
        $gStmt = $pdo->prepare("SELECT path FROM package_images WHERE package_id=? ORDER BY sort_order, id");
        $gStmt->execute([$pkg['id']]);
        $galleryImgs = $gStmt->fetchAll(PDO::FETCH_COLUMN);
      ?>
      <?php if ($galleryImgs): ?>
      <div data-animate>
        <span class="eyebrow">Postcards</span>
        <h2 class="font-serif text-3xl text-forest-900 mt-3 mb-6">A glimpse of the journey</h2>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
          <?php foreach ($galleryImgs as $gp): ?>
            <a href="<?= e(image_url($gp)) ?>" target="_blank" class="block rounded-xl overflow-hidden aspect-square group">
              <img src="<?= e(image_url($gp)) ?>" alt="" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      
      <div data-animate class="max-w-3xl mx-auto px-5 sm:px-8 py-16 prose-blog" style="margin-top:0;">
        <span class="eyebrow">Term & Conditions</span>
        <?= render_content($pkg['termandconditions']) ?>  
      </div>

    </div>
    <aside class="lg:sticky lg:top-28 h-fit">
      <?php if (!empty($_GET['sent'])): ?>
        <div class="mb-4 p-4 rounded-xl bg-forest-100 text-forest-900 text-sm">
          <i class="fa-solid fa-circle-check text-forest-700 mr-2"></i>Thank you! We've received your enquiry and will write back within 24 hours.
        </div>
      <?php endif; ?>
      <div class="bg-mist border border-earth-100 rounded-2xl shadow-sm overflow-hidden">
        <div class="p-6 bg-forest-900 text-mist">
          <div class="text-gold-400 text-[10px] tracking-[0.3em] uppercase">Enquire about this trip</div>
          <div class="font-serif text-2xl mt-1">Plan Your Journey</div>
          <div class="text-xs text-mist/70 mt-2">We reply within 24 hours · No booking fees</div>
        </div>
        <form action="<?= SITE_URL ?>/submit-enquiry.php" method="post" class="p-6 space-y-4">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
          <input type="hidden" name="package_id" value="<?= (int)$pkg['id'] ?>">
          <div>
            <label class="field-label">Full Name</label>
            <input required type="text" name="name" class="field" placeholder="e.g. Priya Sharma">
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="field-label">Email</label>
              <input required type="email" name="email" class="field" placeholder="you@email.com">
            </div>
            <div>
              <label class="field-label">Phone</label>
              <input required type="tel" name="phone" class="field" placeholder="+91">
            </div>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="field-label">Check-in</label>
              <input type="date" name="check_in" class="field" min="<?= date('Y-m-d') ?>">
            </div>
            <div>
              <label class="field-label">Check-out</label>
              <input type="date" name="check_out" class="field" min="<?= date('Y-m-d') ?>">
            </div>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="field-label">Guests</label>
              <input type="number" name="guests" min="1" value="2" class="field">
            </div>
            <div style="display: <?php if (!($pkg['ishomestay'])): ?>none<?php endif; ?>">
              <label class="field-label">Rooms Needed</label>
              <input type="number" name="rooms_needed" min="1" max="6" value="" class="field">
            </div>
          </div>
          <div style="display: <?php if (!($pkg['ishomestay'])): ?>none<?php endif; ?>">
            <label class="field-label">Plan</label>
            <div class="grid grid-cols-3 gap-2">
              <label class="plan-radio">
                <input type="radio" name="plan" value="stay" class="sr-only" <?php if (($pkg['ishomestay'])): ?>required<?php endif; ?>>
                <span class="plan-radio-body">
                  <i class="fa-solid fa-bed text-forest-700 mb-1"></i>
                  <span class="plan-radio-title">Stay with Breakfast</span>
                </span>
              </label>
              <label class="plan-radio">
                <input type="radio" name="plan" value="meals" class="sr-only">
                <span class="plan-radio-body">
                  <i class="fa-solid fa-utensils text-forest-700 mb-1"></i>
                  <span class="plan-radio-title">Stay with Evening Snacks - Dinner - Breakfast</span>
                </span>
              </label>
              <label class="plan-radio">
                <input type="radio" name="plan" value="stay_meals" class="sr-only" <?php if (($pkg['ishomestay'])): ?>checked<?php endif; ?>>
                <span class="plan-radio-body">
                  <i class="fa-solid fa-mug-hot text-forest-700 mb-1"></i>
                  <span class="plan-radio-title">Stay with Lunch - Evening Snacks - Dinner - Breakfast</span>
                </span>
              </label>
            </div>
          </div>
          <div>
            <label class="field-label">Message (optional)</label>
            <textarea name="message" rows="3" class="field" placeholder="Any dietary needs, custom dates, special asks?"></textarea>
          </div>
          <button type="submit" class="btn-primary w-full">
            Send Enquiry <i class="fa-solid fa-paper-plane"></i>
          </button>
          <p class="text-[11px] text-earth-500 text-center">By submitting you agree to be contacted about your enquiry.</p>
        </form>
      </div>
    </aside>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
