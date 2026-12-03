<?php
require_once __DIR__ . '/_auth.php'; require_staff('reports');
$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : date('Y-m-d', strtotime('-29 days'));
$to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '') ? $_GET['to'] : date('Y-m-d');
if ($to < $from) [$from, $to] = [$to, $from];
$P = [$from, $to];
$q = function (string $sql, array $p = null) use ($pdo, $P) { $s = $pdo->prepare($sql); $s->execute($p ?? $P); return $s; };
$datasets = [
 'orders' => ['Orders', "SELECT order_number, DATE(created_at) AS date, customer_name, phone, status, payment_status, payment_method, subtotal, discount_amount, delivery_fee, tax_amount, total_amount FROM orders WHERE DATE(created_at) BETWEEN ? AND ? ORDER BY created_at DESC"],
 'products' => ['Products', "SELECT p.name, p.sku, c.name AS category, COALESCE(SUM(CASE WHEN o.status<>'cancelled' THEN oi.quantity END),0) AS units_sold, COALESCE(SUM(CASE WHEN o.status<>'cancelled' THEN oi.line_total END),0) AS sales, (SELECT COUNT(*) FROM enquiries e WHERE e.product_id=p.id AND DATE(e.created_at) BETWEEN ? AND ?) AS enquiries, p.view_count AS views FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN order_items oi ON oi.product_id=p.id LEFT JOIN orders o ON o.id=oi.order_id AND DATE(o.created_at) BETWEEN ? AND ? GROUP BY p.id ORDER BY units_sold DESC, views DESC", [$from, $to, $from, $to]],
 'offers' => ['Offers & coupons', "SELECT o.title, o.coupon_code, o.discount_type, o.discount_value, COUNT(x.id) AS orders_using, COALESCE(SUM(x.discount_amount),0) AS discount_given, o.usage_count AS total_uses FROM offers o LEFT JOIN orders x ON x.offer_id=o.id AND x.status<>'cancelled' AND DATE(x.created_at) BETWEEN ? AND ? GROUP BY o.id ORDER BY orders_using DESC"],
 'customers' => ['Customers', "SELECT u.full_name, u.email, u.phone, DATE(u.created_at) AS registered, COUNT(o.id) AS orders_in_period, COALESCE(SUM(CASE WHEN o.status<>'cancelled' THEN o.total_amount END),0) AS spent, IF((SELECT COUNT(*) FROM orders rx WHERE rx.user_id=u.id AND rx.status<>'cancelled')>1,'Yes','No') AS repeat_customer FROM users u LEFT JOIN orders o ON o.user_id=u.id AND DATE(o.created_at) BETWEEN ? AND ? WHERE u.role='customer' GROUP BY u.id ORDER BY spent DESC"],
 'enquiries' => ['Enquiries', "SELECT DATE(created_at) AS date, full_name, phone, enquiry_type, is_quotation, status, subject FROM enquiries WHERE DATE(created_at) BETWEEN ? AND ? ORDER BY created_at DESC"],
];
if (isset($_GET['export']) && isset($datasets[$_GET['export']])) {
    [$title, $sql, $p] = array_pad($datasets[$_GET['export']], 3, null); $rows = $q($sql, $p)->fetchAll();
    log_activity('export', 'reports', null, $title . " $from to $to");
    if (($_GET['format'] ?? '') === 'pdf') {
        require_once __DIR__ . '/../includes/pdf.php';
        $pdf = new SimplePdf('ARK Form Center - ' . $title . ' report', 'Period: ' . $from . ' to ' . $to . '   |   Generated: ' . date('Y-m-d H:i'));
        $pdf->table($rows); $pdf->output('ark-' . $_GET['export'] . '-' . $from . '_to_' . $to . '.pdf');
    }
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="ark-' . $_GET['export'] . '-' . $from . '_to_' . $to . '.csv"');
    $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
    if ($rows) { fputcsv($out, array_keys($rows[0])); foreach ($rows as $r) fputcsv($out, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $r)); } else fputcsv($out, ['No data']);
    exit;
}
$kpi = $q("SELECT COUNT(*) n, COALESCE(SUM(CASE WHEN status<>'cancelled' THEN total_amount END),0) rev, SUM(status='completed') done, SUM(status='cancelled') canc, COALESCE(AVG(CASE WHEN status<>'cancelled' THEN total_amount END),0) avgv FROM orders WHERE DATE(created_at) BETWEEN ? AND ?")->fetch();
$byStatus = $q("SELECT status, COUNT(*) n, COALESCE(SUM(total_amount),0) v FROM orders WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY status")->fetchAll(PDO::FETCH_UNIQUE);
$top = $q($datasets['products'][1] . ' LIMIT 8', $datasets['products'][2])->fetchAll();
$offers = $q($datasets['offers'][1] . ' LIMIT 8')->fetchAll();
$newCust = (int)$q("SELECT COUNT(*) FROM users WHERE role='customer' AND DATE(created_at) BETWEEN ? AND ?")->fetchColumn();
$repeat = (int)$q("SELECT COUNT(*) FROM (SELECT user_id FROM orders WHERE status<>'cancelled' GROUP BY user_id HAVING COUNT(*)>1) t", [])->fetchColumn();
$enq = $q("SELECT status, COUNT(*) n FROM enquiries WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$qs = fn($x) => '?' . http_build_query(['from' => $from, 'to' => $to, 'export' => $x]);
admin_header('Reports & Analytics', 'reports', '<button class="btn btn-outline-primary no-print" data-print><i class="bi bi-file-earmark-pdf"></i> Print / Save PDF</button>');
?>
<form class="card-a mb-3 no-print"><div class="row g-2 align-items-end"><div class="col-md-3"><label class="form-label">From</label><input class="form-control" type="date" name="from" value="<?= e($from) ?>"></div><div class="col-md-3"><label class="form-label">To</label><input class="form-control" type="date" name="to" value="<?= e($to) ?>"></div><div class="col-auto"><button class="btn btn-primary">Apply</button></div>
<div class="col text-md-end"><div class="btn-group"><button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-download"></i> Export CSV</button><ul class="dropdown-menu dropdown-menu-end"><?php foreach ($datasets as $k => $d): ?><li><a class="dropdown-item" href="<?= $qs($k) ?>"><?= e($d[0]) ?></a></li><?php endforeach; ?></ul></div> <div class="btn-group"><button type="button" class="btn btn-outline-danger dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-file-earmark-pdf"></i> Download PDF</button><ul class="dropdown-menu dropdown-menu-end"><?php foreach ($datasets as $k => $d): ?><li><a class="dropdown-item" href="<?= $qs($k) ?>&amp;format=pdf"><?= e($d[0]) ?></a></li><?php endforeach; ?></ul></div></div></div></form>
<p class="text-muted">Period: <b><?= dt($from, 'd M Y') ?></b> - <b><?= dt($to, 'd M Y') ?></b></p>
<div class="row g-3 mb-3">
<?php foreach ([['Orders', number_format($kpi['n']), 'receipt', 'g1'], ['Revenue (excl. cancelled)', money($kpi['rev']), 'cash-coin', 'g6'], ['Average order', money($kpi['avgv']), 'graph-up', 'g2'], ['Completed / Cancelled', (int)$kpi['done'] . ' / ' . (int)$kpi['canc'], 'check2-circle', 'g3']] as [$l, $v, $ic, $g]): ?>
<div class="col-6 col-xl-3"><div class="stat"><div class="ic bg-<?= $g ?>"><i class="bi bi-<?= $ic ?>"></i></div><div><b style="font-size:1.4rem"><?= e($v) ?></b><span><?= e($l) ?></span></div></div></div><?php endforeach; ?></div>
<div class="row g-3 mb-3">
<div class="col-lg-6"><div class="card-a h-100"><h2>Order report - by status</h2><table class="table mb-0"><thead><tr><th>Status</th><th>Orders</th><th class="text-end">Value</th></tr></thead><tbody><?php foreach (ORDER_STATUS as $k => [$l]): ?><tr><td><?= badge($k, ORDER_STATUS) ?></td><td><?= (int)($byStatus[$k]['n'] ?? 0) ?></td><td class="text-end"><?= money2($byStatus[$k]['v'] ?? 0) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<div class="col-lg-3"><div class="card-a h-100"><h2>Customer report</h2><dl class="mb-0"><dt class="text-muted small">New registrations</dt><dd class="fs-3 fw-bold"><?= $newCust ?></dd><dt class="text-muted small">Repeat customers (all time)</dt><dd class="fs-3 fw-bold mb-0"><?= $repeat ?></dd></dl></div></div>
<div class="col-lg-3"><div class="card-a h-100"><h2>Enquiry report</h2><?php foreach (ENQ_STATUS as $k => [$l]): ?><div class="d-flex justify-content-between border-bottom py-2"><?= badge($k, ENQ_STATUS) ?><b><?= (int)($enq[$k] ?? 0) ?></b></div><?php endforeach; ?></div></div></div>
<div class="row g-3"><div class="col-lg-7"><div class="card-a h-100"><h2>Product report - popular products</h2><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Product</th><th>Sold</th><th>Sales</th><th>Enquiries</th><th>Views</th></tr></thead><tbody><?php foreach ($top as $r): ?><tr><td><?= e($r['name']) ?><div class="small text-muted"><?= e($r['category']) ?></div></td><td><?= (int)$r['units_sold'] ?></td><td><?= money($r['sales']) ?></td><td><?= (int)$r['enquiries'] ?></td><td><?= (int)$r['views'] ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
<div class="col-lg-5"><div class="card-a h-100"><h2>Offer report - coupon usage</h2><table class="table mb-0"><thead><tr><th>Offer</th><th>Orders</th><th class="text-end">Discount given</th></tr></thead><tbody><?php foreach ($offers as $r): ?><tr><td><?= e($r['title']) ?><div class="small text-muted"><code><?= e($r['coupon_code']) ?></code></div></td><td><?= (int)$r['orders_using'] ?></td><td class="text-end"><?= money($r['discount_given']) ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
<?php admin_footer();
