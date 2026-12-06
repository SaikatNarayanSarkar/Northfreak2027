<?php
require_once __DIR__ . '/config.php';
$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($page_title) ? e($page_title) . ' — ' . SITE_NAME : SITE_NAME . ' — ' . SITE_TAGLINE ?></title>
<meta name="description" content="Premium homestays and curated tour experiences across West Bengal, North India. Journey with locals.">
<script src="https://cdn.tailwindcss.com"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/custom.css">
<script>
tailwind.config = {
  theme: {
    extend: {
      colors: {
        forest: { 50:'#f0f5f0', 100:'#dbe8dc', 300:'#8fb098', 500:'#4a7856', 700:'#2d5a3d', 900:'#1f3a2b' },
        earth:  { 100:'#f0ebe0', 300:'#c9b28a', 500:'#8a6a3b', 700:'#6b4423' },
        gold:   { 400:'#d9b872', 500:'#c9a961', 600:'#a88742' },
        mist:   '#faf7f2',
        ink:    '#2a2a26',
      },
      fontFamily: {
        serif: ['"Playfair Display"', 'Georgia', 'serif'],
        sans:  ['Inter', 'system-ui', 'sans-serif'],
      },
    }
  }
}
</script>
</head>
<body class="font-sans bg-mist text-ink antialiased">

<header id="site-header" class="fixed top-0 inset-x-0 z-50 transition-all duration-500 <?= ($current === 'index.php') ? 'bg-transparent' : 'bg-mist/95 backdrop-blur border-b border-earth-100' ?>">
  <div class="max-w-7xl mx-auto px-5 sm:px-8 h-32 flex items-center justify-between">
    <a href="<?= SITE_URL ?>/index.php" class="flex items-center gap-3 group">
      <span class="w-[176px] h-32 rounded-full flex items-center justify-center">
        <!-- <i class="fa-solid fa-mountain-sun text-lg"></i> -->
         <img src="<?= SITE_URL ?>/assets/pics/logo.png" alt="NorthFreak Logo">
      </span>
      <!-- <span class="flex flex-col leading-tight">
        <span class="font-serif text-lg text-forest-900 group-hover:text-forest-700 transition">NorthFreak</span>
        <span class="text-[10px] tracking-[0.25em] uppercase text-earth-500">Tour & Travels</span>
      </span> -->
    </a>

    <nav class="hidden lg:flex items-center gap-9 text-sm font-medium">
      <a href="<?= SITE_URL ?>/index.php" class="nav-link <?= $current==='index.php'?'is-active':'' ?>">Home</a>
      <a href="<?= SITE_URL ?>/packages.php" class="nav-link <?= in_array($current,['packages.php','package-detail.php'])?'is-active':'' ?>">Packages</a>
      <a href="<?= SITE_URL ?>/blogs.php" class="nav-link <?= in_array($current,['blogs.php','blog-detail.php'])?'is-active':'' ?>">Journal</a>
      <a href="<?= SITE_URL ?>/contact.php" class="nav-link <?= $current==='contact.php'?'is-active':'' ?>">Contact</a>
      <a href="<?= SITE_URL ?>/packages.php" class="ml-3 inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-forest-900 text-mist text-sm hover:bg-forest-700 transition">
        Plan a Journey <i class="fa-solid fa-arrow-right text-xs"></i>
      </a>
    </nav>

    <button id="nav-toggle" class="lg:hidden w-11 h-11 rounded-full border border-forest-900/20 text-forest-900 flex items-center justify-center" aria-label="Toggle menu">
      <i class="fa-solid fa-bars"></i>
    </button>
  </div>

  <div id="mobile-nav" class="lg:hidden hidden bg-mist border-t border-earth-100">
    <div class="px-5 py-6 space-y-4 text-forest-900">
      <a href="<?= SITE_URL ?>/index.php" class="block py-2 font-medium">Home</a>
      <a href="<?= SITE_URL ?>/packages.php" class="block py-2 font-medium">Packages</a>
      <a href="<?= SITE_URL ?>/blogs.php" class="block py-2 font-medium">Journal</a>
      <a href="<?= SITE_URL ?>/contact.php" class="block py-2 font-medium">Contact</a>
      <a href="<?= SITE_URL ?>/packages.php" class="block mt-2 text-center py-3 rounded-full bg-forest-900 text-mist">Plan a Journey</a>
    </div>
  </div>
</header>

<main class="<?= ($current === 'index.php') ? '' : 'pt-32' ?>">
