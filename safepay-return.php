<?php
require_once __DIR__ . '/includes/init.php'; require_login();
$tracker = trim((string)($_GET['tracker'] ?? ''));
$cancelled = isset($_GET['cancel']);
$ok = false; $paidOrderNumber = ''; $message = $cancelled ? 'You cancelled the online payment. Your order remains unpaid.' : 'Payment is being verified with Safepay. Please refresh your order page shortly.';
if (!$cancelled && $tracker !== '') {
    $ownerCheck = $pdo->prepare('SELECT 1 FROM payments p JOIN orders o ON o.id=p.order_id WHERE p.method=\'safepay\' AND p.reference=? AND o.user_id=? LIMIT 1');
    $ownerCheck->execute([$tracker, (int)current_user()['id']]);
    try { if ($ownerCheck->fetchColumn()) $ok = safepay_confirm_order($tracker); if ($ok) { $message = 'Your online payment was confirmed successfully.'; $paidLookup = $pdo->prepare('SELECT o.order_number FROM payments p JOIN orders o ON o.id=p.order_id WHERE p.method=\'safepay\' AND p.reference=? AND o.user_id=? AND o.payment_status=\'paid\' LIMIT 1'); $paidLookup->execute([$tracker, (int)current_user()['id']]); $paidOrderNumber = (string)($paidLookup->fetchColumn() ?: ''); } }
    catch (Throwable $e) { error_log('ARK Safepay return verification failed: ' . $e->getMessage()); }
}
$pageTitle = 'Online payment status'; require __DIR__ . '/includes/header.php'; page_hero('Online payment status');
?>
<section class="section"><div class="container" style="max-width:680px"><div class="panel text-center p-4 p-md-5">
<div class="order-ok"><i class="bi bi-<?= $ok ? 'check-lg' : 'hourglass-split' ?>"></i></div>
<h2 class="h3"><?= $ok ? 'Payment successful' : ($cancelled ? 'Payment cancelled' : 'Payment verification pending') ?></h2>
<p class="text-muted"><?= e($message) ?></p>
<p class="small text-muted">For security, ARK Form Center only marks an order as paid after checking its status directly with Safepay.</p>
<?php if (!$ok && !$cancelled && $tracker !== ''): ?><a class="btn btn-outline-primary me-2" href="<?= url('safepay-return.php?tracker=' . urlencode($tracker)) ?>"><i class="bi bi-arrow-clockwise me-1"></i>Check payment again</a><?php endif; ?>
<?php if ($ok && $paidOrderNumber !== ''): ?><a class="btn btn-success me-2" href="<?= url('invoice.php?n=' . urlencode($paidOrderNumber)) ?>"><i class="bi bi-printer me-1"></i>Print Invoice</a><?php endif; ?><a class="btn btn-primary" href="<?= url('my-orders.php') ?>">View my orders</a>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
