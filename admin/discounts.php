<?php
require_once __DIR__ . '/_auth.php'; require_staff('discounts');
if (is_post()) { csrf_check(); $id = (int)post('id');
    if (post('action') === 'delete') { $g = $pdo->prepare('SELECT banner_path FROM offers WHERE id=?'); $g->execute([$id]); delete_upload($g->fetchColumn() ?: null); $pdo->prepare('DELETE FROM offers WHERE id=?')->execute([$id]); log_activity('delete', 'offers', $id); flash('success', 'Offer deleted.'); }
    elseif (in_array(post('action'), ['active', 'inactive'], true)) { $pdo->prepare('UPDATE offers SET status=? WHERE id=?')->execute([post('action'), $id]); flash('success', 'Offer updated.'); }
    redirect('admin/discounts.php'); }
$rows = $pdo->query('SELECT * FROM offers ORDER BY id DESC')->fetchAll();
admin_header('Discounts / Coupons', 'discounts', '<a class="btn btn-primary" href="' . admin_url('discount-edit.php') . '"><i class="bi bi-plus-lg"></i> New offer</a>');
?>
<div class="card-a"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Offer</th><th>Code</th><th>Discount</th><th>Min. spend</th><th>Validity</th><th>Used</th><th>State</th><th class="text-end">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): $live = offer_is_live($r); $expired = $r['expires_at'] && strtotime($r['expires_at']) < time(); ?><tr>
<td><a class="fw-semibold" href="<?= admin_url('discount-edit.php?id=' . $r['id']) ?>"><?= e($r['title']) ?></a></td><td><code><?= e($r['coupon_code'] ?: '-') ?></code></td>
<td><?= $r['discount_type'] === 'percentage' ? rtrim(rtrim((string)$r['discount_value'], '0'), '.') . '%' : money($r['discount_value']) ?></td><td><?= (float)$r['minimum_spend'] > 0 ? money($r['minimum_spend']) : '-' ?></td>
<td class="small"><?= $r['starts_at'] ? dt($r['starts_at'], 'd M Y') : 'Now' ?> → <?= $r['expires_at'] ? dt($r['expires_at'], 'd M Y') : 'Open' ?></td><td><?= (int)$r['usage_count'] ?><?= $r['usage_limit'] !== null ? ' / ' . (int)$r['usage_limit'] : '' ?></td>
<td><?= $expired ? '<span class="badge text-bg-danger">Expired</span>' : ($live ? '<span class="badge text-bg-success">Live</span>' : '<span class="badge text-bg-secondary">' . ($r['status'] === 'active' ? 'Scheduled' : 'Inactive') . '</span>') ?></td>
<td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= admin_url('discount-edit.php?id=' . $r['id']) ?>"><i class="bi bi-pencil"></i></a>
<form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><?php if ($r['status'] !== 'active'): ?><button name="action" value="active" class="btn btn-sm btn-outline-success" title="Activate"><i class="bi bi-toggle-off"></i></button><?php else: ?><button name="action" value="inactive" class="btn btn-sm btn-outline-warning" title="Deactivate"><i class="bi bi-toggle-on"></i></button><?php endif; ?></form> <?= confirm_delete_form('discounts.php', (int)$r['id']) ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-5">No offers yet</td></tr><?php endif; ?></tbody></table></div></div>
<?php admin_footer();
