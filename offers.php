<?php
require_once __DIR__ . '/includes/init.php';
$pageTitle = 'Offers & Discounts'; $metaDesc = 'Current promotions and coupon codes at ARK Form Center.';
$aud = $_GET['audience'] ?? 'all'; if (!in_array($aud, ['all', 'student', 'office'], true)) $aud = 'all';
$live = fetch_offers($aud);
$past = array_filter($pdo->query("SELECT * FROM offers WHERE status='active' ORDER BY expires_at DESC")->fetchAll(), fn($o) => !offer_is_live($o) && $o['expires_at'] && strtotime($o['expires_at']) < time() && ($aud === 'all' || in_array($o['audience'], [$aud, 'all'], true)));
require __DIR__ . '/includes/header.php';
page_hero('Offers & Discounts', [], 'Copy a coupon code and apply it in your cart. All amounts in PKR.');
?>
<section class="section pt-5"><div class="container">
  <ul class="nav pill-tabs mb-4"><?php foreach (['all' => 'All offers', 'student' => 'For students', 'office' => 'For offices'] as $k => $lb): ?><li class="nav-item"><a class="nav-link <?= $aud === $k ? 'active' : '' ?>" href="?audience=<?= $k ?>"><?= $lb ?></a></li><?php endforeach; ?></ul>
  <?php if (!$live): ?><div class="empty-state"><i class="bi bi-percent"></i><h3 class="h5 mt-3">No active offers right now</h3><p>Check back soon, or browse our packages for bundled savings.</p><a class="btn btn-primary" href="<?= url('packages.php') ?>">View packages</a></div><?php endif; ?>
  <div class="row g-4"><?php foreach ($live as $o) offer_card($o, false); ?></div>
  <?php if ($past): ?><h2 class="h4 mt-5 mb-3">Past offers</h2><div class="row g-4"><?php foreach ($past as $o) offer_card($o, true); ?></div><?php endif; ?>
  <div class="panel mt-5"><h3 class="h5">How to use a coupon</h3><ol class="mb-0 text-muted"><li>Log in and add products to your cart.</li><li>Enter the coupon code in the cart and press Apply.</li><li>The discount is calculated automatically if your cart meets the offer conditions (dates, minimum order, eligible products).</li></ol></div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
