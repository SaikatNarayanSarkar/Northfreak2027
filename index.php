<?php

require_once __DIR__ . '/includes/db.php';
$recent_blogs = $pdo->query("SELECT * FROM blogs ORDER BY created_at DESC LIMIT 3")->fetchAll();

$page_title = null;
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/snowfall.php';
//include __DIR__ . '/includes/valentines.php';
?>

<!-- ============== HERO ============== -->
<section class="relative hero-cover min-h-[100vh] flex items-center">
  <div class="max-w-7xl mx-auto px-5 sm:px-8 w-full pt-32 pb-24 text-mist">
    <span class="eyebrow rise" style="color:#e8d8a8">North India · North-East India · West India · South India</span>
    <h1 class="rise delay-1 font-serif text-5xl sm:text-6xl lg:text-7xl leading-[1.05] mt-4 max-w-4xl">
      Experience Places<br>
      <span class="italic text-gold-400">Like a Local</span>
    </h1>
    <p class="rise delay-2 mt-6 max-w-xl text-mist/80 text-lg leading-relaxed">
      - Homestays · Hotels · Tour Packages · Travel Journals -
    </p>
    <div class="rise delay-3 mt-10 flex flex-wrap gap-4">
      <a href="<?= SITE_URL ?>/packages.php" class="btn-gold">
        Explore Packages <i class="fa-solid fa-arrow-right"></i>
      </a>
      <a href="<?= SITE_URL ?>/contact.php" class="inline-flex items-center gap-2 px-6 py-3 rounded-full border border-mist/40 text-mist hover:bg-mist hover:text-forest-900 transition">
        <i class="fa-solid fa-message"></i> Talk to a Host
      </a>
    </div>

    <!-- floating stats -->
    <div class="rise delay-3 hidden md:flex absolute bottom-10 right-8 gap-6 bg-mist/10 backdrop-blur-md border border-mist/20 rounded-2xl px-8 py-5">
      <div><div class="font-serif text-3xl text-gold-400">12+</div><div class="text-xs uppercase tracking-widest text-mist/70">Years hosting</div></div>
      <div class="w-px bg-mist/20"></div>
      <div><div class="font-serif text-3xl text-gold-400">10k+</div><div class="text-xs uppercase tracking-widest text-mist/70">Guests hosted</div></div>
      <div class="w-px bg-mist/20"></div>
      <div><div class="font-serif text-3xl text-gold-400">4.6★</div><div class="text-xs uppercase tracking-widest text-mist/70">Guest rating</div></div>
    </div>
  </div>
  <div class="absolute bottom-6 left-1/2 -translate-x-1/2 text-mist/70 text-xs uppercase tracking-widest flex flex-col items-center gap-2">
    <span>Scroll</span>
    <i class="fa-solid fa-arrow-down animate-bounce"></i>
  </div>
</section>

