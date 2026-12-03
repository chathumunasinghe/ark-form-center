<?php
require_once __DIR__ . '/includes/init.php';
// The welcome intro is shown only after a successful sign-in, never on ordinary home navigation.
require_once __DIR__ . '/includes/product_card.php';
$pageTitle = 'Home'; $bodyClass = 'home';
$metaDesc = 'ARK Form Center, Hyderabad - stationery, office supplies, forms and printing for students and businesses.';
$banners = $pdo->query("SELECT * FROM banners WHERE status='active' ORDER BY display_order, id")->fetchAll();
if (!$banners) $banners = [['title' => setting('hero_title'), 'subtitle' => setting('hero_subtitle'), 'button_text' => 'Shop now', 'button_link' => 'products.php', 'image_path' => 'assets/img/banners/hero-1.jpg']];
$cats = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id AND p.status='published') AS n FROM categories c WHERE c.status='active' ORDER BY display_order, name")->fetchAll();
$featured = fetch_products('p.is_featured=1', [], 'p.view_count DESC', 8);
$levels = $pdo->query("SELECT l.*, (SELECT COUNT(*) FROM product_levels pl JOIN products p ON p.id=pl.product_id AND p.status='published' WHERE pl.level_id=l.id) AS n FROM education_levels l WHERE l.status='active' ORDER BY display_order")->fetchAll();
$stuPk = fetch_packages("k.audience='student'", [], 4); $offPk = fetch_packages("k.audience='office'", [], 4);
$offers = array_slice(fetch_offers('all'), 0, 3);
$reviews = $pdo->query("SELECT customer_name, rating, title, comment FROM reviews WHERE status='approved' ORDER BY created_at DESC LIMIT 3")->fetchAll();
$faqs = $pdo->query("SELECT * FROM faqs WHERE status='published' ORDER BY display_order, id LIMIT 5")->fetchAll();
$wa = wa_digits();
require __DIR__ . '/includes/header.php';
?>
<section class="ark-video-hero" aria-label="ARK stationery delivery animation">
  <video class="ark-video-hero__media" autoplay muted loop playsinline preload="auto" disablepictureinpicture poster="<?= asset('img/banners/ark-ai-van-hero.webp') ?>" aria-label="An ARK stationery delivery van bringing school and office supplies">
    <source src="<?= asset('video/ark-form-center-hero.mp4') ?>?v=49" type="video/mp4">
    Your browser cannot play this video.
  </video>
  <div class="ark-video-hero__shade"></div>
  <div class="container ark-video-hero__content">
    <span class="ark-video-hero__eyebrow"><i class="bi bi-stars"></i> A brighter place for school &amp; work</span>
    <?php
      $videoTitle = setting('home_video_title', 'Make every school & work day |brighter.');
      $videoTitleParts = explode('|', $videoTitle, 2);
      $videoPrimary = setting('home_video_cta_link', 'products.php');
      $videoSecondary = setting('home_video_secondary_link', 'packages.php');
      $videoHref = static fn(string $path): string => preg_match('#^https://#i', $path) ? $path : url($path);
    ?>
    <h1><?= e($videoTitleParts[0]) ?><?php if (isset($videoTitleParts[1])): ?> <span><?= e($videoTitleParts[1]) ?></span><?php endif; ?></h1>
    <p><?= e(setting('home_video_subtitle', 'Discover stationery, school essentials, office supplies and ready-made packages - all in one place.')) ?></p>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-warning btn-lg fw-bold" href="<?= e($videoHref($videoPrimary)) ?>"><?= e(setting('home_video_cta_text', 'Explore products')) ?> <i class="bi bi-arrow-right ms-1"></i></a>
      <a class="btn btn-light btn-lg fw-semibold" href="<?= e($videoHref($videoSecondary)) ?>"><?= e(setting('home_video_secondary_text', 'View packages')) ?></a>
    </div>
  </div>
  <div class="ark-video-hero__tag"><i class="bi bi-truck"></i> <?= e(setting('home_video_tag', 'Supplies for students & offices')) ?></div>
</section>
<section class="feature-strip"><div class="container"><div class="row g-0">
  <div class="col-6 col-lg-3 fs-col"><div class="fs-item"><i class="bi bi-shield-check"></i><div><b>Premium Quality</b><span>Products</span></div></div></div>
  <div class="col-6 col-lg-3 fs-col"><div class="fs-item"><i class="bi bi-truck"></i><div><b>Fast &amp; Reliable</b><span>Service</span></div></div></div>
  <div class="col-6 col-lg-3 fs-col"><div class="fs-item"><i class="bi bi-headset"></i><div><b>Dedicated</b><span>Support</span></div></div></div>
  <div class="col-6 col-lg-3 fs-col"><div class="fs-item"><i class="bi bi-people"></i><div><b>Your Trusted</b><span>Stationery Partner</span></div></div></div>
