<?php
require_once __DIR__ . '/_auth.php'; require_staff('orders');
$id = (int)($_GET['id'] ?? 0); $s = $pdo->prepare('SELECT o.*, u.email account_email FROM orders o LEFT JOIN users u ON u.id=o.user_id WHERE o.id=?'); $s->execute([$id]); $o = $s->fetch();
if (!$o) { flash('danger', 'Order not found.'); redirect('admin/orders.php'); }
if (is_post()) {
    csrf_check(); $a = post('action'); $me = current_user();
    if ($a === 'status') {
        $new = post('status'); $note = mb_substr(post('note'), 0, 300);
        if (!isset(ORDER_STATUS[$new])) flash('danger', 'Invalid status.');
        elseif ($new === 'cancelled' && $note === '') flash('danger', 'Please enter a reason to cancel an order.');
        elseif ($new !== $o['status']) {
            $pdo->prepare('UPDATE orders SET status=?, cancel_reason=? WHERE id=?')->execute([$new, $new === 'cancelled' ? $note : $o['cancel_reason'], $id]);
            $pdo->prepare('INSERT INTO order_status_history (order_id,status,note,changed_by) VALUES (?,?,?,?)')->execute([$id, $new, $note ?: null, $me['id']]);
            if ($new === 'completed' && $o['payment_status'] === 'unpaid' && post('mark_paid') === '1') { $pdo->prepare("UPDATE orders SET payment_status='paid' WHERE id=?")->execute([$id]); $pdo->prepare("UPDATE payments SET status='paid', paid_at=NOW() WHERE order_id=?")->execute([$id]); }
            log_activity('order_status', 'orders', $id, $o['order_number'] . ': ' . $o['status'] . ' → ' . $new); flash('success', 'Order status updated.');
        } else flash('info', 'Status unchanged.');
    } elseif ($a === 'payment') {
        $ps = post('payment_status'); $pm = post('payment_method'); $ref = mb_substr(post('reference'), 0, 120);
        if (in_array($ps, ['unpaid', 'paid', 'refunded'], true) && in_array($pm, ['cash_on_delivery', 'pay_at_shop', 'safepay'], true)) {
            $pdo->prepare('UPDATE orders SET payment_status=?, payment_method=? WHERE id=?')->execute([$ps, $pm, $id]);
            $pdo->prepare('UPDATE payments SET status=?, method=?, reference=?, paid_at=IF(?=\'paid\', COALESCE(paid_at,NOW()), NULL) WHERE order_id=?')->execute([$ps, $pm, $ref ?: null, $ps, $id]);
            log_activity('payment', 'orders', $id, $o['order_number'] . ' → ' . $ps); flash('success', 'Payment details saved.'); }
    } elseif ($a === 'notes') { $pdo->prepare('UPDATE orders SET admin_notes=? WHERE id=?')->execute([post('admin_notes') ?: null, $id]); log_activity('order_note', 'orders', $id, $o['order_number']); flash('success', 'Internal notes saved.'); }
    redirect('admin/order-view.php?id=' . $id);
}
$items = $pdo->prepare('SELECT * FROM order_items WHERE order_id=?'); $items->execute([$id]); $items = $items->fetchAll();
$hist = $pdo->prepare('SELECT h.*, u.full_name FROM order_status_history h LEFT JOIN users u ON u.id=h.changed_by WHERE order_id=? ORDER BY h.id DESC'); $hist->execute([$id]); $hist = $hist->fetchAll();
$pay = $pdo->prepare('SELECT * FROM payments WHERE order_id=?'); $pay->execute([$id]); $pay = $pay->fetch();
admin_header('Order ' . $o['order_number'], 'orders', '<a class="btn btn-light" href="' . admin_url('orders.php') . '"><i class="bi bi-arrow-left"></i> Orders</a><button class="btn btn-outline-primary no-print" data-print><i class="bi bi-printer"></i> Print</button>');
?>
<div class="row g-3">
  <div class="col-lg-8">
    <div class="card-a mb-3"><div class="d-flex justify-content-between align-items-center mb-2"><h2 class="mb-0">Items</h2><?= badge($o['status'], ORDER_STATUS) ?></div>
      <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Product</th><th>Unit price</th><th>Qty</th><th class="text-end">Total</th></tr></thead><tbody>
      <?php foreach ($items as $it): ?><tr><td><b><?= e($it['product_name']) ?></b><?= $it['variant_name'] ? '<div class="small text-muted">' . e($it['variant_name']) . '</div>' : '' ?></td><td><?= money2($it['unit_price']) ?></td><td><?= (int)$it['quantity'] ?></td><td class="text-end"><?= money2($it['line_total']) ?></td></tr><?php endforeach; ?></tbody></table></div>
      <div class="ms-auto mt-3" style="max-width:300px"><div class="d-flex justify-content-between"><span>Subtotal</span><span><?= money2($o['subtotal']) ?></span></div>
        <?php if ($o['discount_amount'] > 0): ?><div class="d-flex justify-content-between text-success"><span>Discount <?= e($o['coupon_code']) ?></span><span>− <?= money2($o['discount_amount']) ?></span></div><?php endif; ?>
        <?php if ($o['delivery_fee'] > 0): ?><div class="d-flex justify-content-between"><span>Delivery</span><span><?= money2($o['delivery_fee']) ?></span></div><?php endif; ?>
        <?php if ($o['tax_amount'] > 0): ?><div class="d-flex justify-content-between"><span>Tax</span><span><?= money2($o['tax_amount']) ?></span></div><?php endif; ?>
        <div class="d-flex justify-content-between fw-bold fs-5 border-top pt-2 mt-2"><span>Total</span><span><?= money2($o['total_amount']) ?></span></div></div></div>
    <div class="card-a no-print"><h2>Status history</h2><?php foreach ($hist as $h): ?><div class="tl-a"><b><?= e(ORDER_STATUS[$h['status']][0] ?? $h['status']) ?></b> <span class="text-muted small">· <?= dt($h['created_at']) ?><?= $h['full_name'] ? ' · ' . e($h['full_name']) : '' ?></span><?= $h['note'] ? '<div class="small">' . e($h['note']) . '</div>' : '' ?></div><?php endforeach; ?></div>
  </div>
  <div class="col-lg-4">
    <div class="card-a mb-3"><h2>Customer</h2><dl class="detail-list mb-0"><dt>Name</dt><dd><?= e($o['customer_name']) ?></dd><dt>Phone</dt><dd><a href="tel:<?= e($o['phone']) ?>"><?= e($o['phone']) ?></a></dd><dt>Email</dt><dd><?= e($o['email'] ?: $o['account_email'] ?: '-') ?></dd>
      <dt><?= $o['delivery_method'] === 'delivery' ? 'Delivery address' : 'Pickup' ?></dt><dd><?= $o['delivery_method'] === 'delivery' ? nl2br(e($o['delivery_address'])) : 'Customer will collect from shop' ?></dd><?php if ($o['order_notes']): ?><dt>Customer notes</dt><dd><?= e($o['order_notes']) ?></dd><?php endif; ?><dt>Placed</dt><dd class="mb-0"><?= dt($o['created_at']) ?></dd></dl></div>
    <form method="post" class="card-a mb-3 no-print"><?= csrf_field() ?><input type="hidden" name="action" value="status"><h2>Update status</h2>
      <select class="form-select mb-2" name="status"><?php foreach (ORDER_STATUS as $k => [$l]): ?><option value="<?= $k ?>" <?= $o['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
      <input class="form-control mb-2" name="note" maxlength="300" placeholder="Note / cancellation reason">
      <?php if ($o['payment_status'] === 'unpaid'): ?><div class="form-check small mb-2"><input class="form-check-input" type="checkbox" name="mark_paid" value="1" id="mp"><label class="form-check-label" for="mp">Also mark as paid when completed</label></div><?php endif; ?>
      <button class="btn btn-primary w-100">Update</button><?php if ($o['cancel_reason']): ?><div class="small text-danger mt-2">Cancel reason: <?= e($o['cancel_reason']) ?></div><?php endif; ?></form>
    <form method="post" class="card-a mb-3 no-print"><?= csrf_field() ?><input type="hidden" name="action" value="payment"><h2>Payment</h2>
      <select class="form-select mb-2" name="payment_method"><option value="pay_at_shop" <?= $o['payment_method'] === 'pay_at_shop' ? 'selected' : '' ?>>Pay at shop</option><option value="cash_on_delivery" <?= $o['payment_method'] === 'cash_on_delivery' ? 'selected' : '' ?>>Cash on delivery</option><option value="safepay" <?= $o['payment_method'] === 'safepay' ? 'selected' : '' ?>>Safepay online</option></select>
      <select class="form-select mb-2" name="payment_status"><?php foreach (['unpaid', 'paid', 'refunded'] as $x): ?><option value="<?= $x ?>" <?= $o['payment_status'] === $x ? 'selected' : '' ?>><?= ucfirst($x) ?></option><?php endforeach; ?></select>
      <input class="form-control mb-2" name="reference" maxlength="120" placeholder="Receipt / reference (optional)" value="<?= e($pay['reference'] ?? '') ?>"><button class="btn btn-outline-primary w-100">Save payment</button></form>
    <form method="post" class="card-a no-print"><?= csrf_field() ?><input type="hidden" name="action" value="notes"><h2>Internal notes</h2><textarea class="form-control mb-2" name="admin_notes" rows="3" placeholder="Visible to staff only"><?= e($o['admin_notes']) ?></textarea><button class="btn btn-outline-primary w-100">Save notes</button></form>
  </div>
</div>
<?php admin_footer();
