<?php
require_once __DIR__ . '/_auth.php'; require_staff('dashboard');
if (is_post() && post('action') === 'clear_visitors') {
    csrf_check();
    if (current_user()['role'] !== 'admin') { http_response_code(403); exit('Only administrators may clear visitor history.'); }
    try {
        $pdo->beginTransaction();
        $pdo->exec('DELETE FROM site_analytics');
        $pdo->exec('DELETE FROM site_visitors');
        $pdo->commit();
        log_activity('delete', 'site_visitors', 0, 'Cleared all visitor analytics and visitor records');
        flash('success', 'All visitor analytics and visitor records have been cleared.');
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('danger', 'Could not clear visitor records.'); }
    redirect('admin/visitors.php');
}
$filter = (string)($_GET['type'] ?? 'all');
$where = '';
if ($filter === 'returning') $where = 'WHERE v.visit_count > 1';
elseif ($filter === 'new') $where = 'WHERE v.visit_count = 1';
elseif ($filter === 'known') $where = 'WHERE v.user_id IS NOT NULL';
$visitors = $pdo->query("SELECT v.*,u.full_name,u.email,u.role FROM site_visitors v LEFT JOIN users u ON u.id=v.user_id $where ORDER BY v.last_seen DESC LIMIT 250")->fetchAll();
$pageHistory = [];
if ($visitors) {
    $keys = array_column($visitors, 'visitor_key');
    $marks = implode(',', array_fill(0, count($keys), '?'));
    $historyStmt = $pdo->prepare("SELECT visitor_key,page_path,created_at FROM site_analytics WHERE visitor_key IN ($marks) ORDER BY id DESC LIMIT 2000");
    $historyStmt->execute($keys);
    foreach ($historyStmt->fetchAll() as $historyRow) {
        $key = $historyRow['visitor_key'];
        if (!isset($pageHistory[$key])) $pageHistory[$key] = [];
        if (count($pageHistory[$key]) < 8) $pageHistory[$key][] = $historyRow['page_path'];
    }
}
$total = (int)$pdo->query('SELECT COUNT(*) FROM site_visitors')->fetchColumn();
$returning = (int)$pdo->query('SELECT COUNT(*) FROM site_visitors WHERE visit_count>1')->fetchColumn();
$known = (int)$pdo->query('SELECT COUNT(*) FROM site_visitors WHERE user_id IS NOT NULL')->fetchColumn();
admin_header('Website Visitors', 'dashboard');
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
 <div><h1 class="h3 mb-1">Website visitors</h1><p class="text-muted mb-0">Recognise returning browsers and review their activity.</p></div>
 <a class="btn btn-outline-primary" href="<?= admin_url('dashboard.php') ?>"><i class="bi bi-arrow-left me-1"></i>Dashboard</a>
 <?php if (current_user()['role']==='admin'): ?><form method="post" onsubmit="return confirm('Permanently clear ALL visitor history and analytics? This cannot be undone.');" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="clear_visitors"><button class="btn btn-outline-danger" type="submit"><i class="bi bi-trash me-1"></i>Clear all visitors</button></form><?php endif; ?>
</div>
<div class="row g-3 mb-4">
 <div class="col-6 col-lg-4"><div class="card-a h-100"><div class="small text-muted">Unique browsers</div><div class="fs-2 fw-bold"><?= number_format($total) ?></div></div></div>
 <div class="col-6 col-lg-4"><div class="card-a h-100"><div class="small text-muted">Returning visitors</div><div class="fs-2 fw-bold"><?= number_format($returning) ?></div></div></div>
 <div class="col-6 col-lg-4"><div class="card-a h-100"><div class="small text-muted">Logged-in accounts recognised</div><div class="fs-2 fw-bold"><?= number_format($known) ?></div></div></div>
</div>
<div class="card-a">
 <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3"><h2 class="h5 mb-0">Visitor activity</h2>
 <div class="btn-group btn-group-sm" role="group" aria-label="Filter visitors">
  <a class="btn <?= $filter==='all'?'btn-primary':'btn-outline-primary' ?>" href="?type=all">All</a>
  <a class="btn <?= $filter==='new'?'btn-primary':'btn-outline-primary' ?>" href="?type=new">New</a>
  <a class="btn <?= $filter==='returning'?'btn-primary':'btn-outline-primary' ?>" href="?type=returning">Returning</a>
  <a class="btn <?= $filter==='known'?'btn-primary':'btn-outline-primary' ?>" href="?type=known">Logged in</a>
 </div></div>
 <div class="table-responsive"><table class="table table-hover align-middle">
 <thead><tr><th>Visitor</th><th>Account</th><th>IP address</th><th>Device / Browser</th><th>Visits</th><th>Page views</th><th>Recent pages</th><th>Last seen <span class="text-muted fw-normal">(Sri Lanka time)</span></th></tr></thead><tbody>
 <?php foreach ($visitors as $v): ?>
 <tr>
  <td><div class="fw-semibold">#<?= e(substr($v['visitor_key'],0,10)) ?></div><span class="badge <?= (int)$v['visit_count']>1?'text-bg-success':'text-bg-secondary' ?>"><?= (int)$v['visit_count']>1?'Returning':'New' ?></span></td>
  <td><?php if (!empty($v['user_id']) && $v['full_name']): ?><div class="fw-semibold"><?= e($v['full_name']) ?></div><small class="text-muted"><?= e($v['email'] ?? '') ?></small><?php else: ?><span class="text-muted">Anonymous</span><?php endif; ?></td>
  <td><code><?= e($v['ip_address']) ?></code></td>
  <td><?= e($v['device_type']) ?><div class="small text-muted"><?= e($v['browser_name']) ?></div></td>
  <td><?= number_format((int)$v['visit_count']) ?></td><td><?= number_format((int)$v['page_views']) ?></td>
  <td class="small" style="min-width:190px"><?= e(implode(' · ', $pageHistory[$v['visitor_key']] ?? [$v['last_page']])) ?></td><td class="small text-nowrap"><?= e(visitor_dt($v['last_seen'],'d M Y, h:i A')) ?></td>
 </tr>
 <?php endforeach; ?>
 <?php if (!$visitors): ?><tr><td colspan="8" class="text-center text-muted py-4">No visitor records match this filter yet.</td></tr><?php endif; ?>
 </tbody></table></div>
 <p class="small text-muted mb-0 mt-2">Privacy note: visitor IDs are anonymous browser identifiers. Clearing cookies or changing browser/device can create a new visitor record. IP address and browser details do not reliably identify a real person. Account names are shown only after that visitor logs in.</p>
</div>
<?php admin_footer(); ?>
