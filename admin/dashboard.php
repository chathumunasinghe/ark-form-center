<?php
require_once __DIR__ . '/_auth.php'; require_staff('dashboard');
$one = fn($sql) => (float)$pdo->query($sql)->fetchColumn();
$cards = [
  ['All products', $one("SELECT COUNT(*) FROM products WHERE status='published'"), 'box-seam', 'g1', 'products.php', can('products')],
  ['Office items', $one("SELECT COUNT(*) FROM products p JOIN categories c ON c.id=p.category_id WHERE p.status='published' AND LOWER(c.name) LIKE '%office%'"), 'briefcase', 'g2', 'products.php?segment=office', can('products')],
  ['Categories', $one("SELECT COUNT(*) FROM categories WHERE status='active'"), 'grid', 'g3', 'categories.php', can('categories')],
  ['Student packages', $one("SELECT COUNT(*) FROM packages WHERE status='active' AND audience='student'"), 'mortarboard', 'g4', 'packages.php?audience=student', can('packages')],
  ['Office packages', $one("SELECT COUNT(*) FROM packages WHERE status='active' AND audience='office'"), 'briefcase', 'g2', 'packages.php?audience=office', can('packages')],
  ['Active offers', $one("SELECT COUNT(*) FROM offers WHERE status='active' AND (expires_at IS NULL OR expires_at>=NOW())"), 'percent', 'g2', 'discounts.php', can('discounts')],
  ['Pending messages', $one("SELECT COUNT(*) FROM enquiries WHERE status IN ('pending_approval','new')"), 'chat-square-text', 'g5', 'enquiries.php', can('enquiries')],
  ['Customers', $one("SELECT COUNT(*) FROM users WHERE role='customer'"), 'people', 'g3', 'customers.php', can('customers')],
  ['Orders to review', $one("SELECT COUNT(*) FROM orders WHERE status IN ('pending','confirmed','processing')"), 'clipboard-check', 'g6', 'orders.php', can('orders')],
];
$revenue = $one("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status<>'cancelled'");
$days = 30; $labels = []; $o = []; $en = [];
$oq = $pdo->query("SELECT DATE(created_at) d, COUNT(*) n FROM orders WHERE created_at >= (CURDATE() - INTERVAL " . ($days - 1) . " DAY) GROUP BY d")->fetchAll(PDO::FETCH_KEY_PAIR);
$eq = $pdo->query("SELECT DATE(created_at) d, COUNT(*) n FROM enquiries WHERE created_at >= (CURDATE() - INTERVAL " . ($days - 1) . " DAY) GROUP BY d")->fetchAll(PDO::FETCH_KEY_PAIR);
for ($i = $days - 1; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i day")); $labels[] = date('d M', strtotime($d)); $o[] = (int)($oq[$d] ?? 0); $en[] = (int)($eq[$d] ?? 0); }
$completedOrders = $one("SELECT COUNT(*) FROM orders WHERE status='completed'");
$todayOrders = $one('SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()');
$unpaidOrders = $one("SELECT COUNT(*) FROM orders WHERE payment_status='unpaid' AND status<>'cancelled'");
$recent = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 6')->fetchAll();
$latest = $pdo->query('SELECT * FROM enquiries ORDER BY created_at DESC LIMIT 6')->fetchAll();
// Keep the dashboard usable even if MySQL denied CREATE TABLE for analytics on first setup.
$visitorStatsReady = true;
try {
  $visitorToday = (int)$pdo->query('SELECT COUNT(DISTINCT visitor_key) FROM site_analytics WHERE visit_date=CURDATE()')->fetchColumn();
  $viewsToday = (int)$pdo->query('SELECT COUNT(*) FROM site_analytics WHERE visit_date=CURDATE()')->fetchColumn();
  $visitorsAll = (int)$pdo->query('SELECT COUNT(DISTINCT visitor_key) FROM site_analytics')->fetchColumn();
  $viewsAll = (int)$pdo->query('SELECT COUNT(*) FROM site_analytics')->fetchColumn();
  $topPages = $pdo->query('SELECT page_path,COUNT(*) views FROM site_analytics WHERE visit_date >= CURDATE()-INTERVAL 6 DAY GROUP BY page_path ORDER BY views DESC LIMIT 5')->fetchAll();
  $returningVisitors = (int)$pdo->query('SELECT COUNT(*) FROM site_visitors WHERE visit_count>1')->fetchColumn();
  $recentVisitors = $pdo->query('SELECT v.visitor_key,v.ip_address,v.browser_name,v.device_type,v.visit_count,v.page_views,v.last_page,v.last_seen,u.full_name,u.email FROM site_visitors v LEFT JOIN users u ON u.id=v.user_id ORDER BY v.last_seen DESC LIMIT 8')->fetchAll();
} catch (Throwable $visitorError) {
  $visitorStatsReady = false;
  $visitorToday = $viewsToday = $visitorsAll = $viewsAll = $returningVisitors = 0;
  $topPages = $recentVisitors = [];
  error_log('ARK dashboard visitor stats: ' . $visitorError->getMessage());
}

admin_header('Dashboard', 'dashboard');
?>
<section class="adm-welcome mb-4">
  <div><span class="adm-welcome-kicker"><i class="bi bi-stars me-1"></i> ARK FORM CENTER</span><h2>Welcome to your workspace</h2><p>Manage products, packages, customer requests and orders from one place.</p></div>
  <div class="adm-welcome-mark"><i class="bi bi-shop-window"></i></div>
</section>
<div class="card-a mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
  <div><h2 class="h5 mb-1">Website visitors</h2><p class="small text-muted mb-0">Visitor analytics and browsing activity are available in the dedicated page.</p></div>
  <a class="btn btn-outline-primary" href="<?= admin_url('visitors.php') ?>"><i class="bi bi-eye me-1"></i> View visitor analytics</a>
</div>
<div class="row g-3 mb-4">
  <?php foreach ($cards as [$lb, $n, $ic, $g, $href, $ok]): if (!$ok) continue; ?>
  <div class="col-6 col-md-4 col-xl-3"><a class="stat" href="<?= admin_url($href) ?>"><div class="ic bg-<?= $g ?>"><i class="bi bi-<?= $ic ?>"></i></div><div><b><?= number_format($n) ?></b><span><?= e($lb) ?></span></div></a></div>
  <?php endforeach; ?>
</div>
<div class="row g-3 mb-4">
  <div class="col-lg-8"><div class="card-a h-100"><div class="d-flex justify-content-between align-items-center mb-2"><h2 class="mb-0">Orders &amp; enquiries - last 30 days</h2><?php if (can('orders')): ?><span class="badge text-bg-light">Revenue: <?= money($revenue) ?></span><?php endif; ?></div><div style="height:280px"><canvas id="chLine"></canvas></div></div></div>
  <div class="col-lg-4"><div class="card-a h-100"><h2>Today at a glance</h2><div class="d-flex justify-content-between align-items-center py-3 border-bottom"><span><i class="bi bi-calendar-check me-2 text-primary"></i>Orders received today</span><b><?= number_format($todayOrders) ?></b></div><div class="d-flex justify-content-between align-items-center py-3 border-bottom"><span><i class="bi bi-check-circle me-2 text-success"></i>Completed orders</span><b><?= number_format($completedOrders) ?></b></div><div class="d-flex justify-content-between align-items-center py-3"><span><i class="bi bi-wallet2 me-2 text-warning"></i>Payments to check</span><b><?= number_format($unpaidOrders) ?></b></div><a class="btn btn-outline-primary w-100 mt-2" href="<?= admin_url('orders.php') ?>">Manage orders</a></div></div>
</div>
<div class="row g-3 mb-4">
  <div class="col-12"><div class="card-a"><h2>Quick actions</h2><div class="d-flex gap-2 flex-wrap admin-quick-actions">
    <?php if (can('products')): ?><a class="btn btn-primary" href="<?= admin_url('product-edit.php') ?>"><i class="bi bi-plus-lg"></i> Add product</a><?php endif; ?>
    <?php if (can('packages')): ?><a class="btn btn-outline-primary" href="<?= admin_url('package-edit.php') ?>"><i class="bi bi-boxes"></i> Create package</a><?php endif; ?>
    <?php if (can('discounts')): ?><a class="btn btn-ark" href="<?= admin_url('discount-edit.php') ?>"><i class="bi bi-percent"></i> Publish offer</a><?php endif; ?>
    <?php if (can('enquiries')): ?><a class="btn btn-outline-primary" href="<?= admin_url('enquiries.php?status=new') ?>"><i class="bi bi-chat-dots"></i> Review enquiries</a><?php endif; ?></div></div></div>
</div>
<div class="row g-3">
  <?php if (can('orders')): ?><div class="col-lg-7"><div class="card-a"><div class="d-flex justify-content-between"><h2>Recent orders</h2><a href="<?= admin_url('orders.php') ?>" class="small">View all</a></div>
    <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($recent as $r): ?><tr><td><a class="fw-semibold" href="<?= admin_url('order-view.php?id=' . $r['id']) ?>"><?= e($r['order_number']) ?></a><div class="small text-muted"><?= dt($r['created_at'], 'd M, h:i A') ?></div></td><td><?= e($r['customer_name']) ?></td><td><?= money2($r['total_amount']) ?></td><td><?= badge($r['status'], ORDER_STATUS) ?></td></tr><?php endforeach; ?>
    <?php if (!$recent): ?><tr><td colspan="4" class="text-muted text-center py-4">No orders yet</td></tr><?php endif; ?></tbody></table></div></div></div><?php endif; ?>
  <?php if (can('enquiries')): ?><div class="col-lg-5"><div class="card-a"><div class="d-flex justify-content-between"><h2>Latest enquiries</h2><a href="<?= admin_url('enquiries.php') ?>" class="small">View all</a></div>
    <?php foreach ($latest as $r): ?><a class="d-flex justify-content-between align-items-start text-decoration-none text-dark border-bottom py-2" href="<?= admin_url('enquiry-view.php?id=' . $r['id']) ?>"><div><b><?= e($r['full_name']) ?></b><div class="small text-muted"><?= e(mb_strimwidth($r['subject'] ?: $r['message'], 0, 48, '…')) ?></div></div><?= badge($r['status'], ENQ_STATUS) ?></a><?php endforeach; ?>
    <?php if (!$latest): ?><p class="text-muted text-center py-4 mb-0">No enquiries yet</p><?php endif; ?></div></div><?php endif; ?>
</div>
<?php
admin_footer('<script src="' . asset('vendor/chartjs/chart.umd.js') . '"></script><script>
new Chart(document.getElementById("chLine"),{type:"line",data:{labels:' . json_encode($labels) . ',datasets:[{label:"Orders",data:' . json_encode($o) . ',borderColor:"#0B2565",backgroundColor:"rgba(11,37,101,.12)",fill:true,tension:.15,pointRadius:2},{label:"Enquiries",data:' . json_encode($en) . ',borderColor:"#DB5A08",backgroundColor:"rgba(219,90,8,.1)",fill:true,tension:.15,pointRadius:2}]},options:{maintainAspectRatio:false,interaction:{mode:"index",intersect:false},plugins:{legend:{position:"bottom"}},scales:{y:{beginAtZero:true,ticks:{precision:0}},x:{grid:{display:false},ticks:{maxTicksLimit:8}}}}});
(function(){var ch=Chart.getChart("chLine");function paint(){var d=document.body.getAttribute("data-ark-mode")==="dark",tc=d?"#c9d6ec":"#666";Chart.defaults.color=tc;if(!ch)return;ch.data.datasets[0].borderColor=d?"#8fc2ff":"#0B2565";ch.data.datasets[0].backgroundColor=d?"rgba(143,194,255,.16)":"rgba(11,37,101,.12)";ch.options.scales.x.ticks.color=tc;ch.options.scales.y.ticks.color=tc;ch.options.scales.y.grid={color:d?"rgba(255,255,255,.1)":"rgba(0,0,0,.1)"};ch.options.plugins.legend.labels={color:d?"#e7edf8":"#666"};ch.update("none");}paint();document.addEventListener("ark-mode-refresh",paint);document.querySelectorAll("[data-ark-mode-toggle]").forEach(function(b){b.addEventListener("click",function(){setTimeout(paint,0);});});})();
</script>');
