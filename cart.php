<?php
require_once __DIR__ . '/includes/init.php'; require_login();
$pageTitle = 'Your cart';
if (is_post()) {
    csrf_check(); $a = post('action');
    if ($a === 'update') { foreach (($_POST['qty'] ?? []) as $k => $q) cart_set_qty((string)$k, (int)$q); }
    elseif ($a === 'remove') { cart_remove(post('key')); flash('info', 'Item removed from your cart.'); }
    elseif ($a === 'clear') { cart_clear(); }
    elseif ($a === 'apply_coupon') {
        $t = cart_totals(); $r = coupon_check(post('coupon'), $t['items'], $t['subtotal']);
        if ($r['ok']) { cart_set_coupon(strtoupper(trim(post('coupon')))); flash('success', $r['msg']); } else flash('danger', $r['msg']);
    } elseif ($a === 'remove_coupon') { cart_set_coupon(null); flash('info', 'Coupon removed.'); }
    redirect('cart.php');
}
$t = cart_totals(); if ($t['coupon_msg']) flash('warning', $t['coupon_msg']);
require __DIR__ . '/includes/header.php'; page_hero('Shopping Cart');
?>
<section class="section pt-5"><div class="container">
<?php if (!$t['items']): ?>
  <div class="empty-state"><i class="bi bi-bag"></i><h3 class="h4 mt-3">Your cart is empty</h3><p>Browse our products and add what you need.</p><a class="btn btn-primary btn-lg" href="<?= url('products.php') ?>">Start shopping</a></div>
<?php else: ?>
<div class="row g-4">
  <div class="col-lg-8"><div class="panel">
    <form method="post" data-autosubmit><?= csrf_field() ?><input type="hidden" name="action" value="update">
    <?php foreach ($t['items'] as $it): ?>
      <div class="cart-line">
        <a href="<?= url('product-details.php?slug=' . urlencode($it['slug'])) ?>"><img src="<?= img($it['image']) ?>" alt=""></a>
        <div class="flex-fill"><a class="fw-semibold text-dark" href="<?= url('product-details.php?slug=' . urlencode($it['slug'])) ?>"><?= e($it['name']) ?></a><?php if ($it['variant']): ?><div class="small text-muted"><?= e($it['variant']) ?></div><?php endif; ?><div class="small text-muted"><?= money($it['unit']) ?> each</div>
          <button type="submit" form="rm-<?= md5($it['key']) ?>" class="btn btn-link btn-sm text-danger p-0 mt-1"><i class="bi bi-trash"></i> Remove</button></div>
        <div class="qty"><button type="button" data-qty="-1" aria-label="Decrease">−</button><input type="number" name="qty[<?= e($it['key']) ?>]" value="<?= (int)$it['qty'] ?>" min="1" max="99"><button type="button" data-qty="1" aria-label="Increase">+</button></div>
        <div class="fw-bold text-end" style="min-width:90px"><?= money($it['line']) ?></div>
      </div>
    <?php endforeach; ?>
    </form>
    <?php foreach ($t['items'] as $it): ?><form method="post" id="rm-<?= md5($it['key']) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="key" value="<?= e($it['key']) ?>"></form><?php endforeach; ?>
    <div class="d-flex justify-content-between mt-3 flex-wrap gap-2"><a href="<?= url('products.php') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left"></i> Continue shopping</a>
      <form method="post"><?= csrf_field() ?><button name="action" value="clear" class="btn btn-light" onclick="return confirm('Empty your cart?')">Clear cart</button></form></div>
  </div></div>
  <div class="col-lg-4"><div class="summary-card">
    <h2 class="h5 mb-3">Order summary</h2>
    <?php if ($t['offer']): ?>
      <div class="alert alert-success py-2 d-flex justify-content-between align-items-center"><span><i class="bi bi-tag-fill"></i> <b><?= e($t['offer']['coupon_code']) ?></b> applied</span><form method="post"><?= csrf_field() ?><button name="action" value="remove_coupon" class="btn-close" aria-label="Remove coupon"></button></form></div>
    <?php else: ?>
      <form method="post" class="input-group mb-3"><?= csrf_field() ?><input type="hidden" name="action" value="apply_coupon"><input class="form-control" name="coupon" placeholder="Coupon code" style="text-transform:uppercase"><button class="btn btn-primary">Apply</button></form>
    <?php endif; ?>
    <div class="row-line"><span>Subtotal</span><b><?= money2($t['subtotal']) ?></b></div>
    <?php if ($t['discount'] > 0): ?><div class="row-line text-success"><span>Discount</span><b>− <?= money2($t['discount']) ?></b></div><?php endif; ?>
    <?php if ($t['tax'] > 0): ?><div class="row-line"><span>Tax (<?= e(setting('tax_percent')) ?>%)</span><b><?= money2($t['tax']) ?></b></div><?php endif; ?>
    <div class="row-line total"><span>Total</span><span><?= money2($t['after'] + $t['tax']) ?></span></div>
    <p class="small text-muted mt-2 mb-3">Delivery fee (if any) is shown at checkout.</p>
    <a href="<?= url('checkout.php') ?>" class="btn btn-ark btn-lg w-100">Proceed to checkout <i class="bi bi-arrow-right"></i></a>
  </div></div>
</div>
<?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