<!-- ============== ABOUT SNIPPET ============== -->
<section class="py-24 bg-mist">
  <div class="max-w-7xl mx-auto px-5 sm:px-8 grid lg:grid-cols-2 gap-16 items-center">
    <div data-animate class="relative">
      <img src="<?= SITE_URL ?>/assets/pics/homestay.jfif" alt="Homestay" class="rounded-2xl w-full object-cover h-[520px]">
      <div class="absolute -bottom-6 -right-6 bg-forest-900 text-mist p-6 rounded-2xl hidden md:block max-w-xs">
        <div class="text-gold-400 text-xs uppercase tracking-widest mb-2">A note from the host</div>
        <p class="font-serif italic text-lg leading-snug">"We don't run tours. We open our homes."</p>
        <div class="mt-3 text-sm text-mist/70">— Green Valley Homestay by Northfreak
            <p style="text-align:right"><small>Rishop, Kalimpong</small></p>
        </div>
              <a href="<?= SITE_URL ?>/package-detail.php?slug=green-valley-homestay-by-northfreak" target="_blank" style="margin-top: 10px;
                " 
                class="btn-gold inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-forest-700 
                text-xs">
                Book your Homestay</a>

      </div>
    </div>
    <div data-animate>
      <span class="eyebrow">Who we are</span>
      <h2 class="font-serif text-4xl sm:text-5xl text-forest-900 mt-3 leading-tight">
        Home isn't a place. <br>It's a feeling of<br><em class="text-earth-700">being welcomed</em>.
      </h2>
      <p class="mt-6 text-ink/75 leading-relaxed">
        NorthFreak began as a single wooden house tucked away in the picturesque village called Rishop. 
            Twelve years later, we’ve grown into a network of family homestays across Darjeeling and Gangtok. Today, each of our stays offers a unique vantage point, a distinct local story, and its own welcoming kitchen.
      </p>
      <p class="mt-4 text-ink/75 leading-relaxed">
        Our guides are locals, our meals come from the garden, and our itineraries are designed to slow you down. Come for the mountains. Stay for the people.
      </p>
      <div class="mt-8 grid grid-cols-2 gap-6 max-w-lg">
        <div class="flex gap-3"><span class="w-11 h-11 rounded-full bg-forest-100 text-forest-700 flex items-center justify-center"><i class="fa-solid fa-house-chimney"></i></span><div><div class="font-serif text-forest-900">Family Homestays</div><div class="text-xs text-earth-500">Not hotels</div></div></div>
        <div class="flex gap-3"><span class="w-11 h-11 rounded-full bg-forest-100 text-forest-700 flex items-center justify-center"><i class="fa-solid fa-leaf"></i></span><div><div class="font-serif text-forest-900">Farm-to-table</div><div class="text-xs text-earth-500">Fresh meals daily</div></div></div>
        <div class="flex gap-3"><span class="w-11 h-11 rounded-full bg-forest-100 text-forest-700 flex items-center justify-center"><i class="fa-solid fa-mountain"></i></span><div><div class="font-serif text-forest-900">Local guides</div><div class="text-xs text-earth-500">Born in these hills</div></div></div>
        <div class="flex gap-3"><span class="w-11 h-11 rounded-full bg-forest-100 text-forest-700 flex items-center justify-center"><i class="fa-solid fa-hand-holding-heart"></i></span><div><div class="font-serif text-forest-900">Fair tourism</div><div class="text-xs text-earth-500">Community-owned</div></div></div>
      </div>
    </div>
  </div>
</section>

<!-- ============== FEATURED PACKAGES ============== -->
<?php foreach ($categoryList as $catId => $catName): ?>
<?php
  $catName = e($catName);  
  $catId = (int)$catId;
  $featured = $pdo->prepare("SELECT * FROM packages WHERE featured=1 and category=:category ORDER BY id ASC LIMIT 4");
  $featured->execute(['category' => $catId]);
  $featured = $featured->fetchAll();
?>
<?php if($featured): ?>
  <section class="py-24 bg-earth-100/40">
      <div class="max-w-7xl mx-auto px-5 sm:px-8">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6 mb-12" data-animate>
          <div>
            <span class="eyebrow">Curated journeys</span>
            <h2 class="font-serif text-4xl sm:text-5xl text-forest-900 mt-3"><?= e($catName) ?> Packages</h2>
            <p class="mt-3 text-ink/70 max-w-xl">Handpicked routes shaped by seasons, local festivals, and the rhythms of the mountain.</p>
          </div>
          <a href="<?= SITE_URL ?>/packages.php?category=<?= $catId ?>" class="inline-flex items-center gap-2 text-forest-700 hover:text-forest-900 font-medium">
            View all packages <i class="fa-solid fa-arrow-right text-xs"></i>
          </a>
        </div>

        <div class="grid gap-8 md:grid-cols-2 lg:grid-cols-4">
          <?php foreach ($featured as $pkg): ?>
          <a href="<?= SITE_URL ?>/package-detail.php?slug=<?= e($pkg['slug']) ?>" class="card-hover group block bg-mist rounded-2xl overflow-hidden border border-earth-100" data-animate>
            <div class="relative h-56 overflow-hidden">
              <img src="<?= e($pkg['image_url']) ?>" alt="<?= e($pkg['title']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition duration-700">
              <div class="absolute top-3 left-3 bg-mist/95 text-forest-900 text-xs px-3 py-1 rounded-full font-medium">
                <i class="fa-solid fa-clock text-[10px] mr-1"></i><?= e($pkg['duration']) ?>
              </div>
            </div>
            <div class="p-5">
              <div class="text-xs uppercase tracking-widest text-earth-500 mb-2"><?= e($pkg['location']) ?></div>
              <h3 class="font-serif text-xl text-forest-900 leading-tight line-clamp-2 min-h-[3.4rem]"><?= e($pkg['title']) ?></h3>
              <p class="mt-3 text-sm text-ink/60 line-clamp-2"><?= e($pkg['short_description']) ?></p>
              <div class="mt-5 pt-5 border-t border-earth-100 flex items-center justify-between">
                <div>
                  <div class="text-xs text-earth-500">From</div>
                  <div class="font-serif text-2xl text-forest-900"><?= inr((int)$pkg['price']) ?></div>
                </div>
                <span class="inline-flex items-center gap-1.5 text-sm text-forest-700 font-medium group-hover:text-gold-600">
                  View <i class="fa-solid fa-arrow-right text-xs group-hover:translate-x-1 transition"></i>
                </span>
              </div>
            </div>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
