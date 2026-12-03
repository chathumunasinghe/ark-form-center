<?php
require_once __DIR__ . '/_auth.php'; require_staff('enquiries');
$q = trim($_GET['q'] ?? ''); $st = $_GET['status'] ?? ''; $ty = $_GET['type'] ?? ''; $qt = $_GET['quote'] ?? '';
$w = '1'; $par = [];
if ($q !== '') { $w .= ' AND (e.full_name LIKE ? OR e.phone LIKE ? OR e.message LIKE ? OR e.subject LIKE ?)'; array_push($par, "%$q%", "%$q%", "%$q%", "%$q%"); }
if (isset(ENQ_STATUS[$st])) { $w .= ' AND e.status=?'; $par[] = $st; } if (isset(ENQ_TYPES[$ty])) { $w .= ' AND e.enquiry_type=?'; $par[] = $ty; } if ($qt === '1') $w .= ' AND e.is_quotation=1';
$cnt = $pdo->prepare("SELECT COUNT(*) FROM enquiries e WHERE $w"); $cnt->execute($par); $pg = paginate((int)$cnt->fetchColumn(), 15, (int)($_GET['page'] ?? 1));
$s = $pdo->prepare("SELECT e.*, p.name pname, k.title ktitle FROM enquiries e LEFT JOIN products p ON p.id=e.product_id LEFT JOIN packages k ON k.id=e.package_id WHERE $w ORDER BY FIELD(e.status,'pending_approval','new','in_progress','approved','responded','rejected','closed'), e.created_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}"); $s->execute($par); $rows = $s->fetchAll();
admin_header('Enquiries & Quotations', 'enquiries');
?>
<div class="card-a">
<form class="row g-2 mb-3"><div class="col-md-3"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search name, phone, message"></div>
<div class="col-md-2"><select class="form-select" name="status"><option value="">Any status</option><?php foreach (ENQ_STATUS as $k => [$l]): ?><option value="<?= $k ?>" <?= $st === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><select class="form-select" name="type"><option value="">Any type</option><?php foreach (ENQ_TYPES as $k => $l): ?><option value="<?= $k ?>" <?= $ty === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
<div class="col-md-2 d-flex align-items-center"><div class="form-check"><input class="form-check-input" type="checkbox" name="quote" value="1" id="qq" <?= $qt === '1' ? 'checked' : '' ?>><label class="form-check-label" for="qq">Quotes only</label></div></div>
<div class="col-auto"><button class="btn btn-primary">Filter</button> <a class="btn btn-light" href="<?= admin_url('enquiries.php') ?>">Reset</a></div></form>
<div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>From</th><th>Type</th><th>Message</th><th>Received</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><b><?= e($r['full_name']) ?></b><div class="small text-muted"><?= e($r['phone']) ?></div></td>
<td><span class="badge text-bg-light border"><?= e(ENQ_TYPES[$r['enquiry_type']]) ?></span><?= $r['is_quotation'] ? ' <span class="badge text-bg-warning">Quote</span>' : '' ?></td>
<td style="max-width:360px"><?= $r['pname'] ? '<div class="small text-primary"><i class="bi bi-box-seam"></i> ' . e($r['pname']) . '</div>' : '' ?><?= $r['ktitle'] ? '<div class="small text-primary"><i class="bi bi-boxes"></i> ' . e($r['ktitle']) . '</div>' : '' ?><?= e(mb_strimwidth($r['message'], 0, 90, '…')) ?></td>
<td class="text-nowrap small"><?= dt($r['created_at'], 'd M Y, h:i A') ?></td><td><?= badge($r['status'], ENQ_STATUS) ?></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= admin_url('enquiry-view.php?id=' . $r['id']) ?>">Open</a></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-5">No enquiries found</td></tr><?php endif; ?></tbody></table></div>
<div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2"><small class="text-muted"><?= $pg['total'] ?> enquiry(ies)</small><?= pager($pg) ?></div></div>
<?php admin_footer();
