<?php
require_once __DIR__ . '/includes/init.php'; require_login();
$u = current_user(); $t = cart_totals();
if (!$t['items']) { flash('info', 'Your cart is empty.'); redirect('cart.php'); }
$pageTitle = 'Checkout'; $errs = [];
$hoursByDay = []; foreach (hours_list() as $hr) $hoursByDay[strtolower($hr['day'])] = $hr;
$todayKey = strtolower(date('l')); $todaySchedule = $hoursByDay[$todayKey] ?? null;
$shopClosedToday = $todaySchedule ? !empty($todaySchedule['closed']) : ($todayKey === 'sunday');
$nextOpenDate = null;
for ($i=1; $i<=7; $i++) { $candidate = new DateTimeImmutable('today +' . $i . ' days', new DateTimeZone('Asia/Karachi')); $key = strtolower($candidate->format('l')); $row = $hoursByDay[$key] ?? null; $closed = $row ? !empty($row['closed']) : ($key === 'sunday'); if (!$closed) { $nextOpenDate = $candidate->format('Y-m-d'); break; } }
$deliveryDate = (string)($_POST['delivery_date'] ?? ($nextOpenDate ?: date('Y-m-d', strtotime('+1 day'))));
$methods = []; if (setting('payment_shop', '1') === '1') $methods['pay_at_shop'] = ['Pay at shop', 'shop']; if (setting('payment_cod', '1') === '1') $methods['cash_on_delivery'] = ['Cash on delivery', 'cash-coin']; if (SAFEPAY_ENABLED) $methods['safepay'] = ['Pay online securely with Safepay (Card / Wallet)', 'credit-card'];
if (!$methods) $methods['pay_at_shop'] = ['Pay at shop', 'shop'];
$addrs = $pdo->prepare('SELECT * FROM addresses WHERE user_id=? ORDER BY is_default DESC, id DESC'); $addrs->execute([$u['id']]); $addrs = $addrs->fetchAll();
$dflt = $addrs[0] ?? null;
if (is_post()) {
    csrf_check();
    $name = post('customer_name'); $phone = post('phone'); $email = post('email'); $dm = post('delivery_method') === 'pickup' ? 'pickup' : 'delivery'; $addr = post('delivery_address'); $notes = post('order_notes'); $pm = post('payment_method'); $deliveryDate = post('delivery_date');
    if (mb_strlen($name) < 2) $errs[] = 'Please enter your name.';
    if (!valid_phone($phone)) $errs[] = 'Please enter a valid phone number.';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errs[] = 'Please enter a valid email or leave it empty.';
    if ($dm === 'delivery' && mb_strlen($addr) < 8) $errs[] = 'Please enter your delivery address.';
    if ($dm === 'delivery' && $shopClosedToday) {
        $minDate = $nextOpenDate ?: date('Y-m-d', strtotime('+1 day'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $deliveryDate) || $deliveryDate < $minDate || strtotime($deliveryDate) === false) $errs[] = 'Please choose a delivery date on or after the next open day (' . date('d M Y', strtotime($minDate)) . ').';
    }
    if (!isset($methods[$pm])) $errs[] = 'Please choose a payment method.';
    if ($pm === 'cash_on_delivery' && $dm === 'pickup') $errs[] = 'Cash on delivery is only available with delivery. Choose “Pay at shop” for pickup.';
    if (!$errs) {
        $t = cart_totals(); $fee = delivery_fee_for($t['after'], $dm); $total = round($t['after'] + $t['tax'] + $fee, 2);
        $storedNotes = $notes;
        if ($dm === 'delivery' && $shopClosedToday) { $dateLabel = date('l, d M Y', strtotime($deliveryDate)); $storedNotes = trim(($notes ? $notes . "\n\n" : '') . 'Customer requested delivery date: ' . $dateLabel); }
        try {
            $pdo->beginTransaction();
            $no = new_order_number();
            if ($t['offer']) { $up = $pdo->prepare('UPDATE offers SET usage_count=usage_count+1 WHERE id=? AND (usage_limit IS NULL OR usage_count<usage_limit)'); $up->execute([$t['offer']['id']]); if (!$up->rowCount()) throw new RuntimeException('This coupon is no longer available. Please remove it and try again.'); }
            $pdo->prepare('INSERT INTO orders (order_number,user_id,customer_name,phone,email,delivery_method,delivery_address,order_notes,offer_id,coupon_code,subtotal,discount_amount,delivery_fee,tax_amount,total_amount,payment_method) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$no, $u['id'], $name, $phone, $email ?: null, $dm, $dm === 'delivery' ? $addr : null, $storedNotes ?: null, $t['offer']['id'] ?? null, $t['offer']['coupon_code'] ?? null, $t['subtotal'], $t['discount'], $fee, $t['tax'], $total, $pm]);
            $oid = (int)$pdo->lastInsertId();
            $ins = $pdo->prepare('INSERT INTO order_items (order_id,product_id,product_name,variant_name,unit_price,quantity,line_total) VALUES (?,?,?,?,?,?,?)');
            foreach ($t['items'] as $it) $ins->execute([$oid, $it['product_id'], $it['name'], $it['variant'], $it['unit'], $it['qty'], $it['line']]);
            $pdo->prepare('INSERT INTO order_status_history (order_id,status,note) VALUES (?,?,?)')->execute([$oid, 'pending', 'Order placed by customer']);
            $pdo->prepare("INSERT INTO payments (order_id,method,amount,status) VALUES (?,?,?, 'unpaid')")->execute([$oid, $pm, $total]);
            $pdo->commit();
        } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); $errs[] = $ex instanceof RuntimeException ? $ex->getMessage() : 'Sorry, we could not place your order. Please try again.'; if (APP_DEBUG && !($ex instanceof RuntimeException)) $errs[] = $ex->getMessage(); }
        if (!$errs) {
            cart_clear();
            $orderLines = []; foreach ($t['items'] as $orderedItem) { $orderLines[] = $orderedItem['name'] . ' × ' . (int)$orderedItem['qty'] . ' - ' . money2($orderedItem['line']); }
            $orderNotice = 'Order: ' . $no . "\nCustomer: " . $name . "\nPhone: " . $phone . "\nEmail: " . ($email ?: 'Not provided') . "\nDelivery: " . ($dm === 'pickup' ? 'Shop pickup' : $addr) . ($dm === 'delivery' && $shopClosedToday ? "\nRequested delivery date: " . date('l, d M Y', strtotime($deliveryDate)) : '') . "\nPayment: " . strtoupper(str_replace('_', ' ', $pm)) . "\nItems: " . implode("\n", $orderLines) . "\nTotal: " . money2($total);
            notify_admin('order', 'New order ' . $no, $orderNotice, 'order-view.php?id=' . $oid);
            if ($pm === 'safepay') {
                try {
                    $oQ = $pdo->prepare('SELECT * FROM orders WHERE id=? AND user_id=?'); $oQ->execute([$oid, $u['id']]); $oRow = $oQ->fetch();
                    $sp = safepay_start_checkout($oRow);
                    $pdo->prepare("UPDATE payments SET reference=? WHERE order_id=? AND method='safepay'")->execute([$sp['tracker'], $oid]);
                    redirect($sp['url']);
                } catch (Throwable $payErr) {
                    error_log('ARK Safepay checkout error: ' . $payErr->getMessage());
                    flash('warning', 'Your order was saved, but online checkout could not start. Please contact the shop to arrange payment.');
                    redirect('order-confirmation.php?n=' . urlencode($no));
                }
            }
            redirect('order-confirmation.php?n=' . urlencode($no));
        }
    }
}
$dmSel = $_POST['delivery_method'] ?? 'delivery'; $fee0 = delivery_fee_for($t['after'], 'delivery'); $base = $t['after'] + $t['tax'];
require __DIR__ . '/includes/header.php'; page_hero('Checkout', ['Cart' => 'cart.php']);
?>
<section class="section pt-5"><div class="container">
<?php foreach ($errs as $x): ?><div class="alert alert-danger py-2"><?= e($x) ?></div><?php endforeach; ?>
<form method="post" class="needs-validation" novalidate><?= csrf_field() ?><div class="row g-4">
  <div class="col-lg-7">
    <div class="panel mb-4"><h2 class="h5 mb-3"><span class="badge text-bg-primary rounded-circle me-2">1</span>Your details</h2><div class="row g-3">
      <div class="col-md-6"><label class="form-label">Full name *</label><input class="form-control" name="customer_name" required value="<?= e($_POST['customer_name'] ?? $u['full_name']) ?>"></div>
      <div class="col-md-6"><label class="form-label">Phone *</label><input class="form-control" name="phone" required value="<?= e($_POST['phone'] ?? $u['phone']) ?>"><div class="invalid-feedback">Enter a valid phone number.</div></div>
      <div class="col-12"><label class="form-label">Email <small class="text-muted">(optional)</small></label><input class="form-control" type="email" name="email" value="<?= e($_POST['email'] ?? $u['email']) ?>"></div></div></div>
    <div class="panel mb-4"><h2 class="h5 mb-3"><span class="badge text-bg-primary rounded-circle me-2">2</span>Delivery</h2>
      <div class="row g-2 mb-3">
        <div class="col-sm-6"><input type="radio" class="btn-check" name="delivery_method" id="dm1" value="delivery" <?= $dmSel === 'delivery' ? 'checked' : '' ?>><label class="btn btn-outline-primary w-100 py-3" for="dm1"><i class="bi bi-truck"></i> Home delivery</label></div>
        <div class="col-sm-6"><input type="radio" class="btn-check" name="delivery_method" id="dm2" value="pickup" <?= $dmSel === 'pickup' ? 'checked' : '' ?>><label class="btn btn-outline-primary w-100 py-3" for="dm2"><i class="bi bi-shop"></i> Pick up from shop</label></div></div>
      <div id="addressBox"><label class="form-label">Delivery address *</label><textarea class="form-control" id="delivery_address" name="delivery_address" rows="3"><?= e($_POST['delivery_address'] ?? ($dflt ? $dflt['address_line'] . ', ' . $dflt['city'] : '')) ?></textarea><div class="invalid-feedback">Please enter your delivery address.</div>
        <?php if ($addrs): ?><div class="mt-2 small text-muted">Saved: <?php foreach ($addrs as $a): ?><button type="button" class="btn btn-sm btn-light me-1" data-fill-address="<?= e($a['address_line'] . ', ' . $a['city']) ?>"><?= e($a['label']) ?></button><?php endforeach; ?></div><?php endif; ?>
        <?php if ($shopClosedToday): ?><div class="alert alert-warning mt-3 mb-0 delivery-closed-notice"><div class="fw-bold"><i class="bi bi-calendar-week me-1"></i> Shop closed today - delivery notice</div><div class="small mt-1">Our shop is closed today. Your order can still be placed, but delivery will be arranged for the next open day or a later date you choose. Please confirm your preferred delivery date below.</div><label class="form-label mt-3" for="deliveryDate">Preferred delivery date *</label><input class="form-control" type="date" id="deliveryDate" name="delivery_date" min="<?= e($nextOpenDate ?: date('Y-m-d', strtotime('+1 day'))) ?>" value="<?= e($deliveryDate) ?>" required><div class="form-text">Next available open day: <?= e($nextOpenDate ? date('l, d M Y', strtotime($nextOpenDate)) : 'Please contact the shop') ?>.</div></div><?php endif; ?></div></div>
    <div class="panel mb-4"><h2 class="h5 mb-3"><span class="badge text-bg-primary rounded-circle me-2">3</span>Payment &amp; notes</h2>
      <?php foreach ($methods as $k => [$lb, $ic]): ?><div class="form-check border rounded-3 p-3 ps-5 mb-2"><input class="form-check-input" type="radio" name="payment_method" id="pm_<?= $k ?>" value="<?= $k ?>" required <?= ($_POST['payment_method'] ?? array_key_first($methods)) === $k ? 'checked' : '' ?>><label class="form-check-label fw-semibold" for="pm_<?= $k ?>"><i class="bi bi-<?= $ic ?> me-1"></i><?= $lb ?></label></div><?php endforeach; ?>
      <?php if (!SAFEPAY_ENABLED): ?><div class="border rounded-3 p-3 mt-2 bg-light"><div class="d-flex gap-2 align-items-center"><i class="bi bi-credit-card-2-front fs-4 text-primary"></i><div><div class="fw-semibold">Online payment - Safepay</div><div class="small text-muted">Visa, Mastercard and supported local payment methods.</div></div></div><div class="small text-muted mt-2">Online checkout is temporarily unavailable because the shop's Safepay merchant API keys have not been configured. Please choose Pay at shop or Cash on delivery for now.</div></div><?php endif; ?>
      <div class="mt-3"><label class="form-label">Order notes <small class="text-muted">(optional)</small></label><textarea class="form-control" name="order_notes" rows="2" maxlength="500"><?= e($_POST['order_notes'] ?? '') ?></textarea></div></div>
  </div>
  <div class="col-lg-5"><div class="summary-card">
    <h2 class="h5 mb-3">Order summary</h2>
    <?php foreach ($t['items'] as $it): ?><div class="d-flex gap-3 mb-3"><img src="<?= img($it['image']) ?>" alt="" style="width:56px;height:56px;object-fit:cover;border-radius:.6rem"><div class="flex-fill small"><b><?= e($it['name']) ?></b><?= $it['variant'] ? '<div class="text-muted">' . e($it['variant']) . '</div>' : '' ?><div class="text-muted">Qty <?= (int)$it['qty'] ?></div></div><b class="small"><?= money($it['line']) ?></b></div><?php endforeach; ?>
    <div class="row-line"><span>Subtotal</span><b><?= money2($t['subtotal']) ?></b></div>
    <?php if ($t['discount'] > 0): ?><div class="row-line text-success"><span>Discount (<?= e($t['offer']['coupon_code']) ?>)</span><b>− <?= money2($t['discount']) ?></b></div><?php endif; ?>
    <?php if ($t['tax'] > 0): ?><div class="row-line"><span>Tax</span><b><?= money2($t['tax']) ?></b></div><?php endif; ?>
    <div class="row-line" id="feeRow" data-fee="<?= $fee0 ?>" <?= $fee0 > 0 ? '' : 'style="display:none"' ?>><span>Delivery fee</span><b><?= money2($fee0) ?></b></div>
    <div class="row-line total"><span>Total</span><span id="grandTotal" data-base="<?= $base ?>"><?= money2($base + ($dmSel === 'delivery' ? $fee0 : 0)) ?></span></div>
    <button class="btn btn-ark btn-lg w-100 mt-3"><i class="bi bi-check2-circle"></i> Place order</button>
    <p class="small text-muted mt-2 mb-0 text-center">Our team will confirm your order personally.</p>
  </div></div>
</div></form>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