<?php endif; ?>

    <?php endforeach; ?>
<!-- ============== TESTIMONIALS ============== -->
<section class="py-24 bg-forest-900 text-mist">
  <div class="max-w-6xl mx-auto px-5 sm:px-8">
    <div class="text-center mb-14" data-animate>
      <span class="eyebrow text-gold-400">Guest whispers</span>
      <h2 class="font-serif text-4xl sm:text-5xl mt-3">Words from our travellers</h2>
    </div>
    <div class="grid md:grid-cols-3 gap-8">
      <?php
        $reviews = [
          ['name'=>'Amrita','trip'=>'Jim Corbett-Nainital Trip, October','quote'=>'Everything was exceptionally well-planned. The itinerary was paced perfectly with no rush, allowing us to enjoy a truly relaxing and stress-free vacation.'],
          ['name'=>'Rama','trip'=>'Manali - Kasol Trip, September','quote'=>'The itinerary balanced lively spots in Manali and Solang Valley with peaceful riverside time and café stops in Kasol. Comfortable stays, timely transfers, and attentive coordination made the whole journey stress-free and memorable.'],
          ['name'=>'Tojamul','trip'=>'Darjeeling Offbeat Trip, December','quote'=>'Every detail thought of — permits, cars, meals for the kids. We just showed up and let West Bengal happen to us.']
        ];
        foreach ($reviews as $r):
      ?>
      <div class="bg-mist/5 backdrop-blur border border-mist/10 rounded-2xl p-7" data-animate>
        <i class="fa-solid fa-quote-left text-gold-500 text-2xl"></i>
        <p class="mt-4 font-serif italic text-lg leading-relaxed text-mist/90">"<?= e($r['quote']) ?>"</p>
        <div class="mt-6 pt-5 border-t border-mist/10">
          <div class="font-medium"><?= e($r['name']) ?></div>
          <div class="text-xs text-mist/60 mt-0.5"><?= e($r['trip']) ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============== RECENT JOURNAL ============== -->
<section class="py-24 bg-mist">
  <div class="max-w-7xl mx-auto px-5 sm:px-8">
    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6 mb-12" data-animate>
      <div>
        <span class="eyebrow">Field notes</span>
        <h2 class="font-serif text-4xl sm:text-5xl text-forest-900 mt-3">From our travel journal</h2>
      </div>
      <a href="<?= SITE_URL ?>/blogs.php" class="text-forest-700 font-medium hover:text-forest-900">Read all posts <i class="fa-solid fa-arrow-right text-xs ml-1"></i></a>
    </div>
    <div class="grid md:grid-cols-3 gap-8">
      <?php foreach ($recent_blogs as $b): ?>
      <a href="<?= SITE_URL ?>/blog-detail.php?slug=<?= e($b['slug']) ?>" class="card-hover block bg-mist rounded-2xl border border-earth-100 overflow-hidden" data-animate>
        <div class="h-52 overflow-hidden"><img src="<?= e($b['cover_image']) ?>" alt="" class="w-full h-full object-cover hover:scale-105 transition duration-700"></div>
        <div class="p-6">
          <div class="text-xs uppercase tracking-widest text-earth-500"><?= date('M j, Y', strtotime($b['created_at'])) ?> · <?= e($b['author']) ?></div>
          <h3 class="font-serif text-xl text-forest-900 mt-3 leading-snug line-clamp-2"><?= e($b['title']) ?></h3>
          <p class="mt-3 text-sm text-ink/60 line-clamp-3"><?= e($b['excerpt']) ?></p>
          <span class="mt-5 inline-flex items-center gap-1.5 text-sm font-medium text-forest-700">Read → </span>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
