<?php
require_once __DIR__ . '/includes/init.php'; require_once __DIR__ . '/includes/product_card.php';
$pageTitle = 'Students'; $metaDesc = 'Stationery and packages for every student level - Preschool to Higher Education.';
$levels = $pdo->query("SELECT l.*, (SELECT COUNT(*) FROM product_levels pl JOIN products p ON p.id=pl.product_id AND p.status='published' WHERE pl.level_id=l.id) n, (SELECT COUNT(*) FROM packages k WHERE k.level_id=l.id AND k.status='active') kn FROM education_levels l WHERE l.status='active' ORDER BY display_order")->fetchAll();
$pk = fetch_packages("k.audience='student'"); $offers = fetch_offers('student');
$popular = fetch_products("p.id IN (SELECT product_id FROM product_levels)", [], 'p.is_featured DESC, p.view_count DESC', 8);
require __DIR__ . '/includes/header.php';
page_hero('Students', [], 'Stationery, school supplies and packages for every stage - from Preschool to Higher Education.');
?>
<section class="section"><div class="container">
  <div class="section-head"><div><span class="eyebrow">Find your level</span><h2>Choose your education level</h2><p>Each level shows suitable products and ready-made packages, so students and parents can find the right items quickly.</p></div></div>
  <div class="row g-3 row-cols-2 row-cols-md-3 row-cols-xl-4">
    <?php foreach ($levels as $l): ?><div class="col"><a class="level-card" href="<?= url('student-level.php?slug=' . urlencode($l['slug'])) ?>"><span class="lv-ic"><i class="bi <?= e($l['icon']) ?>"></i></span><h3><?= e($l['name']) ?></h3><small><?= e($l['age_hint']) ?></small><p class="small text-muted mb-1"><?= e($l['description']) ?></p><small><b><?= (int)$l['n'] ?></b> products · <b><?= (int)$l['kn'] ?></b> package<?= $l['kn'] == 1 ? '' : 's' ?></small><span class="go">View products <i class="bi bi-arrow-right"></i></span></a></div><?php endforeach; ?>
  </div>
</div></section>
<section class="section section-tint" id="packages"><div class="container">
  <div class="section-head"><div><span class="eyebrow">Student packages</span><h2>Packages for every level</h2><p>Normal price, package price and your saving - shown clearly in PKR.</p></div></div>
  <?php if (!$pk): ?><div class="empty-state"><i class="bi bi-box2-heart"></i><p class="mt-3">Student packages will appear here soon.</p></div><?php endif; ?>
  <div class="row g-4"><?php foreach ($pk as $k) package_card($k, 'col-md-6 col-xl-3', 4); ?></div>
</div></section>
<?php if ($offers): ?><section class="section"><div class="container"><div class="section-head"><div><span class="eyebrow">Offers</span><h2>Student offers</h2></div><a class="link-arrow" href="<?= url('offers.php') ?>">All offers <i class="bi bi-arrow-right"></i></a></div><div class="row g-4"><?php foreach (array_slice($offers, 0, 3) as $o) offer_card($o, false, 'col-lg-4'); ?></div></div></section><?php endif; ?>
<?php if ($popular): ?><section class="section section-tint"><div class="container"><div class="section-head"><div><span class="eyebrow">Popular</span><h2>Popular with students</h2></div><a class="link-arrow" href="<?= url('products.php') ?>">All products <i class="bi bi-arrow-right"></i></a></div><div class="row g-4"><?php foreach ($popular as $p) product_card($p); ?></div></div></section><?php endif; ?>
<?php require __DIR__ . '/includes/quote_modal.php'; require __DIR__ . '/includes/footer.php'; ?>
