<?php
require_once __DIR__ . '/includes/init.php'; require_login(); $u = current_user(); $pageTitle = 'My orders';
$s = $pdo->prepare('SELECT o.*, (SELECT SUM(quantity) FROM order_items WHERE order_id=o.id) qty FROM orders o WHERE user_id=? ORDER BY created_at DESC'); $s->execute([$u['id']]); $orders = $s->fetchAll();
require __DIR__ . '/includes/header.php'; page_hero('My Orders', ['My account' => 'profile.php']);
?>
<section class="section pt-5"><div class="container">
<?php if (!$orders): ?><div class="empty-state"><i class="bi bi-receipt"></i><h3 class="h5 mt-3">No orders yet</h3><a class="btn btn-primary" href="<?= url('products.php') ?>">Start shopping</a></div>
<?php else: ?><div class="panel p-0 overflow-hidden"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead class="table-light"><tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($orders as $o): ?><tr><td class="fw-semibold"><?= e($o['order_number']) ?></td><td><?= dt($o['created_at'], 'd M Y') ?></td><td><?= (int)$o['qty'] ?></td><td><?= money2($o['total_amount']) ?></td><td><?= badge($o['status'], ORDER_STATUS) ?></td><td class="text-end"><?php if (($o['payment_status'] ?? '') === 'paid'): ?><a class="btn btn-sm btn-success me-1" href="<?= url('invoice.php?n=' . urlencode($o['order_number'])) ?>" title="Print invoice"><i class="bi bi-printer"></i></a><?php endif; ?><a class="btn btn-sm btn-outline-primary" href="<?= url('order-details.php?n=' . urlencode($o['order_number'])) ?>">View</a></td></tr><?php endforeach; ?>
  </tbody></table></div></div><?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
