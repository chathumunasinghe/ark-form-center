<?php
require_once __DIR__ . '/_auth.php'; require_staff('reviews');
if (is_post()) { csrf_check(); $id = (int)post('id'); $a = post('action');
    if (in_array($a, ['approved', 'hidden', 'pending'], true)) { $pdo->prepare('UPDATE reviews SET status=? WHERE id=?')->execute([$a, $id]); log_activity('review_' . $a, 'reviews', $id); flash('success', 'Review updated.'); }
    elseif ($a === 'delete') { $pdo->prepare('DELETE FROM reviews WHERE id=?')->execute([$id]); log_activity('delete', 'reviews', $id); flash('success', 'Review removed.'); }
    redirect('admin/reviews.php' . (!empty($_GET['status']) ? '?status=' . urlencode($_GET['status']) : '')); }
$st = $_GET['status'] ?? ''; $w = in_array($st, ['pending', 'approved', 'hidden'], true) ? 'WHERE r.status=?' : ''; $par = $w ? [$st] : [];
$s = $pdo->prepare("SELECT r.*, p.name pname FROM reviews r LEFT JOIN products p ON p.id=r.product_id $w ORDER BY FIELD(r.status,'pending','approved','hidden'), r.created_at DESC"); $s->execute($par); $rows = $s->fetchAll();
admin_header('Reviews & Feedback', 'reviews');
?>
<div class="card-a"><ul class="nav nav-pills mb-3"><?php foreach (['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'hidden' => 'Hidden'] as $k => $l): ?><li class="nav-item"><a class="nav-link <?= $st === $k ? 'active' : '' ?>" style="<?= $st === $k ? 'background:var(--navy)' : '' ?>" href="?status=<?= $k ?>"><?= $l ?></a></li><?php endforeach; ?></ul>
<p class="small text-muted">Only genuine reviews should be approved. Approved reviews appear on product pages and (latest three) on the homepage.</p>
<?php foreach ($rows as $r): ?><div class="border rounded-4 p-3 mb-3"><div class="d-flex justify-content-between flex-wrap gap-2"><div><?= stars((float)$r['rating']) ?> <b class="ms-2"><?= e($r['title']) ?></b><div class="small text-muted"><?= e($r['customer_name']) ?> on <?= e($r['pname'] ?: 'the store') ?> · <?= dt($r['created_at'], 'd M Y') ?></div></div><span class="badge text-bg-<?= ['pending' => 'warning', 'approved' => 'success', 'hidden' => 'secondary'][$r['status']] ?> align-self-start"><?= ucfirst($r['status']) ?></span></div>
<p class="my-2"><?= e($r['comment']) ?></p><form method="post" class="d-flex gap-2 flex-wrap"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><?php if ($r['status'] !== 'approved'): ?><button name="action" value="approved" class="btn btn-sm btn-success"><i class="bi bi-check2"></i> Approve</button><?php endif; ?><?php if ($r['status'] !== 'hidden'): ?><button name="action" value="hidden" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye-slash"></i> Hide</button><?php endif; ?><button name="action" value="delete" class="btn btn-sm btn-outline-danger" onclick="return confirm('Remove this review permanently?')"><i class="bi bi-trash"></i> Remove</button></form></div><?php endforeach; ?>
<?php if (!$rows): ?><div class="text-center text-muted py-5"><i class="bi bi-chat-heart fs-1"></i><p>No reviews yet</p></div><?php endif; ?></div>
<?php admin_footer();
