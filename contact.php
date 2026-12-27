<?php
require_once __DIR__ . '/includes/db.php';
$page_title = 'Contact';
$sent = !empty($_GET['sent']);
include __DIR__ . '/includes/header.php';
?>

<section class="pt-16 pb-10 bg-earth-100/40">
  <div class="max-w-7xl mx-auto px-5 sm:px-8">
    <span class="eyebrow">Say hello</span>
    <h1 class="font-serif text-4xl sm:text-6xl text-forest-900 mt-3 leading-tight">Get in Touch</h1>
    <p class="mt-4 max-w-2xl text-ink/70 leading-relaxed">
      Have a question, a custom trip in mind, or want to say hi? Our team in Northfreak office reads every note personally.
    </p>
  </div>
</section>

<section class="py-16">
  <div class="max-w-7xl mx-auto px-5 sm:px-8 grid lg:grid-cols-2 gap-12">
    <!-- Form -->
    <div>
      <!-- Map -->
      <div  class="rounded-2xl overflow-hidden border border-earth-100">
        <div class="mapouter" style="position:relative; text-align:right;  height:380px;">
          <div class="gmap_canvas" style="overflow:hidden; background:none!important; height:-webkit-fill-available;">
            <iframe width="500px" height="450px" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?q=SAIKAT+TOUR+%26+TRAVELS+Gazole%2C+Malda%2C+West+Bengal%2C+732124&amp;z=14&amp;t=m&amp;hl=en&amp;output=embed"></iframe>
          </div>
          <a href="https://norsumediagroup.com/embed-google-map-website-free" target="_blank" rel="noopener noreferrer" class="gme-generated-link">Embed Map on Website for Free</a>
          <style>
          .mapouter{position:relative;text-align:right;} .gmap_canvas{overflow:hidden;background:none!important;} .gmap_canvas iframe{width:100%;height:100%;} .mapouter a{display:block;font-size:0.85em;text-align:center;padding:5px 0;color:#6c757d;text-decoration:none;} .gme-generated-link{display:none!important;}
          </style>
        </div>
      </div>
    </div>

    <!-- Details -->
    <div class="space-y-6">
      <div class="bg-forest-900 text-mist rounded-2xl p-8">
        <h3 class="font-serif text-2xl mb-6 text-gold-400">Reach us directly</h3>
        <ul class="space-y-5">
          <li class="flex gap-4"><span class="w-11 h-11 rounded-full bg-mist/10 flex items-center justify-center text-gold-400 shrink-0"><i class="fa-solid fa-location-dot"></i></span>
            <div><div class="text-xs uppercase tracking-widest text-mist/60">Visit us</div><div class="mt-1"><?= e(CONTACT_ADDRESS) ?></div></div></li>
          <li class="flex gap-4"><span class="w-11 h-11 rounded-full bg-mist/10 flex items-center justify-center text-gold-400 shrink-0"><i class="fa-solid fa-phone"></i></span>
            <div><div class="text-xs uppercase tracking-widest text-mist/60">Call / WhatsApp</div><div class="mt-1"><?= e(CONTACT_PHONE) ?></div></div></li>
          <li class="flex gap-4"><span class="w-11 h-11 rounded-full bg-mist/10 flex items-center justify-center text-gold-400 shrink-0"><i class="fa-solid fa-envelope"></i></span>
            <div><div class="text-xs uppercase tracking-widest text-mist/60">Email</div><div class="mt-1"><?= e(CONTACT_EMAIL) ?></div></div></li>
          <li class="flex gap-4"><span class="w-11 h-11 rounded-full bg-mist/10 flex items-center justify-center text-gold-400 shrink-0"><i class="fa-solid fa-clock"></i></span>
            <div><div class="text-xs uppercase tracking-widest text-mist/60">Office hours</div><div class="mt-1">Mon – Sat · 9 AM to 8 PM IST</div></div></li>
        </ul>
      </div>

    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