</div></div></section>


<section class="section">
  <div class="container"><div class="row align-items-center g-5">
    <div class="col-lg-5"><div class="welcome-media"><img src="<?= asset('img/site/about.jpg') ?>" alt="Inside a well-stocked stationery shop" loading="lazy"></div></div>
    <div class="col-lg-7">
      <span class="eyebrow">Everything for learning &amp; creating</span>
      <h2 class="display-font mt-2" style="font-size:clamp(1.8rem,3vw,2.6rem)">Your one-stop form &amp; stationery solution in Hyderabad</h2>
      <p class="text-muted fs-5">From a student’s first exercise book to an office’s files, forms and printing supplies - find everything in one place, compare packages, use offers and order online or request a quote.</p>
      <ul class="check-list"><li><i class="bi bi-check-circle-fill"></i><span>Products grouped by category <b>and</b> by student level, from Preschool to Higher Education.</span></li><li><i class="bi bi-check-circle-fill"></i><span>Ready-made student packages and office bundles with clear savings in PKR.</span></li><li><i class="bi bi-check-circle-fill"></i><span>Custom forms, bulk orders and quotations handled personally by our team.</span></li></ul>
      <div class="d-flex flex-wrap gap-2"><a class="btn btn-primary btn-lg" href="<?= url('products.php') ?>">Browse products</a><a class="btn btn-outline-primary btn-lg" href="<?= url('about.php') ?>">About us</a></div>
      <div class="mini-stats"><div class="mini-stat"><i class="bi bi-mortarboard"></i><b>Students</b></div><div class="mini-stat"><i class="bi bi-briefcase"></i><b>Offices</b></div><div class="mini-stat"><i class="bi bi-printer"></i><b>Forms &amp; Printing</b></div></div>
    </div>
  </div></div>
</section>

<?php if ($cats): ?>
<section class="section section-tint"><div class="container">
  <div class="section-head"><div><span class="eyebrow">Categories</span><h2>Shop by category</h2><p>Every product belongs to one clear category.</p></div><a class="link-arrow" href="<?= url('products.php') ?>">All products <i class="bi bi-arrow-right"></i></a></div>
  <div class="row g-4 row-cols-2 row-cols-md-3 row-cols-xl-4">
    <?php foreach ($cats as $c): ?><div class="col"><a class="cat-tile" href="<?= url('category.php?slug=' . urlencode($c['slug'])) ?>"><div class="cat-arch"><img src="<?= img($c['image_path']) ?>" alt="" loading="lazy"></div><h3><?= e($c['name']) ?></h3><small><?= (int)$c['n'] ?> item<?= $c['n'] == 1 ? '' : 's' ?></small></a></div><?php endforeach; ?>
    <?php if (count($cats) % 4 !== 0): ?><div class="col"><a class="cat-tile all-tile" href="<?= url('products.php') ?>"><div class="cat-arch"><i class="bi bi-grid-3x3-gap"></i></div><h3>All products</h3><small>Browse the full catalogue</small></a></div><?php endif; ?>
  </div>
</div></section>
<?php endif; ?>

<?php if ($featured): ?>
<section class="section"><div class="container">
  <div class="section-head"><div><span class="eyebrow">Featured</span><h2>Popular products</h2><p>Customer favourites from across the catalogue.</p></div><a class="link-arrow" href="<?= url('products.php') ?>">View all <i class="bi bi-arrow-right"></i></a></div>
  <div class="row g-4"><?php foreach ($featured as $p) product_card($p); ?></div>
</div></section>
<?php endif; ?>

<section class="section section-tint"><div class="container">
  <div class="section-head"><div><span class="eyebrow">For students &amp; parents</span><h2>Shop by student level</h2><p>Pick your level to see suitable products and ready-made packages.</p></div><a class="link-arrow" href="<?= url('students.php') ?>">Students section <i class="bi bi-arrow-right"></i></a></div>
  <div class="row g-3 row-cols-2 row-cols-md-3 row-cols-xl-4">
    <?php foreach ($levels as $l): ?><div class="col"><a class="level-card" href="<?= url('student-level.php?slug=' . urlencode($l['slug'])) ?>"><span class="lv-ic"><i class="bi <?= e($l['icon']) ?>"></i></span><h3><?= e($l['name']) ?></h3><small><?= e($l['age_hint']) ?> · <?= (int)$l['n'] ?> products</small><span class="go">View products <i class="bi bi-arrow-right"></i></span></a></div><?php endforeach; ?>
  </div>
