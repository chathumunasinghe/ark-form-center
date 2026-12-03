<?php
require_once __DIR__ . '/includes/init.php'; require_once __DIR__ . '/includes/product_card.php'; require_login();
$pageTitle = 'Wishlist'; $u = current_user();
$items = fetch_products('p.id IN (SELECT product_id FROM wishlists WHERE user_id=?)', [$u['id']], 'p.name ASC');
require __DIR__ . '/includes/header.php'; page_hero('My Wishlist', [], 'Products you have saved for later.');
?>
<section class="section"><div class="container" data-wish-page>
<?php if (!$items): ?><div class="empty-state"><i class="bi bi-heart"></i><h3 class="h5 mt-3">Your wishlist is empty</h3><p>Tap the heart on any product to save it here.</p><a class="btn btn-primary" href="<?= url('products.php') ?>">Browse products</a></div>
<?php else: ?><div class="row g-4"><?php foreach ($items as $p) product_card($p); ?></div><?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
