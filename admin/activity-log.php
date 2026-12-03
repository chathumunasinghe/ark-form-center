<?php
require_once __DIR__ . '/_auth.php'; require_staff('activity');
$canDelete = (current_user()['role'] ?? '') === 'admin';
if (is_post()) {
    csrf_check();
    if (!$canDelete) { flash('danger', 'Only administrators can delete activity log entries.'); redirect('admin/activity-log.php'); }
    $a = post('action'); $deleted = 0;
    if (isset($_POST['delete_one'])) { $st = $pdo->prepare('DELETE FROM activity_logs WHERE id=?'); $st->execute([(int)$_POST['delete_one']]); $deleted = $st->rowCount(); }
    elseif ($a === 'delete_selected') { $ids = array_values(array_filter(array_map('intval', (array)($_POST['ids'] ?? [])))); if ($ids) { $st = $pdo->prepare('DELETE FROM activity_logs WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')'); $st->execute($ids); $deleted = $st->rowCount(); } }
    elseif ($a === 'clear_older') { $days = max(1, (int)post('days', '90')); $st = $pdo->prepare('DELETE FROM activity_logs WHERE created_at < (NOW() - INTERVAL ? DAY)'); $st->execute([$days]); $deleted = $st->rowCount(); }
    elseif ($a === 'clear_all') { $deleted = (int)$pdo->exec('DELETE FROM activity_logs'); }
    if ($deleted > 0) { log_activity('delete', 'activity_logs', null, $deleted . ' log entr' . ($deleted === 1 ? 'y' : 'ies') . ' deleted'); flash('success', $deleted . ' log entr' . ($deleted === 1 ? 'y' : 'ies') . ' deleted.'); }
    else flash('info', 'Nothing was deleted.');
    redirect('admin/activity-log.php');
}
$q = trim($_GET['q'] ?? ''); $w = '1'; $par = [];
if ($q !== '') { $w = '(l.action LIKE ? OR l.entity LIKE ? OR l.details LIKE ? OR u.full_name LIKE ?)'; $par = array_fill(0, 4, "%$q%"); }
$cnt = $pdo->prepare("SELECT COUNT(*) FROM activity_logs l LEFT JOIN users u ON u.id=l.user_id WHERE $w"); $cnt->execute($par); $pg = paginate((int)$cnt->fetchColumn(), 25, (int)($_GET['page'] ?? 1));
$s = $pdo->prepare("SELECT l.*, u.full_name FROM activity_logs l LEFT JOIN users u ON u.id=l.user_id WHERE $w ORDER BY l.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}"); $s->execute($par); $rows = $s->fetchAll();
admin_header('Activity Log', 'activity');
?>
<div class="card-a"><form class="row g-2 mb-3"><div class="col-md-5"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search action, user, details…"></div><div class="col-auto"><button class="btn btn-primary">Search</button></div></form>
<?php if ($canDelete): ?><form method="post" class="row g-2 align-items-center mb-3"><?= csrf_field() ?><div class="col-auto"><select class="form-select" name="days" aria-label="Older than"><?php foreach ([7 => '7 days', 30 => '30 days', 90 => '90 days', 180 => '6 months', 365 => '1 year'] as $d => $lb): ?><option value="<?= $d ?>" <?= $d === 90 ? 'selected' : '' ?>>Older than <?= $lb ?></option><?php endforeach; ?></select></div><div class="col-auto"><button class="btn btn-outline-danger" name="action" value="clear_older" onclick="return confirm('Delete the older log entries? This cannot be undone.')"><i class="bi bi-trash"></i> Delete older entries</button></div><div class="col-auto"><button class="btn btn-danger" name="action" value="clear_all" onclick="return confirm('Delete ALL activity log entries? This cannot be undone.')"><i class="bi bi-trash3"></i> Clear all</button></div></form>
<form method="post" id="logBulkForm"><?= csrf_field() ?><input type="hidden" name="action" value="delete_selected"><?php endif; ?>
<?php if ($canDelete): ?><div class="mb-2"><button class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete the selected log entries? This cannot be undone.')"><i class="bi bi-trash"></i> Delete selected</button></div><?php endif; ?>
<div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><?php if ($canDelete): ?><th style="width:36px"><input class="form-check-input" type="checkbox" onclick="document.querySelectorAll('.log-check').forEach(function(c){c.checked=this.checked}.bind(this))" aria-label="Select all"></th><?php endif; ?><th>When</th><th>User</th><th>Action</th><th>Item</th><th>Details</th><th>IP</th><?php if ($canDelete): ?><th class="text-end">Delete</th><?php endif; ?></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><?php if ($canDelete): ?><td><input class="form-check-input log-check" type="checkbox" name="ids[]" value="<?= (int)$r['id'] ?>"></td><?php endif; ?><td class="text-nowrap"><?= dt($r['created_at'], 'd M Y, h:i A') ?></td><td><?= e($r['full_name'] ?? 'System / guest') ?></td><td><span class="badge text-bg-light border"><?= e($r['action']) ?></span></td><td><?= e($r['entity']) ?><?= $r['entity_id'] ? ' #' . (int)$r['entity_id'] : '' ?></td><td><?= e($r['details']) ?></td><td class="text-muted small"><?= e($r['ip_address']) ?></td><?php if ($canDelete): ?><td class="text-end"><button class="btn btn-sm btn-outline-danger" name="delete_one" value="<?= (int)$r['id'] ?>" onclick="return confirm('Delete this log entry?')" title="Delete"><i class="bi bi-trash"></i></button></td><?php endif; ?></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-4">No activity recorded yet</td></tr><?php endif; ?></tbody></table></div><?php if ($canDelete): ?></form><?php endif; ?><div class="mt-3"><?= pager($pg) ?></div></div>
<?php admin_footer();
