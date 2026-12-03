<?php
require_once __DIR__ . '/includes/init.php'; require_once __DIR__ . '/includes/product_card.php'; require_once __DIR__ . '/includes/listing.php';
$st = $pdo->prepare("SELECT * FROM education_levels WHERE slug=? AND status='active'"); $st->execute([$_GET['slug'] ?? '']); $level = $st->fetch();
if (!$level) { http_response_code(404); $pageTitle = 'Level not found'; require __DIR__ . '/includes/header.php'; page_hero('Level not found'); echo '<div class="container section"><div class="empty-state"><i class="bi bi-mortarboard"></i><p class="mt-3">This student level is not available.</p><a class="btn btn-primary" href="' . url('students.php') . '">All student levels</a></div></div>'; require __DIR__ . '/includes/footer.php'; exit; }
$pageTitle = $level['name']; $metaDesc = (string)$level['description'];
$pk = fetch_packages('k.level_id=?', [$level['id']]);
require __DIR__ . '/includes/header.php';
page_hero($level['name'], ['Students' => 'students.php'], trim($level['age_hint'] . ' - ' . $level['description'], ' -'));
if ($pk): ?>
<section class="section section-tint pb-4"><div class="container"><div class="section-head"><div><span class="eyebrow">Package</span><h2><?= e($level['name']) ?> package</h2></div></div><div class="row g-4"><?php foreach ($pk as $k) package_card($k, 'col-md-6 col-lg-4', 6); ?></div></div></section>
<?php endif; ?>
<div class="container pt-4"><div class="d-flex flex-wrap gap-2"><?php foreach ($pdo->query("SELECT name,slug FROM education_levels WHERE status='active' ORDER BY display_order") as $lv): ?><a class="level-pill <?= $lv['slug'] === $level['slug'] ? 'active' : '' ?>" href="<?= url('student-level.php?slug=' . urlencode($lv['slug'])) ?>"><?= e($lv['name']) ?></a><?php endforeach; ?></div></div>
<?php render_listing(null, $level); require __DIR__ . '/includes/quote_modal.php'; require __DIR__ . '/includes/footer.php'; ?>
