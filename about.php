<?php
require_once __DIR__ . '/includes/init.php';
$pageTitle = 'About Us'; $metaDesc = 'About ARK Form Center, Hyderabad.';
$cats = $pdo->query("SELECT name, slug, image_path FROM categories WHERE status='active' ORDER BY display_order, name")->fetchAll();
require __DIR__ . '/includes/header.php';
page_hero('About Us', [], setting('tagline'));
?>
<section class="section about-refined"><div class="container"><div class="row align-items-center g-5">
  <div class="col-lg-5"><div class="photo-card"><img src="<?= asset('img/site/about.jpg') ?>" alt="Inside a stationery shop" loading="lazy"></div></div>
  <div class="col-lg-7 about-copy">
    <span class="text-orange fw-bold text-uppercase small" style="letter-spacing:.14em">Who we are</span>
    <h2 class="display-font mt-2 mb-3" style="font-size:clamp(1.8rem,3vw,2.6rem)"><?= e(setting('business_name')) ?> - <?= e(setting('business_city', 'Hyderabad, Sindh')) ?></h2>
    <p class="lead text-muted"><?= nl2br(e(setting('about_intro'))) ?></p>
    <?php if (setting('about_mission') !== ''): ?><div class="why-item"><div class="ic"><i class="bi bi-bullseye"></i></div><div><h4>Our mission</h4><p><?= nl2br(e(setting('about_mission'))) ?></p></div></div><?php endif; ?>
    <?php if (setting('about_values') !== ''): ?><div class="why-item"><div class="ic"><i class="bi bi-stars"></i></div><div><h4>Values &amp; service approach</h4><p><?= nl2br(e(setting('about_values'))) ?></p></div></div><?php endif; ?>
    <div class="d-flex gap-2 flex-wrap mt-4"><a class="btn btn-primary btn-lg" href="<?= url('products.php') ?>">Browse products</a><a class="btn btn-outline-primary btn-lg" href="<?= url('contact.php') ?>">Contact us</a></div>
  </div>
</div></div></section>
<?php if (hours_list()): ?>
<section class="section section-tint"><div class="container"><div class="hours-about-card"><div class="hours-about-intro"><span class="eyebrow"><i class="bi bi-clock me-1"></i> Plan your visit</span><h2>Opening hours</h2><p>Visit us for school stationery, office essentials and friendly service.</p></div><div class="hours-about-table"><?= hours_table(false) ?></div></div></div></section>
<?php endif; ?>
<section class="section section-tint about-refined"><div class="container">
  <div class="section-head"><div><h2>What you’ll find with us</h2><p>From school essentials to office supplies and custom forms.</p></div></div>
  <div class="row g-4 row-cols-2 row-cols-md-3 row-cols-lg-6"><?php foreach ($cats as $c): ?><div class="col"><a class="cat-tile" href="<?= url('category.php?slug=' . urlencode($c['slug'])) ?>"><div class="cat-arch"><img src="<?= img($c['image_path']) ?>" alt="" loading="lazy"></div><h3 class="h6 mt-3"><?= e($c['name']) ?></h3></a></div><?php endforeach; ?></div>
</div></section>
<section class="section about-refined"><div class="container"><div class="row g-4 text-center">
  <div class="col-md-4"><div class="panel h-100"><i class="bi bi-patch-check fs-1 text-orange"></i><h3 class="h5 mt-2">Quality products</h3><p class="text-muted mb-0">A carefully organised range for work, school and creativity.</p></div></div>
  <div class="col-md-4"><div class="panel h-100"><i class="bi bi-truck fs-1 text-orange"></i><h3 class="h5 mt-2">Pickup or delivery</h3><p class="text-muted mb-0">Choose what suits you at checkout. Details confirmed by our team.</p></div></div>
  <div class="col-md-4"><div class="panel h-100"><i class="bi bi-headset fs-1 text-orange"></i><h3 class="h5 mt-2">Dedicated support</h3><p class="text-muted mb-0">Real people reply to every enquiry and quotation request.</p></div></div>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
