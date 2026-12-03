<?php
require_once __DIR__ . '/includes/init.php'; require_login(); $u = current_user();
$s = $pdo->prepare('SELECT * FROM orders WHERE order_number=? AND user_id=?'); $s->execute([$_GET['n'] ?? '', $u['id']]); $o = $s->fetch();
if (!$o) { flash('warning', 'Order not found.'); redirect('my-orders.php'); }
if (is_post() && post('action') === 'cancel') {
    csrf_check();
    if ($o['status'] === 'pending') { $r = mb_substr(post('reason', 'Cancelled by customer'), 0, 300) ?: 'Cancelled by customer';
        $pdo->prepare("UPDATE orders SET status='cancelled', cancel_reason=? WHERE id=?")->execute([$r, $o['id']]);
        $pdo->prepare('INSERT INTO order_status_history (order_id,status,note) VALUES (?,?,?)')->execute([$o['id'], 'cancelled', $r]);
        notify_admin('order', 'Order ' . $o['order_number'] . ' cancelled by customer', $r, 'order-view.php?id=' . $o['id']); flash('success', 'Your order has been cancelled.'); }
    else flash('warning', 'This order can no longer be cancelled online. Please contact us.');
    redirect('order-details.php?n=' . urlencode($o['order_number']));
}
$items = $pdo->prepare('SELECT * FROM order_items WHERE order_id=?'); $items->execute([$o['id']]); $items = $items->fetchAll();
$hist = $pdo->prepare('SELECT * FROM order_status_history WHERE order_id=? ORDER BY id'); $hist->execute([$o['id']]); $hist = $hist->fetchAll();
$steps = ['pending' => ['Pending', 'hourglass-split'], 'confirmed' => ['Confirmed', 'check2'], 'processing' => ['Processing', 'gear'], 'ready_dispatched' => ['Ready / Dispatched', 'box-seam'], 'completed' => ['Completed', 'bag-check']];
$idx = array_search($o['status'], array_keys($steps), true);
$pageTitle = 'Order ' . $o['order_number'];
require __DIR__ . '/includes/header.php'; page_hero('Order ' . $o['order_number'], ['My orders' => 'my-orders.php']);
?>
<section class="section pt-5"><div class="container">
  <div class="panel mb-4"><?php if ($o['status'] === 'cancelled'): ?><div class="alert alert-danger mb-0"><b>Order cancelled.</b> <?= e($o['cancel_reason']) ?></div>
    <?php else: ?><ol class="timeline"><?php $i = 0; foreach ($steps as $k => [$lb, $ic]): $cls = $i < $idx ? 'done' : ($i === $idx ? 'done now' : ''); ?><li class="<?= $cls ?>"><div class="dot"><i class="bi bi-<?= $ic ?>"></i></div><?= $lb ?></li><?php $i++; endforeach; ?></ol><?php endif; ?></div>
  <div class="row g-4">
    <div class="col-lg-8"><div class="panel"><h2 class="h5 mb-3">Items</h2>
      <?php foreach ($items as $it): ?><div class="d-flex justify-content-between border-bottom py-2"><div><b><?= e($it['product_name']) ?></b><?= $it['variant_name'] ? ' <span class="text-muted">· ' . e($it['variant_name']) . '</span>' : '' ?><div class="small text-muted"><?= money($it['unit_price']) ?> × <?= (int)$it['quantity'] ?></div></div><b><?= money2($it['line_total']) ?></b></div><?php endforeach; ?>
      <div class="mt-3 ms-auto" style="max-width:300px"><div class="d-flex justify-content-between"><span>Subtotal</span><span><?= money2($o['subtotal']) ?></span></div>
        <?php if ($o['discount_amount'] > 0): ?><div class="d-flex justify-content-between text-success"><span>Discount<?= $o['coupon_code'] ? ' (' . e($o['coupon_code']) . ')' : '' ?></span><span>− <?= money2($o['discount_amount']) ?></span></div><?php endif; ?>
        <?php if ($o['delivery_fee'] > 0): ?><div class="d-flex justify-content-between"><span>Delivery</span><span><?= money2($o['delivery_fee']) ?></span></div><?php endif; ?>
        <?php if ($o['tax_amount'] > 0): ?><div class="d-flex justify-content-between"><span>Tax</span><span><?= money2($o['tax_amount']) ?></span></div><?php endif; ?>
        <div class="d-flex justify-content-between fw-bold fs-5 border-top mt-2 pt-2"><span>Total</span><span><?= money2($o['total_amount']) ?></span></div></div></div></div>
    <div class="col-lg-4"><?php if (($o['payment_status'] ?? '') === 'paid'): ?><a class="btn btn-success w-100 mb-3" href="<?= url('invoice.php?n=' . urlencode($o['order_number'])) ?>"><i class="bi bi-printer me-1"></i>Print Invoice / Save PDF</a><?php endif; ?><div class="panel mb-4"><h2 class="h5 mb-3">Details</h2><dl class="mb-0 small">
      <dt>Status</dt><dd><?= badge($o['status'], ORDER_STATUS) ?></dd><dt>Placed</dt><dd><?= dt($o['created_at']) ?></dd><dt>Contact</dt><dd><?= e($o['customer_name']) ?> · <?= e($o['phone']) ?></dd>
      <dt><?= $o['delivery_method'] === 'delivery' ? 'Delivery address' : 'Pickup' ?></dt><dd><?= $o['delivery_method'] === 'delivery' ? nl2br(e($o['delivery_address'])) : 'Collect from the shop' ?></dd>
      <dt>Payment</dt><dd><?= $o['payment_method'] === 'pay_at_shop' ? 'Pay at shop' : ($o['payment_method'] === 'safepay' ? 'Safepay online' : 'Cash on delivery') ?> · <?= ucfirst($o['payment_status']) ?></dd><?php if ($o['order_notes']): ?><dt>Notes</dt><dd><?= e($o['order_notes']) ?></dd><?php endif; ?></dl></div>
      <?php if ($o['status'] === 'pending'): ?><form method="post" class="panel" onsubmit="return confirm('Cancel this order?')"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><label class="form-label small">Need to cancel? Tell us why (optional)</label><input class="form-control mb-2" name="reason" maxlength="300"><button class="btn btn-outline-danger w-100">Cancel order</button></form><?php endif; ?>
      <div class="panel mt-4"><h2 class="h6">Updates</h2><?php foreach (array_reverse($hist) as $h): ?><div class="small border-start border-3 ps-3 mb-2" style="border-color:var(--ark-gold)!important"><b><?= e(ORDER_STATUS[$h['status']][0] ?? $h['status']) ?></b><div class="text-muted"><?= dt($h['created_at']) ?><?= $h['note'] ? ' - ' . e($h['note']) : '' ?></div></div><?php endforeach; ?></div></div>
  </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