</div></section>

<?php if ($stuPk || $offPk): ?>
<section class="section"><div class="container">
  <div class="section-head"><div><span class="eyebrow">Packages</span><h2>Packages that save you money</h2><p>Ready-made bundles with the normal price, package price and your saving shown clearly.</p></div><a class="link-arrow" href="<?= url('packages.php') ?>">All packages <i class="bi bi-arrow-right"></i></a></div>
  <ul class="nav pill-tabs mb-4" role="tablist"><li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabStu" type="button"><i class="bi bi-mortarboard"></i> Student packages</button></li><li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabOff" type="button"><i class="bi bi-briefcase"></i> Office packages</button></li></ul>
  <div class="tab-content">
    <div class="tab-pane fade show active" id="tabStu"><div class="row g-4"><?php foreach ($stuPk as $k) package_card($k, 'col-md-6 col-xl-3', 4); ?></div><div class="text-center mt-4"><a class="btn btn-outline-primary" href="<?= url('students.php#packages') ?>">See all student packages</a></div></div>
    <div class="tab-pane fade" id="tabOff"><div class="row g-4"><?php foreach ($offPk as $k) package_card($k, 'col-md-6 col-xl-3', 4); ?></div><div class="text-center mt-4"><a class="btn btn-outline-primary" href="<?= url('office.php#packages') ?>">See all office packages</a></div></div>
  </div>
</div></section>
<?php endif; ?>

<?php if ($offers): ?>
<section class="section section-tint"><div class="container">
  <div class="section-head"><div><span class="eyebrow">Offers &amp; discounts</span><h2>Current offers</h2><p>Copy a coupon code and apply it in your cart.</p></div><a class="link-arrow" href="<?= url('offers.php') ?>">All offers <i class="bi bi-arrow-right"></i></a></div>
  <div class="row g-4"><?php foreach ($offers as $o) offer_card($o, false, 'col-lg-4'); ?></div>
</div></section>
<?php endif; ?>

<section class="section"><div class="container"><div class="band"><div class="row g-0 align-items-stretch">
  <div class="col-lg-6"><div class="band-body">
    <span class="eyebrow" style="color:var(--ark-gold)">For offices &amp; businesses</span>
    <h2 class="display-font mt-2" style="font-size:clamp(1.7rem,3vw,2.4rem)">Office supplies, files &amp; printing - in bulk</h2>
    <p>Equip your team with stationery, files and folders, printing supplies and desk accessories. Ask about bulk pricing and custom forms.</p>
    <ul class="check-list"><li><i class="bi bi-check-circle-fill"></i><span>Files, folders, paper, ink and toner</span></li><li><i class="bi bi-check-circle-fill"></i><span>Bulk purchase offers and quotations</span></li><li><i class="bi bi-check-circle-fill"></i><span>Custom business forms, invoice books and receipts</span></li></ul>
    <div class="d-flex flex-wrap gap-2"><a class="btn btn-gold btn-lg" href="<?= url('office.php') ?>">Explore office supplies</a><?php if (current_user() && current_user()['role'] === 'customer'): ?><a class="btn btn-outline-light btn-lg" href="<?= url('office.php') ?>">Request bulk quote</a><?php else: ?><a class="btn btn-outline-light btn-lg" href="<?= url('login.php?next=' . rawurlencode('office.php')) ?>"><i class="bi bi-lock me-1"></i> Login for bulk quote</a><?php endif; ?></div>
  </div></div>
  <div class="col-lg-6"><div class="band-media"><img src="<?= asset('img/site/office-band.jpg') ?>" alt="Office files and folders" loading="lazy"></div></div>
</div></div></div></section>

<section class="section section-tint"><div class="container">
  <div class="section-head"><div><span class="eyebrow">Why us</span><h2>Why choose <?= e(setting('business_name')) ?></h2></div></div>
  <div class="row g-4">
    <?php foreach ([['bi-eye', 'Clear information', 'Prices in PKR and availability are shown plainly. Where a price depends on your job, we say “Enquire for price” and quote you properly.'], ['bi-grid-1x2', 'Easy to find', 'Browse by category or by student level, search by keyword and sort by price or newest.'], ['bi-tags', 'Packages & offers', 'Student packages, office bundles and coupon codes with the saving clearly shown.'], ['bi-headset', 'Personal service', 'Every enquiry, quotation and order is reviewed by our team, who contact you directly.'], ['bi-shield-lock', 'Secure accounts', 'Your details and order history are protected behind a secure login.'], ['bi-bag-check', 'Shop your way', 'Order online for pickup or delivery, or ask for a quote on bulk and custom work.']] as [$ic, $t, $d]): ?>
    <div class="col-md-6 col-lg-4"><div class="why-item h-100 border rounded-4 bg-white p-3"><div class="ic"><i class="bi <?= $ic ?>"></i></div><div><h4><?= e($t) ?></h4><p><?= e($d) ?></p></div></div></div>
    <?php endforeach; ?>
  </div>
