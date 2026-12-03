<?php
require_once __DIR__ . '/_auth.php'; require_staff('notifications');
if (($_GET['read'] ?? '') === 'all') { $pdo->exec('UPDATE notifications SET is_read=1'); redirect($_SERVER['HTTP_REFERER'] ?? 'admin/notifications.php'); }
if (!empty($_GET['go'])) { $s = $pdo->prepare('SELECT * FROM notifications WHERE id=?'); $s->execute([(int)$_GET['go']]); $n = $s->fetch();
    if ($n) { $pdo->prepare('UPDATE notifications SET is_read=1 WHERE id=?')->execute([$n['id']]); redirect('admin/' . ($n['link'] ?: 'dashboard.php')); } }
if (is_post()) { csrf_check(); $a = post('action'); $id = (int)post('id');
    if ($a === 'read') $pdo->prepare('UPDATE notifications SET is_read=1 WHERE id=?')->execute([$id]);
    elseif ($a === 'unread') $pdo->prepare('UPDATE notifications SET is_read=0 WHERE id=?')->execute([$id]);
    elseif ($a === 'delete') $pdo->prepare('DELETE FROM notifications WHERE id=?')->execute([$id]);
    elseif ($a === 'clear_read') { $pdo->exec('DELETE FROM notifications WHERE is_read=1'); flash('success', 'Read notifications cleared.'); }
    redirect('admin/notifications.php' . (!empty($_GET['filter']) ? '?filter=' . urlencode($_GET['filter']) : '')); }
$f = $_GET['filter'] ?? ''; $w = $f === 'unread' ? 'WHERE is_read=0' : '';
$pg = paginate((int)$pdo->query("SELECT COUNT(*) FROM notifications $w")->fetchColumn(), 20, (int)($_GET['page'] ?? 1));
$rows = $pdo->query("SELECT * FROM notifications $w ORDER BY id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}")->fetchAll();
$icons = ['order' => ['receipt', 'g6'], 'enquiry' => ['chat-square-text', 'g5'], 'customer' => ['person-plus', 'g3'], 'review' => ['star', 'g2']];
admin_header('Notifications', 'notifications', '<a class="btn btn-outline-primary" href="' . admin_url('notifications.php?read=all') . '"><i class="bi bi-check2-all"></i> Mark all read</a><form method="post" class="d-inline" onsubmit="return confirm(\'Delete all read notifications?\')">' . csrf_field() . '<button name="action" value="clear_read" class="btn btn-outline-danger"><i class="bi bi-trash"></i> Clear read</button></form>');
?>
<div class="card-a"><ul class="nav nav-pills mb-3"><li class="nav-item"><a class="nav-link <?= $f === '' ? 'active' : '' ?>" style="<?= $f === '' ? 'background:var(--navy)' : '' ?>" href="?">All</a></li><li class="nav-item"><a class="nav-link <?= $f === 'unread' ? 'active' : '' ?>" style="<?= $f === 'unread' ? 'background:var(--navy)' : '' ?>" href="?filter=unread">Unread</a></li></ul>
<?php foreach ($rows as $n): [$ic, $g] = $icons[$n['type']] ?? ['bell', 'g1']; ?>
<div class="d-flex align-items-center gap-3 border-bottom py-3 <?= $n['is_read'] ? '' : 'bg-light rounded-3 px-2' ?>"><div class="stat border-0 p-0" style="height:auto"><div class="ic bg-<?= $g ?>" style="width:42px;height:42px;font-size:1.15rem"><i class="bi bi-<?= $ic ?>"></i></div></div>
  <div class="flex-fill"><a class="fw-semibold text-dark text-decoration-none" href="<?= admin_url('notifications.php?go=' . $n['id']) ?>"><?= e($n['title']) ?></a><div class="small text-muted"><?= e($n['message']) ?> · <?= dt($n['created_at'], 'd M Y, h:i A') ?> PKT</div></div>
  <form method="post" class="d-flex gap-1"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $n['id'] ?>"><button name="action" value="<?= $n['is_read'] ? 'unread' : 'read' ?>" class="btn btn-sm btn-outline-secondary" title="<?= $n['is_read'] ? 'Mark unread' : 'Mark read' ?>"><i class="bi bi-<?= $n['is_read'] ? 'envelope' : 'envelope-open' ?>"></i></button><button name="action" value="delete" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button></form></div>
<?php endforeach; ?><?php if (!$rows): ?><div class="text-center text-muted py-5"><i class="bi bi-bell-slash fs-1"></i><p>No notifications</p></div><?php endif; ?>
<div class="mt-3"><?= pager($pg) ?></div></div>
<?php admin_footer();
