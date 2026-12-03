<?php
require_once __DIR__ . '/_auth.php'; require_staff('orders');
$q = trim($_GET['q'] ?? ''); $st = $_GET['status'] ?? ''; $ps = $_GET['payment'] ?? ''; $from = $_GET['from'] ?? ''; $to = $_GET['to'] ?? '';
$w = '1'; $par = [];
if ($q !== '') { $w .= ' AND (o.order_number LIKE ? OR o.customer_name LIKE ? OR o.phone LIKE ?)'; array_push($par, "%$q%", "%$q%", "%$q%"); }
if (isset(ORDER_STATUS[$st])) { $w .= ' AND o.status=?'; $par[] = $st; }
if (in_array($ps, ['unpaid', 'paid', 'refunded'], true)) { $w .= ' AND o.payment_status=?'; $par[] = $ps; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $w .= ' AND DATE(o.created_at)>=?'; $par[] = $from; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) { $w .= ' AND DATE(o.created_at)<=?'; $par[] = $to; }
$cnt = $pdo->prepare("SELECT COUNT(*) FROM orders o WHERE $w"); $cnt->execute($par); $pg = paginate((int)$cnt->fetchColumn(), 15, (int)($_GET['page'] ?? 1));
$s = $pdo->prepare("SELECT o.*, (SELECT SUM(quantity) FROM order_items WHERE order_id=o.id) qty FROM orders o WHERE $w ORDER BY o.created_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}"); $s->execute($par); $rows = $s->fetchAll();
admin_header('Orders', 'orders');
?>
<div class="card-a">
<form class="row g-2 mb-3"><div class="col-md-3"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Order no., customer, phone"></div>
<div class="col-md-2"><select class="form-select" name="status"><option value="">Any status</option><?php foreach (ORDER_STATUS as $k => [$l]): ?><option value="<?= $k ?>" <?= $st === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
<div class="col-md-2"><select class="form-select" name="payment"><option value="">Any payment</option><?php foreach (['unpaid', 'paid', 'refunded'] as $x): ?><option value="<?= $x ?>" <?= $ps === $x ? 'selected' : '' ?>><?= ucfirst($x) ?></option><?php endforeach; ?></select></div>
<div class="col-md-2"><input class="form-control" type="date" name="from" value="<?= e($from) ?>" title="From"></div><div class="col-md-2"><input class="form-control" type="date" name="to" value="<?= e($to) ?>" title="To"></div>
<div class="col-auto"><button class="btn btn-primary">Filter</button> <a class="btn btn-light" href="<?= admin_url('orders.php') ?>">Reset</a></div></form>
<div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><a class="fw-semibold" href="<?= admin_url('order-view.php?id=' . $r['id']) ?>"><?= e($r['order_number']) ?></a></td><td><?= e($r['customer_name']) ?><div class="small text-muted"><?= e($r['phone']) ?></div></td><td class="text-nowrap"><?= dt($r['created_at'], 'd M Y') ?></td><td><?= (int)$r['qty'] ?></td><td><b><?= money2($r['total_amount']) ?></b></td>
<td><span class="badge text-bg-<?= ['unpaid' => 'warning', 'paid' => 'success', 'refunded' => 'secondary'][$r['payment_status']] ?>"><?= ucfirst($r['payment_status']) ?></span></td><td><?= badge($r['status'], ORDER_STATUS) ?></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= admin_url('order-view.php?id=' . $r['id']) ?>">Open</a></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-5">No orders found</td></tr><?php endif; ?></tbody></table></div>
<div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2"><small class="text-muted"><?= $pg['total'] ?> order(s)</small><?= pager($pg) ?></div></div>
<?php admin_footer();