</div></section>

<?php if ($reviews): ?>
<section class="section"><div class="container">
  <div class="section-head"><div><span class="eyebrow">Reviews</span><h2>What customers say</h2></div></div>
  <div class="row g-4"><?php foreach ($reviews as $r): ?><div class="col-md-4"><div class="review-card"><?= stars((float)$r['rating']) ?><?php if ($r['title']): ?><h4 class="h6 mt-2"><?= e($r['title']) ?></h4><?php endif; ?><p class="mb-3"><?= e($r['comment']) ?></p><b>- <?= e($r['customer_name']) ?></b> <span class="badge text-bg-success ms-1">Verified buyer</span></div></div><?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<section class="section <?= $reviews ? 'section-tint' : '' ?>" id="contact"><div class="container"><div class="row g-5">
  <div class="col-lg-5">
    <span class="eyebrow">FAQ</span><h2 class="display-font mt-2 mb-3" style="font-size:clamp(1.7rem,3vw,2.3rem)">Quick answers</h2>
    <div class="accordion" id="faqPrev"><?php foreach ($faqs as $i => $f): ?>
      <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button <?= $i ? 'collapsed' : '' ?>" data-bs-toggle="collapse" data-bs-target="#fq<?= $i ?>"><?= e($f['question']) ?></button></h3>
      <div id="fq<?= $i ?>" class="accordion-collapse collapse <?= $i ? '' : 'show' ?>" data-bs-parent="#faqPrev"><div class="accordion-body"><?= nl2br(e($f['answer'])) ?></div></div></div><?php endforeach; ?></div>
    <a href="<?= url('faqs.php') ?>" class="btn btn-outline-primary mt-3">All FAQs</a>
  </div>
  <div class="col-lg-7">
    <span class="eyebrow">Contact</span><h2 class="display-font mt-2 mb-3" style="font-size:clamp(1.7rem,3vw,2.3rem)">Get in touch</h2>
    <div class="row g-3 mb-4">
      <div class="col-sm-6"><a class="info-tile" href="<?= tel_link() ?>"><span class="ic ic-phone"><i class="bi bi-telephone-fill"></i></span><div><small>Phone</small><b><?= e(setting('business_phone', 'To be confirmed')) ?></b></div></a></div>
      <div class="col-sm-6"><a class="info-tile" href="<?= $wa ? 'https://wa.me/' . e($wa) : '#' ?>" <?= $wa ? 'target="_blank" rel="noopener"' : '' ?>><span class="ic ic-wa"><i class="bi bi-whatsapp"></i></span><div><small>WhatsApp</small><b><?= e(setting('business_whatsapp', 'To be confirmed')) ?></b></div></a></div>
      <div class="col-sm-6"><a class="info-tile" href="mailto:<?= e(setting('business_email')) ?>"><span class="ic ic-mail"><i class="bi bi-envelope-fill"></i></span><div><small>Email</small><b><?= e(setting('business_email', 'To be confirmed')) ?></b></div></a></div>
      <div class="col-sm-6"><a class="info-tile" href="<?= e(setting('map_link', '#')) ?>" target="_blank" rel="noopener"><span class="ic ic-loc"><i class="bi bi-geo-alt-fill"></i></span><div><small>Location</small><b><?= e(setting('business_city')) ?></b></div></a></div>
    </div>
    <div class="panel"><h3 class="h5 mb-3">Send a quick enquiry</h3>
      <form method="post" action="<?= url('enquiry.php') ?>" class="needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="back" value="<?= e(url('index.php#contact')) ?>">
        <div class="row g-2"><div class="col-md-6"><input class="form-control" name="full_name" placeholder="Full name *" required minlength="2"></div><div class="col-md-6"><input class="form-control" name="phone" placeholder="Phone number *" required></div>
        <div class="col-md-6"><input class="form-control" type="email" name="email" placeholder="Email (optional)"></div><div class="col-md-6"><select class="form-select" name="enquiry_type"><?php foreach (ENQ_TYPES as $k => $lb): ?><option value="<?= $k ?>"><?= e($lb) ?></option><?php endforeach; ?></select></div>
        <div class="col-12"><textarea class="form-control" name="message" rows="3" placeholder="How can we help? *" required minlength="5"></textarea></div><div class="col-12"><button class="btn btn-ark"><i class="bi bi-send"></i> Send enquiry</button></div></div></form></div>
  </div>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
