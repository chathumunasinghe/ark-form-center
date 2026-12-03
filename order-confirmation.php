<?php
require_once __DIR__ . '/includes/init.php'; require_login(); $u = current_user();
$s = $pdo->prepare('SELECT * FROM orders WHERE order_number=? AND user_id=?'); $s->execute([$_GET['n'] ?? '', $u['id']]); $o = $s->fetch();
if (!$o) { flash('warning', 'Order not found.'); redirect('my-orders.php'); }
$requestedDelivery = ''; if (!empty($o['order_notes']) && preg_match('/Customer requested delivery date:\s*(.+)/', $o['order_notes'], $dmatches)) $requestedDelivery = trim($dmatches[1]);
$pageTitle = 'Order confirmed';
require __DIR__ . '/includes/header.php'; page_hero('Order Confirmation');
?>
<section class="section"><div class="container" style="max-width:720px"><div class="panel text-center p-4 p-md-5">
  <div class="order-ok"><i class="bi bi-check-lg"></i></div>
  <h2 class="h3">Thank you, <?= e(explode(' ', $o['customer_name'])[0]) ?>!</h2>
  <p class="text-muted">Your order has been placed. Keep your order number for reference.</p>
  <div class="code-box mx-auto mb-3" style="font-size:1.3rem"><?= e($o['order_number']) ?></div>
  <div class="row text-start g-3 my-3">
    <div class="col-sm-6"><small class="text-muted">Total</small><div class="fw-bold fs-5"><?= money2($o['total_amount']) ?></div></div>
    <div class="col-sm-6"><small class="text-muted">Payment</small><div class="fw-bold"><?= $o['payment_method'] === 'pay_at_shop' ? 'Pay at shop' : ($o['payment_method'] === 'safepay' ? 'Safepay online' : 'Cash on delivery') ?></div></div>
    <div class="col-sm-6"><small class="text-muted">Method</small><div class="fw-bold"><?= $o['delivery_method'] === 'delivery' ? 'Home delivery' : 'Pick up from shop' ?></div></div><?php if ($requestedDelivery && $o['delivery_method'] === 'delivery'): ?><div class="col-12"><div class="alert alert-info mb-0 text-start"><i class="bi bi-calendar-check me-2"></i><strong>Requested delivery date:</strong> <?= e($requestedDelivery) ?><div class="small mt-1">Our team will confirm the delivery arrangement.</div></div></div><?php endif; ?>
    <div class="col-sm-6"><small class="text-muted">Status</small><div><?= badge($o['status'], ORDER_STATUS) ?></div></div></div>
  <div class="d-flex gap-2 justify-content-center flex-wrap"><?php if (($o['payment_status'] ?? '') === 'paid'): ?><a class="btn btn-success" href="<?= url('invoice.php?n=' . urlencode($o['order_number'])) ?>"><i class="bi bi-printer me-1"></i>Print Invoice</a><?php endif; ?><a class="btn btn-primary" href="<?= url('order-details.php?n=' . urlencode($o['order_number'])) ?>">Track order</a><a class="btn btn-outline-primary" href="<?= url('products.php') ?>">Continue shopping</a></div>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
