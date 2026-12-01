<?php
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1
header("Pragma: no-cache"); // HTTP 1.0
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT"); // Date in the past

require_once __DIR__ . '/auth.php';
require_admin();
$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin · <?= e($page_title ?? 'Dashboard') ?> — <?= SITE_NAME ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/custom.css">
<script>
tailwind.config = { theme: { extend: {
  colors: {
    forest: { 100:'#dbe8dc', 500:'#4a7856', 700:'#2d5a3d', 900:'#1f3a2b' },
    gold:   { 400:'#d9b872', 500:'#c9a961' },
    mist:   '#faf7f2',
    ink:    '#2a2a26',
  },
  fontFamily: { serif:['"Playfair Display"','serif'], sans:['Inter','sans-serif'] }
}}}
</script>
</head>
<body class="font-sans bg-mist text-ink min-h-screen flex">

<aside id="admin-sidebar" class="fixed lg:static top-0 left-0 h-full w-64 bg-forest-900 text-mist z-40 -translate-x-full lg:translate-x-0 transition-transform">
  <div class="px-6 py-6 border-b border-mist/10 flex items-center gap-3">
    <span class="w-10 h-10 rounded-full bg-mist/10 text-gold-500 flex items-center justify-center"><img src="<?= SITE_URL ?>/assets/pics/northfreak-round-logo.png" alt="NorthFreak round logo" class="w-full h-full rounded-full object-contain"></span>
    <div class="leading-tight">
      <div class="font-serif text-lg">NorthFreak</div>
      <div class="text-[10px] uppercase tracking-widest text-mist/50">Admin Console</div>
    </div>
  </div>
  <nav class="p-4 space-y-1 text-sm">
    <a href="<?= SITE_URL ?>/admin/" class="admin-nav <?= $current==='index.php'?'is-active':'' ?>"><i class="fa-solid fa-chart-line w-5"></i>Dashboard</a>
    <a href="<?= SITE_URL ?>/admin/enquiries.php" class="admin-nav <?= in_array($current,['enquiries.php','enquiry-form.php'])?'is-active':'' ?>"><i class="fa-solid fa-inbox w-5"></i>Enquiries</a>
    <a href="<?= SITE_URL ?>/admin/packages.php" class="admin-nav <?= in_array($current,['packages.php','package-form.php'])?'is-active':'' ?>"><i class="fa-solid fa-map-location-dot w-5"></i>Packages</a>
    <a href="<?= SITE_URL ?>/admin/rooms.php" class="admin-nav <?= $current==='rooms.php'?'is-active':'' ?>"><i class="fa-solid fa-bed w-5"></i>Rooms</a>
    <a href="<?= SITE_URL ?>/admin/blogs.php" class="admin-nav <?= in_array($current,['blogs.php','blog-form.php'])?'is-active':'' ?>"><i class="fa-solid fa-pen-nib w-5"></i>Blog Posts</a>
    <div class="pt-6 mt-6 border-t border-mist/10">
      <a href="<?= SITE_URL ?>/index.php" target="_blank" class="admin-nav"><i class="fa-solid fa-arrow-up-right-from-square w-5"></i>View Site</a>
      <a href="<?= SITE_URL ?>/admin/logout.php" class="admin-nav text-red-300 hover:text-red-200"><i class="fa-solid fa-right-from-bracket w-5"></i>Log out</a>
    </div>
  </nav>
</aside>

<div id="admin-backdrop" class="fixed inset-0 bg-ink/50 z-30 hidden lg:hidden"></div>

<div class="flex-1 lg:ml-0 min-h-screen">
  <header class="bg-mist/90 backdrop-blur border-b border-earth-100 sticky top-0 z-20">
    <div class="px-5 sm:px-8 h-16 flex items-center justify-between">
      <button id="admin-menu-toggle" class="lg:hidden w-10 h-10 rounded-full border border-forest-900/20 text-forest-900 flex items-center justify-center">
        <i class="fa-solid fa-bars"></i>
      </button>
      <div class="hidden lg:block">
        <h1 class="font-serif text-2xl text-forest-900"><?= e($page_title ?? 'Dashboard') ?></h1>
      </div>
      <div class="flex items-center gap-3 text-sm">
        <span class="hidden sm:inline text-earth-500">Signed in as</span>
        <span class="font-medium text-forest-900"><?= e(admin_username()) ?></span>
        <span class="w-9 h-9 rounded-full bg-forest-900 text-gold-500 flex items-center justify-center"><i class="fa-solid fa-user text-sm"></i></span>
      </div>
    </div>
  </header>

  <div class="px-5 sm:px-8 py-8">
    <div class="lg:hidden mb-5">
      <h1 class="font-serif text-2xl text-forest-900"><?= e($page_title ?? 'Dashboard') ?></h1>
    </div>
<!-- PHP Conditional Check -->
    <?php if (!empty($errorMessage)): ?>
        <div class="alert alert-danger d-flex align-items-center" role="alert">
            <!-- Optional: Bootstrap Icon -->
            <svg class="bi flex-shrink-0 me-2" width="24" height="24" role="img" aria-label="Danger:"><use xlink:href="#exclamation-triangle-fill"/></svg>
            <div>
                <!-- htmlspecialchars prevents XSS attacks if user input is tied to the error -->
                <?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        </div>
    <?php endif; ?>