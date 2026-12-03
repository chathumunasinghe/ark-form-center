<?php
require_once __DIR__ . '/includes/init.php';
$pageTitle = 'Packages & Deals'; $metaDesc = 'Student packages and office bundles from ARK Form Center.';
$aud = $_GET['audience'] ?? 'all'; if (!in_array($aud, ['all', 'student', 'office', 'general'], true)) $aud = 'all';
$lvl = $_GET['level'] ?? '';
$levels = $pdo->query("SELECT id,name,slug FROM education_levels WHERE status='active' ORDER BY display_order")->fetchAll();
$where = '1'; $par = [];
if ($aud !== 'all') { $where = 'k.audience=?'; $par[] = $aud; }
if ($aud === 'student' && $lvl !== '') { $where .= ' AND l.slug=?'; $par[] = $lvl; }
$pk = fetch_packages($where, $par);
require __DIR__ . '/includes/header.php';
page_hero('Packages & Deals', [], 'Ready-made bundles that cost less than buying items one by one - prices in PKR.');
?>
<section class="section pt-5"><div class="container">
  <ul class="nav pill-tabs mb-3"><?php foreach (['all' => ['All packages', 'boxes'], 'student' => ['Student packages', 'mortarboard'], 'office' => ['Office packages', 'briefcase'], 'general' => ['Gift & other', 'gift']] as $k => [$lb, $ic]): ?><li class="nav-item"><a class="nav-link <?= $aud === $k ? 'active' : '' ?>" href="?audience=<?= $k ?>"><i class="bi bi-<?= $ic ?>"></i> <?= $lb ?></a></li><?php endforeach; ?></ul>
  <?php if ($aud === 'student'): ?><div class="d-flex flex-wrap gap-2 mb-4"><a class="level-pill <?= $lvl === '' ? 'active' : '' ?>" href="?audience=student">All levels</a><?php foreach ($levels as $l): ?><a class="level-pill <?= $lvl === $l['slug'] ? 'active' : '' ?>" href="?audience=student&level=<?= e($l['slug']) ?>"><?= e($l['name']) ?></a><?php endforeach; ?></div><?php else: ?><div class="mb-4"></div><?php endif; ?>
  <?php if (!$pk): ?><div class="empty-state"><i class="bi bi-box2-heart"></i><h3 class="h5 mt-3">No packages here right now</h3><p>New bundles are added regularly. Ask us about a custom package.</p><a class="btn btn-primary" href="<?= url('contact.php') ?>">Ask for a custom package</a></div><?php endif; ?>
  <div class="row g-4"><?php foreach ($pk as $k) package_card($k, 'col-md-6 col-xl-4', 8); ?></div>
</div></section>
<?php require __DIR__ . '/includes/quote_modal.php'; require __DIR__ . '/includes/footer.php'; ?>
